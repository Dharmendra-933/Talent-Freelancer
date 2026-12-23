<?php /* Expects $job with cat_name, client_name, proposals */ ?>
<article class="job-card">
  <?php require __DIR__.'/mobile-job.php'; ?>
  <div class="job-card-top">
    <span class="tag tag-<?= e($job['job_kind']) ?>"><?= e(label('job_kind', $job['job_kind'])) ?></span>
    <span class="muted small"><?= e(time_ago($job['created_at'])) ?></span>
  </div>
  <h3><a href="<?= e(url_job($job)) ?>"><?= e($job['title']) ?></a></h3>
  <p class="job-meta">
    <strong><?= e(budget_label($job)) ?></strong>
    · <?= e(label('experience', $job['experience'])) ?>
    · <?= e(label('location_type', $job['location_type'])) ?><?= $job['location'] ? ' (' . e($job['location']) . ')' : '' ?>
  </p>
  <p class="job-excerpt"><?= e(mb_strimwidth(strip_tags($job['description']), 0, 180, '…')) ?></p>
  <div class="chips">
    <?php foreach (array_slice(skills_list($job['skills']), 0, 5) as $s): ?>
      <a class="chip" href="jobs.php?q=<?= urlencode($s) ?>"><?= e($s) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="job-card-foot muted small">
    <span class="job-company"><?php if (!empty($job['company_name'])): ?><?= company_logo_html(['name' => $job['company_name'], 'logo' => $job['company_logo'] ?? null], 22) ?> <?= e($job['company_name']) ?><?php else: ?><?= e($job['cat_name'] ?? 'Other') ?><?php endif; ?></span>
    <span><?= (int)$job['proposals'] ?> <?= e(t($job['proposals'] == 1 ? 'proposal' : 'proposals')) ?></span>
  </div>
</article>
