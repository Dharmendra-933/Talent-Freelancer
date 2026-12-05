<?php
require_once __DIR__ . '/includes/functions.php';

$qtext = input('q');
$maxRate = input('max_rate');
$page = max(1, (int)input('page', '1'));
$perPage = 12;

$where = ["u.is_banned = 0", "u.account_type = 'seeker'", "u.role = 'member'", "u.profile_status = 'approved'"];
$params = [];
if ($qtext !== '') {
    $where[] = '(u.name LIKE ? OR u.headline LIKE ? OR u.skills LIKE ? OR u.bio LIKE ? OR u.location LIKE ?)';
    $like = '%' . $qtext . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($maxRate !== '' && is_numeric($maxRate)) {
    $where[] = 'u.hourly_rate <= ?';
    $params[] = (float)$maxRate;
}
$whereSql = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM users u WHERE $whereSql", $params)->fetchColumn();
$offset = ($page - 1) * $perPage;
$people = q("SELECT u.*, (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.reviewee_id = u.id) avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.reviewee_id = u.id) review_count
             FROM users u WHERE $whereSql
             ORDER BY review_count DESC, u.created_at DESC
             LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$pageTitle = 'Find talent – hire candidates & freelancers for free';
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'Find talent', 'title' => 'Hire approved candidates', 'sub' => 'Every profile is reviewed by our team. Browse students, freshers and experienced professionals – free.']; include __DIR__ . '/includes/page-hero.php'; ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2><?= e(t('Candidates')) ?></h2>
      <span class="muted"><?= number_format($total) ?> approved candidates</span>
    </div>
    <form method="get" class="card filter-bar">
      <input type="search" name="q" value="<?= e($qtext) ?>" placeholder="Skill, name, location… e.g. graphic designer">
      <input type="number" name="max_rate" value="<?= e($maxRate) ?>" min="0" placeholder="Max $/hr">
      <button class="btn" type="submit"><?= e(t('Search')) ?></button>
    </form>
    <?php if (!$people): ?>
      <div class="empty">No candidates found. Try another skill.</div>
    <?php else: ?>
      <div class="people-grid">
        <?php foreach ($people as $p): ?>
          <a class="card person-card" href="<?= e(url_profile($p['id'], $p['name'])) ?>">
            <?= avatar_html($p, 72) ?>
            <h3><?= e($p['name']) ?></h3>
            <p class="muted small"><?= e($p['headline'] ?: 'Job seeker') ?></p>
            <p class="small">
              <?php if ($p['avg_rating']): ?><?= stars($p['avg_rating']) ?> (<?= (int)$p['review_count'] ?>)<?php else: ?><span class="muted">New</span><?php endif; ?>
              <?php if ($p['hourly_rate']): ?> · <strong><?= money($p['hourly_rate']) ?>/hr</strong><?php endif; ?>
            </p>
            <?php if ($p['location']): ?><p class="muted small">📍 <?= e($p['location']) ?></p><?php endif; ?>
            <div class="chips center"><?php foreach (array_slice(skills_list($p['skills']), 0, 4) as $s): ?><span class="chip"><?= e($s) ?></span><?php endforeach; ?></div>
          </a>
        <?php endforeach; ?>
      </div>
      <?= pagination($page, $total, $perPage) ?>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
