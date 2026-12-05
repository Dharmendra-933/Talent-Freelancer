<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$c = q('SELECT c.*, u.is_banned FROM companies c JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$id])->fetch();
$isOwner = $c && (int)$c['user_id'] === uid();

if (!$c || (($c['status'] !== 'approved' || $c['is_banned']) && !$isOwner && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Company not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="empty">This company page is not available. <a href="companies.php">Browse companies</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$jobs = q("SELECT j.*, cat.name cat_name, ? company_name, ? company_logo, (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
           FROM jobs j LEFT JOIN categories cat ON cat.id = j.category_id
           WHERE j.company_id = ? AND j.status = 'open' ORDER BY j.created_at DESC", [$c['name'], $c['logo'], $id])->fetchAll();
$rating = user_rating($c['user_id']);
$totalJobs = (int)q("SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status IN " . PUBLIC_JOB_STATUSES, [$id])->fetchColumn();

$pageTitle = $c['name'] . ' – Company profile & jobs';
$canonical = url_company($c);
if (!$isOwner && empty($_SESSION['cv'][$id])) { $_SESSION['cv'][$id] = 1; q('UPDATE companies SET views = views + 1 WHERE id = ?', [$id]); }
$pageDesc = mb_strimwidth($c['about'] ?: ($c['name'] . ' is hiring on Talent Freelancer.'), 0, 155, '…');
include __DIR__ . '/includes/header.php';
?>
<section class="company-hero">
  <div class="container company-hero-inner">
    <?= company_logo_html($c, 96) ?>
    <div class="grow">
      <h1><?= e($c['name']) ?> <?php if ($c['status'] === 'approved'): ?><span class="verified" title="Approved by Talent Freelancer (basic content check – not an identity or background check)">✔ Approved</span><?php endif; ?></h1>
      <p class="muted"><?= e(implode(' · ', array_filter([$c['industry'], $c['location'], $c['company_size'] ? label('company_size', $c['company_size']) : null]))) ?></p>
    </div>
    <?php if ($isOwner): ?><a class="btn btn-outline" href="company-edit.php">Edit company</a>
    <?php elseif (is_admin()): ?><a class="btn btn-outline" href="company-edit.php?id=<?= $id ?>">Edit (admin)</a>
    <?php endif; ?>
  </div>
</section>
<section class="section">
  <div class="container job-layout">
    <div>
      <?php if ($c['status'] !== 'approved'): ?>
        <div class="alert alert-info">This company is <strong><?= e(strtolower(label('company', $c['status']))) ?></strong> and is not visible to the public yet.</div>
      <?php endif; ?>
      <div class="card">
        <h2>About <?= e($c['name']) ?></h2>
        <?php if ($c['about']): ?><div class="prose"><?= nl2br(e($c['about'])) ?></div><?php else: ?><p class="muted">No description yet.</p><?php endif; ?>
      </div>
      <h2>Open jobs (<?= count($jobs) ?>)</h2>
      <?php if (!$jobs): ?><div class="empty">No open jobs right now.</div><?php endif; ?>
      <div class="job-list"><?php foreach ($jobs as $job) include __DIR__ . '/includes/job-card.php'; ?></div>

    </div>
    <aside>
      <div class="card">
        <h3>Company info</h3>
        <ul class="facts">
          <?php if ($c['industry']): ?><li><span>Industry</span><strong><?= e($c['industry']) ?></strong></li><?php endif; ?>
          <?php if ($c['company_size']): ?><li><span>Size</span><strong><?= e(label('company_size', $c['company_size'])) ?></strong></li><?php endif; ?>
          <?php if ($c['location']): ?><li><span>Location</span><strong><?= e($c['location']) ?></strong></li><?php endif; ?>
          <li><span>Jobs posted</span><strong><?= $totalJobs ?></strong></li>
          <?php if ($rating['cnt']): ?><li><span>Rating</span><strong><?= stars($rating['avg_rating']) ?> (<?= (int)$rating['cnt'] ?>)</strong></li><?php endif; ?>
          <li><span>Member since</span><strong><?= e(date('M Y', strtotime($c['created_at']))) ?></strong></li>
        </ul>
        <?php if ($c['website']): ?><p><a href="<?= e($c['website']) ?>" target="_blank" rel="nofollow noopener">🌐 Website ↗</a></p><?php endif; ?>
        <?php if ($c['email'] && ($c['show_email'] || $isOwner || is_admin())): ?><p>✉️ <a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a><?= !$c['show_email'] ? ' <span class="muted small">(hidden from public)</span>' : '' ?></p><?php endif; ?>
        <?php if ($c['phone'] && ($c['show_phone'] || $isOwner || is_admin())): ?><p>📞 <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $c['phone'])) ?>"><?= e($c['phone']) ?></a><?= !$c['show_phone'] ? ' <span class="muted small">(hidden from public)</span>' : '' ?></p><?php endif; ?>
        <?php if ($c['status'] === 'approved'): ?><?= share_buttons(SITE_URL . '/' . url_company($c), $c['name'] . ' is hiring on ' . SITE_NAME) ?><?php endif; ?>
        <?php if (!$c['show_email'] && !$c['show_phone'] && !$isOwner && !is_admin()): ?><p class="small muted">This employer keeps contact details private. Apply to their jobs and they will contact you.</p><?php endif; ?>
      </div>
    </aside>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
