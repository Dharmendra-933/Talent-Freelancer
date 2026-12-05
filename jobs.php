<?php
require_once __DIR__ . '/includes/functions.php';

$qtext = input('q');
$cat = (int)input('category');
$kind = input('job_kind');
$btype = input('budget_type');
$exp = input('experience');
$loc = input('location_type');
$sort = input('sort', 'new');
$page = max(1, (int)input('page', '1'));
$perPage = 10;

$where = ["j.status = 'open'", 'u.is_banned = 0'];
$params = [];
if ($qtext !== '') {
    $where[] = '(j.title LIKE ? OR j.description LIKE ? OR j.skills LIKE ?)';
    $like = '%' . $qtext . '%';
    array_push($params, $like, $like, $like);
}
if ($cat) { $where[] = 'j.category_id = ?'; $params[] = $cat; }
foreach (['job_kind' => $kind, 'budget_type' => $btype, 'experience' => $exp, 'location_type' => $loc] as $col => $val) {
    if ($val !== '' && isset(labels()[$col][$val])) { $where[] = "j.$col = ?"; $params[] = $val; }
}
$orderBy = [
    'new' => 'j.created_at DESC',
    'budget' => 'COALESCE(j.budget_max, j.budget_min, 0) DESC',
    'fewest' => 'proposals ASC, j.created_at DESC',
][$sort] ?? 'j.created_at DESC';

$whereSql = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM jobs j JOIN users u ON u.id = j.client_id WHERE $whereSql", $params)->fetchColumn();
$offset = ($page - 1) * $perPage;
$jobs = q("SELECT j.*, c.name cat_name, u.name client_name, co.name company_name, co.logo company_logo,
             (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
           FROM jobs j JOIN users u ON u.id = j.client_id LEFT JOIN companies co ON co.id = j.company_id LEFT JOIN categories c ON c.id = j.category_id
           WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$pageTitle = $qtext !== '' ? 'Jobs for "' . $qtext . '"' : 'Find work – freelance projects & jobs';
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'Find work', 'title' => 'Find your next opportunity', 'sub' => 'Jobs and freelance projects from approved companies. Apply free – no credits, no fees.']; include __DIR__ . '/includes/page-hero.php'; ?>
<section class="section">
  <div class="container browse-layout">
    <aside>
      <form method="get" class="card filters">
        <label><?= e(t('Keyword')) ?><input type="search" name="q" value="<?= e($qtext) ?>" placeholder="Title, skill…"></label>
        <label><?= e(t('Category')) ?>
          <select name="category"><option value=""><?= e(t('All categories')) ?></option>
            <?php foreach (categories() as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select></label>
        <label><?= e(t('Type')) ?><select name="job_kind"><?= select_options('job_kind', $kind, true) ?></select></label>
        <label><?= e(t('Budget')) ?><select name="budget_type"><?= select_options('budget_type', $btype, true) ?></select></label>
        <label><?= e(t('Experience')) ?><select name="experience"><?= select_options('experience', $exp, true) ?></select></label>
        <label><?= e(t('Location')) ?><select name="location_type"><?= select_options('location_type', $loc, true) ?></select></label>
        <label><?= e(t('Sort by')) ?>
          <select name="sort">
            <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>><?= e(t('Newest')) ?></option>
            <option value="budget" <?= $sort === 'budget' ? 'selected' : '' ?>>Highest budget</option>
            <option value="fewest" <?= $sort === 'fewest' ? 'selected' : '' ?>>Fewest proposals</option>
          </select></label>
        <button class="btn btn-block" type="submit"><?= e(t('Apply filters')) ?></button>
        <a href="jobs.php" class="small center block"><?= e(t('Clear all')) ?></a>
      </form>
      <form method="post" action="<?= current_user() ? 'alerts.php' : 'login.php?next=' . urlencode($_SERVER['REQUEST_URI']) ?>" class="card alert-box">
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <?php foreach (['q' => $qtext, 'category' => $cat ?: '', 'job_kind' => $kind, 'location_type' => $loc] as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <strong><?= e(t('🔔 Get new jobs by email')) ?></strong>
        <p class="small muted">Create an alert for this search and we'll email you new matches daily.</p>
        <button class="btn btn-block btn-outline" type="submit"><?= e(t('Create job alert')) ?></button>
      </form>
    </aside>
    <div>
      <div class="section-head">
        <h2><?= number_format($total) ?> <?= e(t($total === 1 ? 'open job' : 'open jobs')) ?></h2>
        <?php if (is_employer()): ?><a href="post-job.php" class="btn btn-sm"><?= e(t('Post a job')) ?></a><?php endif; ?>
      </div>
      <?php if (!$jobs): ?>
        <div class="empty">No jobs match your search. Try removing some filters.</div>
      <?php else: ?>
        <div class="job-list">
          <?php foreach ($jobs as $job) include __DIR__ . '/includes/job-card.php'; ?>
        </div>
        <?= pagination($page, $total, $perPage) ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
