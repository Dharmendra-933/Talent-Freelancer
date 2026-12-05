<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!is_post()) redirect('index.php');
verify_csrf();

$jobId = (int)input('job_id') ?: null;
$userId = (int)input('user_id') ?: null;
$reason = mb_substr(input('reason'), 0, 500);

if ($reason !== '' && ($jobId || $userId) && !rate_limited('report', 10, 86400)) {
    q('INSERT INTO reports (reporter_id, job_id, user_id, reason) VALUES (?,?,?,?)', [uid(), $jobId, $userId, $reason]);
    log_activity('report_filed', 'Report about ' . ($jobId ? 'job #' . $jobId : 'user #' . $userId), 'admin.php?tab=reports', null, ['Reason' => $reason]);
    flash('success', 'Thank you. Our team will review this report.');
} else {
    flash('error', 'Report could not be sent.');
}
redirect($jobId ? 'job.php?id=' . $jobId : 'profile.php?id=' . $userId);
