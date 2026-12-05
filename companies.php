<?php
require_once __DIR__ . '/includes/functions.php';
$qtext = input('q');
$page = max(1, (int)input('page', '1'));
$perPage = 12;
$where = ["c.status = 'approved'", 'u.is_banned = 0'];
$params = [];
if ($qtext !== '') {
    $where[] = '(c.name LIKE ? OR c.industry LIKE ? OR c.location LIKE ?)';
    $like = '%' . $qtext . '%';
    array_push($params, $like, $like, $like);
}
$w = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM companies c JOIN users u ON u.id = c.user_id WHERE $w", $params)->fetchColumn();
$offset = ($page - 1) * $perPage;
$rows = q("SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.status = 'open') open_jobs
           FROM companies c JOIN users u ON u.id = c.user_id WHERE $w
           ORDER BY open_jobs DESC, c.created_at DESC LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$pageTitle = 'Companies hiring';
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'Companies', 'title' => 'Companies hiring now', 'sub' => 'Every company is checked by our team before it can post jobs.']; include __DIR__ . '/includes/page-hero.php'; ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2><?= e(t('All companies')) ?></h2>
      <span class="muted"><?= number_format($total) ?> companies</span>
    </div>
    <form method="get" class="card filter-bar">
      <input type="search" name="q" value="<?= e($qtext) ?>" placeholder="Company name, industry or city">
      <button class="btn" type="submit"><?= e(t('Search')) ?></button>
    </form>
    <?php if (!$rows): ?><div class="empty">No companies found.</div><?php endif; ?>
    <div class="people-grid">
      <?php foreach ($rows as $c): ?>
        <a class="card person-card tilt" href="<?= e(url_company($c)) ?>">
          <?= company_logo_html($c, 72) ?>
          <h3><?= e($c['name']) ?> <span class="verified small">✔</span></h3>
          <p class="muted small"><?= e($c['industry'] ?: 'Company') ?><?= $c['location'] ? ' · ' . e($c['location']) : '' ?></p>
          <p><strong><?= (int)$c['open_jobs'] ?></strong> open job<?= $c['open_jobs'] == 1 ? '' : 's' ?></p>
        </a>
      <?php endforeach; ?>
    </div>
    <?= pagination($page, $total, $perPage) ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
