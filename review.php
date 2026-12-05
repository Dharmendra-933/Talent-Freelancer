<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!is_post()) redirect('dashboard.php');
verify_csrf();

$jobId = (int)input('job_id');
$reviewee = (int)input('reviewee_id');
$rating = (int)input('rating');
$comment = mb_substr(input('comment'), 0, 2000);

$job = q('SELECT * FROM jobs WHERE id = ?', [$jobId])->fetch();
$ok = false;
if ($job && $job['status'] === 'completed' && $rating >= 1 && $rating <= 5 && $reviewee !== uid()) {
    if ((int)$job['client_id'] === uid()) {
        // client reviewing a hired freelancer
        $ok = (bool)q("SELECT 1 FROM proposals WHERE job_id = ? AND freelancer_id = ? AND status='accepted'", [$jobId, $reviewee])->fetch();
    } elseif ((int)$job['client_id'] === $reviewee) {
        // hired freelancer reviewing client
        $ok = (bool)q("SELECT 1 FROM proposals WHERE job_id = ? AND freelancer_id = ? AND status='accepted'", [$jobId, uid()])->fetch();
    }
}

if ($ok) {
    try {
        q('INSERT INTO reviews (job_id, reviewer_id, reviewee_id, rating, comment) VALUES (?,?,?,?,?)', [$jobId, uid(), $reviewee, $rating, $comment]);
        log_activity('review_posted', 'Review for job: ' . $job['title'], 'job.php?id=' . $jobId, null, ['Rating' => $rating . '/5', 'Comment' => $comment]);
        flash('success', 'Thanks! Your review has been published.');
    } catch (PDOException $ex) {
        flash('info', 'You have already reviewed this person for this job.');
    }
} else {
    flash('error', 'You can only review people you worked with on a completed job.');
}
redirect('job.php?id=' . $jobId);
