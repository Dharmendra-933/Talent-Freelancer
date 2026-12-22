<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__.'/includes/job-seo.php';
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
           FROM jobs j JOIN users u ON u.id=j.client_id LEFT JOIN categories cat ON cat.id = j.category_id
           WHERE j.company_id = ? AND " . active_job_sql() . " ORDER BY j.created_at DESC, j.id DESC", [$c['name'], $c['logo'], $id])->fetchAll();
$rating = user_rating($c['user_id']);
$totalJobs = (int)q("SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status IN " . PUBLIC_JOB_STATUSES, [$id])->fetchColumn();

$openCount = count($jobs);
$noIndex = $c['is_banned'] || $c['status'] !== 'approved';
$pageTitle = $c['name'] . ($openCount ? ' Jobs and Careers' : ' Company Profile');
$canonical = url_company($c);
if (!$isOwner && empty($_SESSION['cv'][$id])) { $_SESSION['cv'][$id] = 1; q('UPDATE companies SET views = views + 1 WHERE id = ?', [$id]); }
$intro = $openCount ? "Explore $openCount open " . ($openCount === 1 ? 'job' : 'jobs') . " at " . $c['name'] . '.' : 'View the company profile of ' . $c['name'] . '.';
$pageDesc = mb_strimwidth(trim($intro . ' ' . preg_replace('/\s+/u', ' ', (string)$c['about'])), 0, 155, '...');
if (!$noIndex) {
    $companyUrl = SITE_URL . '/' . $canonical;
    $org = array_filter(['@type'=>'Organization', 'name'=>$c['name'], 'description'=>$c['about'],
        'logo'=>$c['logo'] ? SITE_URL.'/uploads/logos/'.rawurlencode($c['logo']) : null,
        'url'=>preg_match('~^https?://~i', (string)$c['website']) ? $c['website'] : null]);
    $headExtra = job_breadcrumbs($c['name'], $canonical, 'companies.php', 'Companies');
    $headExtra .= '<script type="application/ld+json">'.json_encode([
        '@context'=>'https://schema.org', '@type'=>'WebPage', 'name'=>$pageTitle, 'url'=>$companyUrl,
        'description'=>$pageDesc, 'mainEntity'=>$org
    ], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES).'</script>';
}
include __DIR__ . '/includes/header.php';
?>
<nav class="container" aria-label="Breadcrumb" style="padding-block:16px"><a href="./">Home</a> / <a href="companies.php">Companies</a> / <?= e($c['name']) ?></nav>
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
        <?php if (!$noIndex && ($isOwner || is_admin())): ?>
          <details class="small" style="margin:16px 0">
            <summary>Link to this profile from your careers page</summary>
            <p>Copy this optional HTML to your own website. The openings here update automatically.</p>
            <textarea aria-label="Company careers link" readonly rows="5" style="width:100%" onclick="this.select()"><?= e('<a href="'.e($companyUrl).'">View '.e($c['name']).' careers on Talent Freelancer</a>') ?></textarea>
          </details>
        <?php endif; ?>
        <?php if ($c['status'] === 'approved'): ?><?= share_buttons(SITE_URL . '/' . url_company($c), $c['name'] . ' is hiring on ' . SITE_NAME) ?><?php endif; ?>
        <?php if (!$c['show_email'] && !$c['show_phone'] && !$isOwner && !is_admin()): ?><p class="small muted">This employer keeps contact details private. Apply to their jobs and they will contact you.</p><?php endif; ?>
      </div>
    </aside>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
