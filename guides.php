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
} elseif ($slug !== '') {
    http_response_code(404);
    $noIndex = true;
    $pageTitle = 'Guide unavailable';
    $pageDesc = 'Explore the available guides below.';
}
include __DIR__.'/includes/header.php';
$hero = ['eyebrow'=>'Career guides','title'=>$pageTitle,'sub'=>$pageDesc];
include __DIR__.'/includes/page-hero.php';
?>
<div class="container section stack" style="max-width:820px">
<?php if ($guide): ?>
  <a href="guides.php">&larr; All career guides</a>
  <article class="card stack" style="line-height:1.8;overflow-wrap:anywhere">
    <?php foreach (preg_split('/\R/u', $guide['body']) as $line):
        if (trim($line)==='') continue;
        echo substr($line,0,3)==='## ' ? '<h2>'.e(substr($line,3)).'</h2>' : '<p>'.e($line).'</p>';
    endforeach; ?>
    <a href="cv-templates.php">Build your resume</a>
  </article>
  <?php related_openings("LOWER(j.title) LIKE LOWER(?)", ['%'.$guide['keyword'].'%']); ?>
  <a class="btn btn-outline" href="jobs.php">Browse all jobs</a>
<?php else: ?>
  <?php foreach ($items as $key=>$item): ?>
  <article class="card stack">
    <h2><a href="guides.php?article=<?= e($key) ?>"><?= e($item['title']) ?></a></h2>
    <p><?= e($item['summary']) ?></p>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
