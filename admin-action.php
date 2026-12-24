<?php
// All admin moderation actions: approve / reject companies, jobs and candidate profiles; suspend / delete users.
require_once __DIR__ . '/includes/functions.php';
require_admin();
if (!is_post()) redirect('admin.php');
verify_csrf();

$type = input('type');
$action = input('action');
$id = (int)input('id');
$note = mb_substr(input('note'), 0, 500);
$back = input('back');
$back = ($back !== '' && preg_match('#^[a-z0-9\-]+\.php(\?[^\s]*)?$#i', $back)) ? $back : 'admin.php?tab=approvals';

if ($type === 'company' && $action === 'delete_rejected') {
    $ids = $_POST['ids'] ?? [];
    if (input('confirmed') !== 'yes' || !is_array($ids) || !$ids || count($ids) > 25) redirect($back);
    foreach ($ids as $value) {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value)) redirect($back);
    }
    $ids = array_unique($ids);
    sort($ids, SORT_NUMERIC);
    $deleted = 0;
    try {
        db()->beginTransaction();
        // Lock each parent before checking dependent rows to prevent cascading deletes.
        $reviews = q("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='company_reviews'")->fetchColumn();
        foreach ($ids as $companyId) {
            $company = q("SELECT name FROM companies WHERE id=? AND status='rejected' FOR UPDATE", [$companyId])->fetch();
            if (!$company || q('SELECT 1 FROM jobs WHERE company_id=? LIMIT 1 FOR UPDATE', [$companyId])->fetchColumn()) continue;
            if ($reviews && q('SELECT 1 FROM company_reviews WHERE company_id=? LIMIT 1 FOR UPDATE', [$companyId])->fetchColumn()) continue;
            if (q("DELETE FROM companies WHERE id=? AND status='rejected'", [$companyId])->rowCount()) {
                log_activity('company_deleted', 'Deleted rejected company #' . $companyId . ' ' . $company['name']);
                ++$deleted;
            }
        }
        db()->commit();
        $skipped = count($ids) - $deleted;
        flash($deleted ? 'success' : 'error', 'Rejected companies deleted: ' . $deleted . ($skipped ? '. Protected or changed records skipped: ' . $skipped : ''));
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('error', 'Deletion failed. Refresh the list and try again.');
    }
    redirect($back);
}

// A bulk decision must never overwrite a review made since the list was opened.
$bulk = isset($_POST['ids']);
$ids = [$id];
if ($bulk) {
    if (!is_array($_POST['ids']) || !in_array($type, ['company','job','profile'], true)
        || !in_array($action, ['approve','reject'], true)) redirect($back);
    $ids = array_unique(array_filter($_POST['ids'], static function ($value) {
        return is_string($value) && ctype_digit($value) && (int)$value > 0;
    }));
}
if (!$ids || (!$bulk && $id <= 0)) redirect($back);
$pending = !$bulk ? '' : ($type === 'profile' ? " AND profile_status='pending' AND role='member'" : " AND status='pending'");

$done = 0;
foreach ($ids as $id) {
    switch ($type) {
        case 'company':
            $c = q('SELECT c.*, u.email_verified_at AS owner_verified_at FROM companies c JOIN users u ON u.id=c.user_id WHERE c.id = ?', [$id])->fetch();
            if (!$c) break;
            if ($action === 'approve') {
                if (!q("UPDATE companies SET status='approved', status_note=NULL, reviewed_by=?, reviewed_at=NOW() WHERE id=?" . $pending, [uid(), $id])->rowCount() && $bulk) break;
                notify($c['user_id'], '✅ Your company "' . $c['name'] . '" has been approved. You can now post unlimited jobs for free!', 'post-job.php');
                log_activity('company_approved', 'Approved company: ' . $c['name'], 'company.php?id=' . $id);
            } elseif ($action === 'reject') {
                if (!q("UPDATE companies SET status='rejected', status_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?" . $pending, [$note ?: null, uid(), $id])->rowCount() && $bulk) break;
                notify($c['user_id'], '❌ Your company "' . $c['name'] . '" was not approved.' . ($note ? ' Reason: ' . $note : '') . ' Please update and re-submit.', 'company-edit.php', !empty($c['owner_verified_at']));
                log_activity('company_rejected', 'Rejected company: ' . $c['name'] . ($note ? " ($note)" : ''), 'company.php?id=' . $id);
            }
            $done++;
            break;

        case 'job':
            $j = q('SELECT * FROM jobs WHERE id = ?', [$id])->fetch();
            if (!$j) break;
            if ($action === 'approve') {
                // A job that was already hired / completed keeps its progress status
                $newStatus = ($bulk || in_array($j['status'], ['pending', 'rejected'], true)) ? 'open' : $j['status'];
                if (!q('UPDATE jobs SET status=?, status_note=NULL, reviewed_by=?, reviewed_at=NOW() WHERE id=?' . $pending, [$newStatus, uid(), $id])->rowCount() && $bulk) break;
                notify($j['client_id'], '✅ Your job "' . $j['title'] . '" is approved and now live on the website.', 'job.php?id=' . $id);
                log_activity('job_approved', 'Approved job: ' . $j['title'], 'job.php?id=' . $id);
            } elseif ($action === 'reject') {
                if (!q("UPDATE jobs SET status='rejected', status_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?" . $pending, [$note ?: null, uid(), $id])->rowCount() && $bulk) break;
                notify($j['client_id'], '❌ Your job "' . $j['title'] . '" was not approved.' . ($note ? ' Reason: ' . $note : '') . ' Edit it to re-submit.', 'job.php?id=' . $id);
                log_activity('job_rejected', 'Rejected job: ' . $j['title'] . ($note ? " ($note)" : ''), 'job.php?id=' . $id);
            } elseif ($action === 'delete') {
                q('DELETE FROM jobs WHERE id = ?', [$id]);
                log_activity('job_deleted', 'Admin deleted job: ' . $j['title']);
            }
            $done++;
            break;

        case 'profile':
            $u = q("SELECT * FROM users WHERE id = ? AND role = 'member'", [$id])->fetch();
            if (!$u) break;
            if ($action === 'approve') {
                if (!q("UPDATE users SET profile_status='approved', profile_note=NULL WHERE id=?" . $pending, [$id])->rowCount() && $bulk) break;
                notify($id, '✅ Your profile has been approved and is now visible to employers.', 'profile.php?id=' . $id);
                log_activity('profile_approved', 'Approved profile: ' . $u['name'], 'profile.php?id=' . $id);
            } elseif ($action === 'reject') {
                if (!q("UPDATE users SET profile_status='rejected', profile_note=? WHERE id=?" . $pending, [$note ?: null, $id])->rowCount() && $bulk) break;
                notify($id, '✏️ Your profile needs changes before it can be published.' . ($note ? ' Note: ' . $note : ''), 'profile-edit.php');
                log_activity('profile_rejected', 'Rejected profile: ' . $u['name'] . ($note ? " ($note)" : ''), 'profile.php?id=' . $id);
            }
            $done++;
            break;

        case 'user':
            $u = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
            if (!$u || $id === uid() || $u['role'] === 'admin') break;
            if ($action === 'ban') {
                q('UPDATE users SET is_banned = 1 WHERE id = ?', [$id]);
                log_activity('user_suspended', 'Suspended: ' . $u['name'] . ($note ? " ($note)" : ''));
            } elseif ($action === 'unban') {
                q('UPDATE users SET is_banned = 0 WHERE id = ?', [$id]);
                log_activity('user_restored', 'Restored: ' . $u['name']);
            } elseif ($action === 'delete') {
                q('DELETE FROM users WHERE id = ?', [$id]);
                log_activity('user_deleted', 'Deleted user: ' . $u['name'] . ' <' . $u['email'] . '>');
            }
            $done++;
            break;

        case 'report':
            q('DELETE FROM reports WHERE id = ?', [$id]);
            log_activity('report_resolved', 'Admin resolved report #' . $id, 'admin.php?tab=reports');
            $done++;
            break;

        case 'contact':
            q('DELETE FROM contact_messages WHERE id = ?', [$id]);
            log_activity('contact_message_deleted', 'Admin deleted contact message #' . $id, 'admin.php?tab=contacts');
            $done++;
            break;
    }
}

$verbs = ['approve' => 'approved', 'reject' => 'rejected', 'ban' => 'suspended', 'unban' => 'restored', 'delete' => 'deleted', 'resolve' => 'resolved'];
$skipped = $bulk ? count($ids) - $done : 0;
flash($done ? 'success' : 'error', $done . ' item' . ($done === 1 ? '' : 's') . ' ' . ($verbs[$action] ?? 'updated') . '.' . ($skipped ? ' Skipped ' . $skipped . ' no longer pending.' : ''));
redirect($back);
