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

// Bulk approve: ids[] + type
$ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [])));
if (!$ids && $id) $ids = [$id];
if (!$ids) redirect($back);

$done = 0;
foreach ($ids as $id) {
    switch ($type) {
        case 'company':
            $c = q('SELECT * FROM companies WHERE id = ?', [$id])->fetch();
            if (!$c) break;
            if ($action === 'approve') {
                q("UPDATE companies SET status='approved', status_note=NULL, reviewed_by=?, reviewed_at=NOW() WHERE id=?", [uid(), $id]);
                notify($c['user_id'], '✅ Your company "' . $c['name'] . '" has been approved. You can now post unlimited jobs for free!', 'post-job.php');
                log_activity('company_approved', 'Approved company: ' . $c['name'], 'company.php?id=' . $id);
            } elseif ($action === 'reject') {
                q("UPDATE companies SET status='rejected', status_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$note ?: null, uid(), $id]);
                notify($c['user_id'], '❌ Your company "' . $c['name'] . '" was not approved.' . ($note ? ' Reason: ' . $note : '') . ' Please update and re-submit.', 'company-edit.php');
                log_activity('company_rejected', 'Rejected company: ' . $c['name'] . ($note ? " ($note)" : ''), 'company.php?id=' . $id);
            }
            $done++;
            break;

        case 'job':
            $j = q('SELECT * FROM jobs WHERE id = ?', [$id])->fetch();
            if (!$j) break;
            if ($action === 'approve') {
                // A job that was already hired / completed keeps its progress status
                $newStatus = in_array($j['status'], ['pending', 'rejected'], true) ? 'open' : $j['status'];
                q('UPDATE jobs SET status=?, status_note=NULL, reviewed_by=?, reviewed_at=NOW() WHERE id=?', [$newStatus, uid(), $id]);
                notify($j['client_id'], '✅ Your job "' . $j['title'] . '" is approved and now live on the website.', 'job.php?id=' . $id);
                log_activity('job_approved', 'Approved job: ' . $j['title'], 'job.php?id=' . $id);
            } elseif ($action === 'reject') {
                q("UPDATE jobs SET status='rejected', status_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$note ?: null, uid(), $id]);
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
                q("UPDATE users SET profile_status='approved', profile_note=NULL WHERE id=?", [$id]);
                notify($id, '✅ Your profile has been approved and is now visible to employers.', 'profile.php?id=' . $id);
                log_activity('profile_approved', 'Approved profile: ' . $u['name'], 'profile.php?id=' . $id);
            } elseif ($action === 'reject') {
                q("UPDATE users SET profile_status='rejected', profile_note=? WHERE id=?", [$note ?: null, $id]);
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
flash('success', $done . ' item' . ($done === 1 ? '' : 's') . ' ' . ($verbs[$action] ?? 'updated') . '.');
redirect($back);
