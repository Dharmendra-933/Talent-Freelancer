<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/job-seo.php';

$qtext = input('q');
$cat = (int)input('category');
$kind = input('job_kind');
$btype = input('budget_type');
$exp = input('experience');
$loc = input('location_type');
$sort = input('sort', 'new');
$page = max(1, (int)input('page', '1'));
$perPage = 10;

$path = is_string($_GET['topic'] ?? '') ? ($_GET['topic'] ?? '') : 'invalid';
$topic = null;
$where = [active_job_sql()];
$params = [];
if ($path !== '') {
    $topic = job_topics()[$path] ?? null;
    if (!$topic) {
        http_response_code(404);
        $pageTitle = 'Job collection unavailable';
        include __DIR__ . '/includes/header.php';
        echo '<div class="container section">This collection is unavailable. <a href="jobs.php">Browse all jobs</a></div>';
        include __DIR__ . '/includes/footer.php';
        exit;
    }
    $where[] = $topic[1];
    $params[] = $topic[2];
}
if ($qtext !== '') {
    $where[] = '(j.title LIKE ? OR j.description LIKE ? OR j.skills LIKE ? OR j.location LIKE ?)';
    $like = '%' . $qtext . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($cat) { $where[] = 'j.category_id = ?'; $params[] = $cat; }
foreach (['job_kind' => $kind, 'budget_type' => $btype, 'experience' => $exp, 'location_type' => $loc] as $col => $val) {
    if ($val !== '' && isset(labels()[$col][$val])) { $where[] = "j.$col = ?"; $params[] = $val; }
}
$orderBy = [
    'new' => 'j.created_at DESC, j.id DESC',
    'budget' => 'COALESCE(j.budget_max, j.budget_min, 0) DESC',
    'fewest' => 'proposals ASC, j.created_at DESC, j.id DESC',
][$sort] ?? 'j.created_at DESC, j.id DESC';

$whereSql = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM jobs j JOIN users u ON u.id = j.client_id WHERE $whereSql", $params)->fetchColumn();
$offset = $page > ceil($total / $perPage) ? $total : ($page - 1) * $perPage;
$jobs = q("SELECT j.*, c.name cat_name, u.name client_name, co.name company_name, co.logo company_logo,
             (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
           FROM jobs j JOIN users u ON u.id = j.client_id LEFT JOIN companies co ON co.id = j.company_id LEFT JOIN categories c ON c.id = j.category_id
           WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$heading = $topic[0] ?? 'Jobs & Freelance Projects';
$filtered = $qtext !== '' || $cat || $kind !== '' || $btype !== '' || $exp !== '' || $loc !== '' || $sort !== 'new';
$noIndex = (bool)$filtered || !$total;
if ($page > 1 && !$jobs) http_response_code(404);
$pageTitle = ($qtext !== '' ? 'Jobs for "' . $qtext . '"' : $heading) . ($page > 1 ? ' - Page '.$page : '');
$pageDesc = $heading . ' - Browse ' . number_format($total) . ' openings. Compare employers, skills and work arrangements, then apply free.';
if (!$filtered && $page === 1) seo_metadata($topic ? $path : 'jobs', $pageTitle, $pageDesc);
if (!$filtered) $canonical = ($topic ? 'jobs.php?topic='.$path : 'jobs.php') . ($page > 1 ? ($topic ? '&' : '?').'page='.$page : '');
if ($topic && !$filtered) $headExtra = job_breadcrumbs($heading, $canonical);
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'Find work', 'title' => $heading, 'sub' => 'Jobs and freelance projects from approved companies. Apply free – no credits, no fees.']; if (isset($topic[3])) $hero['sub'] = $topic[3]; include __DIR__ . '/includes/page-hero.php'; ?>
<form action="jobs.php" method="get" class="container m-only m-find">
    <?= mobile_icon('search') ?><input type="search" name="q" value="<?= e($qtext) ?>" aria-label="Search jobs" placeholder="<?= e(t('Job title, skill or city')) ?>">
    <?php foreach (['category'=>$cat,'job_kind'=>$kind,'experience'=>$exp,'location_type'=>$loc,'budget_type'=>$btype,'sort'=>$sort] as $key=>$value): if(!$value) continue; ?>
    <input type="hidden" name="<?= $key ?>" value="<?= e($value) ?>">
    <?php endforeach; ?><button><?= e(t('Search')) ?></button>
</form>
<section class="section">
  <div class="container browse-layout">
    <button type="button" class="m-only m-filter" aria-expanded="false" aria-controls="m-filters"><?= mobile_icon('filters') ?> <?= e(t('Filters')) ?><?= $filtered?' &middot; '.e(t('Edit')):'' ?> <?= mobile_icon('down') ?></button>
    <aside id="m-filters">
      <form method="get" class="card filters">
        <?php if ($topic): ?><input type="hidden" name="topic" value="<?= e($path) ?>"><?php endif; ?>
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
      <?php if (!$topic): ?><form method="post" action="<?= current_user() ? 'alerts.php' : 'login.php?next=' . urlencode($_SERVER['REQUEST_URI']) ?>" class="card alert-box">
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <?php foreach (['q' => $qtext, 'category' => $cat ?: '', 'job_kind' => $kind, 'location_type' => $loc] as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <strong><?= e(t('🔔 Get new jobs by email')) ?></strong>
        <p class="small muted">Create an alert for this search and we'll email you new matches daily.</p>
        <button class="btn btn-block btn-outline" type="submit"><?= e(t('Create job alert')) ?></button>
      </form><?php endif; ?>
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
<?php job_topic_links(); include __DIR__ . '/includes/footer.php'; ?>
