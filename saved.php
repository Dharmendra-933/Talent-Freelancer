<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if (is_post()) {
    verify_csrf();
    $jid = (int)input('job_id');
    if (q('SELECT 1 FROM saved_jobs WHERE user_id = ? AND job_id = ?', [uid(), $jid])->fetch()) {
        q('DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?', [uid(), $jid]);
        log_activity('job_unsaved', current_user()['name'] . ' removed job #' . $jid . ' from saved jobs', 'job.php?id=' . $jid);
        flash('info', 'Removed from saved jobs.');
    } elseif (q("SELECT 1 FROM jobs WHERE id = ? AND status IN " . PUBLIC_JOB_STATUSES, [$jid])->fetch()) {
        q('INSERT INTO saved_jobs (user_id, job_id) VALUES (?,?)', [uid(), $jid]);
        log_activity('job_saved', current_user()['name'] . ' saved job #' . $jid, 'job.php?id=' . $jid);
        flash('success', 'Job saved.');
    }
    redirect('job.php?id=' . $jid);
}

$jobs = q("SELECT j.*, c.name cat_name, u.name client_name, co.name company_name, co.logo company_logo,
             (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
           FROM saved_jobs s JOIN jobs j ON j.id = s.job_id JOIN users u ON u.id = j.client_id LEFT JOIN companies co ON co.id = j.company_id
           LEFT JOIN categories c ON c.id = j.category_id
           WHERE s.user_id = ? AND j.status IN " . PUBLIC_JOB_STATUSES . " ORDER BY s.created_at DESC", [uid()])->fetchAll();

$pageTitle = 'Saved jobs';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <h1>Saved jobs</h1>
    <?php if (!$jobs): ?>
      <div class="empty">You haven't saved any jobs yet. <a href="jobs.php">Browse jobs</a></div>
    <?php else: ?>
      <div class="job-grid"><?php foreach ($jobs as $job) include __DIR__ . '/includes/job-card.php'; ?></div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
