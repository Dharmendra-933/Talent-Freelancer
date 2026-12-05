<?php
// Handles proposal decisions (shortlist / hire / decline / withdraw) and job status changes.
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!is_post()) redirect('dashboard.php');
verify_csrf();

$action = input('action');

if ($pid = (int)input('proposal_id')) {
    $p = q('SELECT p.*, j.client_id, j.title, j.status job_status FROM proposals p JOIN jobs j ON j.id = p.job_id WHERE p.id = ?', [$pid])->fetch();
    if (!$p) redirect('dashboard.php');
    $link = 'job.php?id=' . $p['job_id'];
    $isClient = (int)$p['client_id'] === uid();
    $isFreelancer = (int)$p['freelancer_id'] === uid();
    $open = in_array($p['status'], ['pending', 'shortlisted'], true);

    if ($action === 'withdraw' && $isFreelancer && $open) {
        q("UPDATE proposals SET status='withdrawn' WHERE id = ?", [$pid]);
        log_activity('withdrawn', 'Application withdrawn for: ' . $p['title'], $link);
        flash('info', 'Application withdrawn.');
    } elseif ($isClient && $open) {
        if ($action === 'shortlist') {
            q("UPDATE proposals SET status='shortlisted' WHERE id = ?", [$pid]);
            notify($p['freelancer_id'], "⭐ You've been shortlisted for \"{$p['title']}\"", $link);
            log_activity('shortlisted', 'Applicant shortlisted for: ' . $p['title'], $link);
            flash('success', 'Applicant shortlisted.');
        } elseif ($action === 'accept') {
            q("UPDATE proposals SET status='accepted' WHERE id = ?", [$pid]);
            if ($p['job_status'] === 'open') {
                q("UPDATE jobs SET status='in_progress' WHERE id = ?", [$p['job_id']]);
            }
            notify($p['freelancer_id'], "🎉 Congratulations! You've been hired for \"{$p['title']}\". The employer will contact you directly by email or phone.", $link);
            log_activity('hired', 'Candidate hired for: ' . $p['title'], $link);
            flash('success', 'Candidate hired! Contact them by email, WhatsApp or phone to agree next steps.');
        } elseif ($action === 'reject') {
            q("UPDATE proposals SET status='rejected' WHERE id = ?", [$pid]);
            log_activity('applicant_declined', 'Applicant declined for: ' . $p['title'], $link);
            notify($p['freelancer_id'], "Update on your application for \"{$p['title']}\": not selected this time", $link);
            flash('info', 'Applicant declined.');
        }
    } else {
        flash('error', 'That action is not allowed.');
    }
    redirect('job.php?id=' . $p['job_id']);
}

if ($jid = (int)input('job_id')) {
    $job = q('SELECT * FROM jobs WHERE id = ?', [$jid])->fetch();
    if (!$job || ((int)$job['client_id'] !== uid() && !is_admin())) {
        flash('error', 'That action is not allowed.');
        redirect('dashboard.php');
    }
    switch ($action) {
        case 'close':
            if ($job['status'] !== 'open') break;
            q("UPDATE jobs SET status='closed' WHERE id = ?", [$jid]);
            log_activity('job_closed', 'Job closed to new applications: ' . $job['title'], 'job.php?id=' . $jid);
            flash('info', 'Job closed to new applications.');
            break;
        case 'reopen':
            if ($job['status'] !== 'closed') break;
            q("UPDATE jobs SET status='open' WHERE id = ?", [$jid]);
            log_activity('job_reopened', 'Job reopened: ' . $job['title'], 'job.php?id=' . $jid);
            flash('success', 'Job reopened.');
            break;
        case 'complete':
            if (!in_array($job['status'], ['open', 'in_progress'], true)) break;
            q("UPDATE jobs SET status='completed' WHERE id = ?", [$jid]);
            foreach (q("SELECT freelancer_id FROM proposals WHERE job_id = ? AND status='accepted'", [$jid])->fetchAll() as $row) {
                notify($row['freelancer_id'], "✅ \"{$job['title']}\" was marked as completed. Please leave a review.", 'job.php?id=' . $jid);
            }
            q("UPDATE proposals SET status='rejected' WHERE job_id = ? AND status IN ('pending','shortlisted')", [$jid]);
            log_activity('job_completed', 'Job completed: ' . $job['title'], 'job.php?id=' . $jid);
            flash('success', 'Job marked as completed. Please leave a review below.');
            break;
        case 'delete':
            q('DELETE FROM jobs WHERE id = ?', [$jid]);
            log_activity('job_deleted', 'Job deleted: ' . $job['title']);
            flash('info', 'Job deleted.');
            redirect(is_admin() ? 'admin.php?tab=jobs' : 'dashboard.php');
    }
    redirect('job.php?id=' . $jid);
}

redirect('dashboard.php');
