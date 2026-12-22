<?php
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/job-seo.php';
require_once __DIR__.'/includes/guides.php';
$items = career_guides();
$slug = input('article');
$guide = $items[$slug] ?? null;
$canonical = 'guides.php';
$pageTitle = 'Career Guides for Job Seekers';
$pageDesc = 'Practical examples for choosing jobs, writing a resume and preparing for interviews.';
if ($guide) {
    $canonical .= '?article='.$slug;
    $pageTitle = $guide['title'];
    $pageDesc = $guide['summary'];
    $headExtra = '<script type="application/ld+json">'.json_encode([
        '@context'=>'https://schema.org','@type'=>'Article','headline'=>$pageTitle,
        'description'=>$pageDesc,'url'=>SITE_URL.'/'.$canonical,
        'author'=>['@type'=>'Organization','name'=>SITE_NAME,'url'=>SITE_URL]
    ], JSON_HEX_TAG).'</script>';
    $headExtra .= job_breadcrumbs($pageTitle, $canonical, 'guides.php', 'Career guides');
} elseif ($slug !== '') {
    http_response_code(404);
    $noIndex = true;
    $pageTitle = 'Guide unavailable';
    $pageDesc = 'Explore the available guides below.';
}
$heading = $pageTitle;
$bodyClass = 'career-page';
$headExtra = ($headExtra ?? '').'<link rel="stylesheet" href="assets/css/guides.css?v=1">';
include __DIR__.'/includes/header.php';
$hero = ['eyebrow'=>'Career guides','title'=>$heading,'sub'=>$pageDesc];
include __DIR__.'/includes/page-hero.php';
?>
<div class="container section guide-layout <?= $guide ? 'guide-detail' : 'guide-grid' ?>">
<?php if ($guide): ?>
  <nav class="guide-nav"><a href="guides.php">&larr; All career guides</a><span><?= max(1,ceil(str_word_count($guide['body'])/200)) ?> min read</span></nav>
  <article class="card guide-copy">
    <?php foreach (preg_split('/\R/u', $guide['body']) as $line):
        if (trim($line)==='') continue;
        echo substr($line,0,3)==='## ' ? '<h2>'.e(substr($line,3)).'</h2>' : '<p>'.e($line).'</p>';
    endforeach; ?>

  </article>
  <aside class="guide-side">
  <?php related_openings("LOWER(j.title) LIKE LOWER(?)", ['%'.$guide['keyword'].'%']); ?>
  <a class="btn" href="jobs.php">Browse all jobs &rarr;</a>
  <a class="btn btn-outline" href="cv-templates.php">Build your resume</a>
  </aside>
<?php else: ?>
  <?php foreach ($items as $key=>$item): ?>
  <article class="card guide-tile">
    <span class="guide-time"><?= max(1,ceil(str_word_count($item['body'])/200)) ?> min read</span>
    <h2><a href="guides.php?article=<?= e($key) ?>"><?= e($item['title']) ?></a></h2>
    <p><?= e($item['summary']) ?></p>
    <span aria-hidden="true">Read guide &rarr;</span>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
