<?php
require_once __DIR__.'/includes/functions.php';
require_admin();
require_once __DIR__.'/includes/banner/library.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
$noIndex=true;
$groups=['jobs'=>'Job alerts','students'=>'Student welcomes','companies'=>'Companies','marketing'=>'Campaigns','guides'=>'Blog posts','events'=>'Festivals','calendar'=>'Calendar','due'=>'Due for review','all'=>'All banners'];
$group=input('group','jobs');
if(!isset($groups[$group])) $group='jobs';
$format=input('format','square');
if (!isset(BANNER_FORMATS[$format])) $format='square';
$ref=input('ref');
$search=mb_substr(input('search'),0,70);
$page=max(1,(int)input('page','1'));
$base='banner-library.php?'.http_build_query(['group'=>$group,'format'=>$format,'search'=>$search,'page'=>$page]);
if(is_post()) verify_csrf();
try {
    library_install();
    $media=input('image');
    if ($media!=='') {
        session_write_close();
        $item=library_items($media)[$media]??null;
        if (!$item || !hash_equals($item['version'],input('v'))) {
            http_response_code(404); exit('This banner changed or is no longer available. Refresh the library.');
        }
        $thumb=input('size')==='thumb';
        $png=banner_png($item['payload'],$item['design'],$format,$thumb);
        header('Content-Type: image/png');
        if (input('save')==='1') header('Content-Disposition: attachment; filename="talent-'.preg_replace('/[^a-z0-9-]/','',$media).'-'.$format.'.png"');
        echo $png; exit;
    }
    $items=library_items();
    if(is_post()) {
        $action=$_POST['action']??'';
        $item=$items[$ref]??null;
        $day=input('day');
        if ($action==='auto' && $group==='jobs') {
            $added=studio_schedule('',library_day(),'',$format,'');
            flash($added?'success':'error',$added?"Added $added job reminders for the next seven days.":"No free slots or new distinct jobs.");
        } elseif (!$item || !hash_equals($item['version'],input('v'))) {
            flash('error','Refresh the library before editing a changed banner.');
        } elseif ($action==='rotate') {
            q("INSERT INTO banner_plans(ref_key,revision) VALUES (?,1) ON DUPLICATE KEY UPDATE revision=revision+1",[$ref]);
            flash('success','Design refreshed. No post was sent.');
        } elseif ($action==='clear') {
            q("UPDATE banner_plans SET plan_day=NULL,plan_time=NULL WHERE ref_key=?",[$ref]);
            flash('success','Removed from calendar.');
        } elseif ($action==='plan' && library_valid_day($day) && in_array(input('hour'),LIBRARY_TIMES,true)) {
            $added=studio_schedule($ref,$day,input('hour'),$format,input('v'));
            flash($added?'success':'error',$added?'Private reminder saved.':'Duplicate job, past time, or slot already taken. Check the calendar.');
        } else flash('error','Choose today or a future date.');
        redirect($base.($item?'#'.$ref:''));
    }
} catch(DomainException $error) {
    flash('error','Refresh before scheduling.'); redirect($base);
} catch(Throwable $error) {
    http_response_code(503); exit('Banner library unavailable. Check database and image support.');
}
$clock=gmdate('Y-m-d H:i',time()+19800);
$isDue=fn($row)=>$row['date'] && $row['date'].' '.$row['time']<=$clock;
$calendar=in_array($group,['calendar','due'],true);
$counts=array_fill_keys(array_keys($groups),0);
$counts['all']=count($items);
foreach ($items as $item) {
    $counts[$item['group']]++;
    if ($isDue($item)) $counts['due']++;
    if ($item['date']) $counts['calendar']++;
}
$filtered=array_filter($items,function($item) use ($group,$search,$isDue) {
    return (($group==='due' && $isDue($item)) || $group==='all' || $group===$item['group'] || ($group==='calendar' && $item['date']))
        && ($search==='' || stripos($item['name'].' '.$item['source'].' '.$item['key'],$search)!==false);
});
if ($calendar) uasort($filtered,fn($a,$b)=>strcmp($a['date'].$a['time'],$b['date'].$b['time']));
$pages=max(1,(int)ceil(count($filtered)/12));
$page=min($page,$pages);
$visible=array_slice($filtered,($page-1)*12,12,true);
$manifest=[];
foreach($filtered as $key=>$item) {
    $variant=$calendar?$item['format']:$format;
    $manifest[]=['url'=>'banner-library.php?'.http_build_query(['image'=>$key,'format'=>$variant,'v'=>$item['version']]),
        'name'=>preg_replace('/[^a-z0-9-]/','',$key).'-'.$variant, 'caption'=>$item['payload']['caption']];
}
$pageTitle='Banner library';
include __DIR__.'/includes/header.php';
?>
<style>
.tf-lib{margin:32px auto 70px;width:min(1180px,94%)}
.tf-lib .lib-intro{padding:clamp(20px,3vw,36px);background:linear-gradient(110deg,#081931,#104c71);color:#d9f4ff;border-radius:20px}
.tf-lib .lib-intro h1{color:white;font-size:clamp(28px,4vw,42px);margin:12px 0}
.tf-lib .lib-intro p{color:#d9f4ff;margin:4px 0}
.tf-lib .lib-intro a{color:#a1eaff;text-decoration:underline}
.tf-lib .lib-bar{display:flex;align-items:center;flex-wrap:wrap;gap:9px;margin:16px 0}
.tf-lib .lib-bar>*{max-width:100%}
.tf-lib .lib-link{border-radius:12px;background:white;padding:10px 13px;color:#384862;font-weight:600;font-size:14px;border:1px solid #dce6f2}
.tf-lib .lib-link[aria-current]{background:#123461;color:white}
.tf-lib .lib-grid{display:grid;gap:20px;grid-template-columns:repeat(auto-fill,minmax(min(315px,100%),1fr))}
.tf-lib .lib-item{padding:14px;margin:0;min-width:0;overflow-wrap:anywhere;scroll-margin-top:100px}
.tf-lib .lib-item img{display:block;width:100%;height:100%;object-fit:contain}
.tf-lib .lib-image{display:block;aspect-ratio:1;background:#edf2fa;border-radius:12px;overflow:hidden;margin-bottom:16px}
.tf-lib .lib-item h3{margin:6px 0}
.tf-lib .lib-item summary{cursor:pointer;font-weight:600;color:#1158af}
.tf-lib .lib-caption{white-space:pre-wrap;font-size:14px;background:#f3f7ff;padding:12px}
.tf-lib .lib-bar input,.tf-lib .lib-bar select{width:auto;max-width:100%;padding:10px;border:1px solid #cbd9e6;background:#fff;border-radius:10px;font:inherit;font-size:14px;color:#132a46}
.tf-lib .lib-pill{font-size:.8rem;letter-spacing:.06em;font-weight:bold;color:#80f0de}
.tf-lib .lib-day{grid-column:1/-1;margin:12px 0 0}
.tf-lib button:disabled{opacity:.55;cursor:wait}
</style>
<div class="tf-lib">
  <section class="lib-intro">
    <div class="lib-pill">ADMIN ONLY &nbsp; / &nbsp; <?= social_enabled()?'POSTING ENABLED':'POSTING OFF' ?></div>
    <h1>Banner library</h1>
    <p><?= $counts['jobs'] ?> job alerts &middot; <?= $counts['students'] ?> student welcomes &middot; 108 design combinations</p>
    <p>New eligible records appear automatically. Student images may include first names. Get permission before sharing.</p>
    <a href="banners.php">Consent, pending approvals and post history &rarr;</a>
  </section>
  <nav class="lib-bar" aria-label="Banner collections">
    <?php foreach ($groups as $key=>$title): ?>
      <a class="lib-link" <?= $key===$group?'aria-current="page"':'' ?> href="banner-library.php?group=<?= $key ?>&amp;format=<?= e($format) ?>"><?= e($title) ?> &middot; <?= $counts[$key] ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($group==='jobs' && $search===''): ?>
  <form method="post" action="<?= e($base) ?>" class="card lib-bar">
    <?= csrf_field() ?><input type="hidden" name="format" value="<?= e($format) ?>">
    <button class="btn" name="action" value="auto">Auto-plan 7 days</button>
    <span class="small">All job pages &middot; <?= e(BANNER_FORMATS[$format][0]) ?> &middot; up to 3 per day at 09:00, 13:00 and 18:00 IST.<br>
    Duplicate jobs are skipped. Private reminders only. No public posting.</span>
  </form>
  <?php endif; ?>
  <form class="lib-bar" method="get">
    <input type="hidden" name="group" value="<?= e($group) ?>">
    <input type="search" name="search" aria-label="Search banners" value="<?= e($search) ?>" placeholder="Search this collection">
    <?php if (!$calendar): ?>
    <select name="format" aria-label="Export format">
      <?php foreach (BANNER_FORMATS as $k=>[$label,$width,$height]): ?><option value="<?= $k ?>" <?= $format===$k?'selected':'' ?>><?= e($label) ?> &middot; <?= $width ?> x <?= $height ?></option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <button class="btn btn-outline">Apply</button>
    <?php if ($manifest && banner_ready()): ?><button type="button" class="btn" id="lib-zip">Generate &amp; download ZIP (<?= count($manifest) ?>)</button>
    <button type="button" id="lib-stop" hidden class="btn btn-outline">Stop</button><?php endif; ?>
    <output id="lib-status" aria-live="polite"></output>
  </form>
  <p class="small muted"><?= $calendar?'Private plan by date (India time). Items use current data and saved formats. This does not schedule public posts.':'ZIP includes all matching banners across pages and separate caption files. Check details and obtain permission before sharing.' ?></p>
  <?php if (!banner_ready()): ?><p>Rendering needs GD, FreeType and the bundled fonts.</p><?php endif; ?>
  <?php if (!$visible): ?><div class="card"><?= $calendar?'No reminders here. Use Caption and schedule on a banner to add one.':'No eligible banners match this selection.' ?></div><?php endif; ?>
  <div class="lib-grid">
  <?php $last=''; foreach ($visible as $key=>$item):
    $fmt=$calendar?$item['format']:$format;
    $url='banner-library.php?'.http_build_query(['image'=>$key,'format'=>$fmt,'v'=>$item['version']]);
    if ($calendar && $last!==$item['date']): $last=$item['date']; ?>
      <h2 class="lib-day"><?= e(date('D, j M Y',strtotime($last))) ?></h2>
    <?php endif; ?>
    <article class="card lib-item" id="<?= e($key) ?>">
      <a class="lib-image" href="<?= e($url) ?>" target="_blank" rel="noopener"><img loading="lazy" alt="<?= e($item['name']) ?>" src="<?= e($url) ?>&amp;size=thumb"></a>
      <div class="small muted"><?= e(banner_style($item['design'])) ?> &middot; <?= e(BANNER_FORMATS[$fmt][0]) ?></div>
      <?php if ($item['revision']>0): ?>
        <details class="small"><summary>Previous designs</summary>
          <ol><?php for ($back=1; $back<=min(5,$item['revision']); $back++): ?>
            <li><?= e(banner_style($item['design']-$back*10000000019)) ?></li>
          <?php endfor ?></ol>
        </details>
      <?php endif ?>
      <h3><?= e($item['name']) ?></h3>
      <p class="small"><?= e($item['source']) ?><?= $item['date']?' &middot; '.e($item['date'].' '.($item['time']?$item['time'].' IST':'Date only')):'' ?></p>
      <form method="post" action="<?= e($base) ?>">
        <?= csrf_field() ?><input type="hidden" name="ref" value="<?= e($key) ?>"><input type="hidden" name="v" value="<?= e($item['version']) ?>">
        <input type="hidden" name="format" value="<?= e($fmt) ?>">
        <div class="lib-bar">
          <a class="btn btn-sm" href="<?= e($url) ?>&amp;save=1">Download PNG</a>
          <button class="btn btn-sm btn-outline" name="action" value="rotate" formnovalidate>Regenerate</button>
        </div>
        <details><summary>Caption &amp; schedule</summary>
          <p class="lib-caption"><?= e($item['payload']['caption']) ?></p>
          <div class="lib-bar">
            <input type="date" name="day" aria-label="Plan date" min="<?= library_day() ?>" value="<?= e($item['date']) ?>" required>
            <select name="hour" aria-label="Time in India">
              <?php foreach (LIBRARY_TIMES as $hour): ?><option value="<?= $hour ?>" <?= $item['time']===$hour?'selected':'' ?>><?= $hour ?> IST</option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm" name="action" value="plan">Schedule reminder</button>
            <?php if ($item['date']): ?><button formnovalidate class="btn btn-sm btn-outline" name="action" value="clear">Clear reminder</button><?php endif; ?>
          </div>
        </details>
      </form>
    </article>
  <?php endforeach; ?>
  </div>
  <nav class="lib-bar" aria-label="Pages">
    <?php for($p=1;$p<=$pages;$p++): ?>
      <a class="lib-link" <?= $p===$page?'aria-current="page"':'' ?> href="<?= e('banner-library.php?'.http_build_query(compact('group','format','search')+['page'=>$p])) ?>"><?= $p ?></a>
    <?php endfor; ?>
  </nav>
</div>
<script type="application/json" id="lib-files"><?= json_encode($manifest,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="assets/js/banner-library.js?v=1"></script>
<?php include __DIR__.'/includes/footer.php'; ?>

