<?php
require_once __DIR__.'/includes/functions.php';
require_admin();
require_once __DIR__.'/includes/banner/social.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
if (is_post()) verify_csrf();
$admin=is_admin();
$id=(int)input('card');
$noIndex=true;
$row=null;
$data=null;
try {
    social_install();
    if (!$id && !is_post() && input('sample')==='') social_job_drafts();
    if (is_post()) {
        $ok=social_locked(function() use ($id,$admin) {
            if ($admin && ($_POST['action']??'')==='switch') {
                $enabled=input('enabled')==='1';
                if ($enabled && (!social_page() || !banner_ready() || !function_exists('curl_init'))) return false;
                $page=$enabled ? social_page() : '';
                q("INSERT INTO settings(name,value) VALUES('social_enabled_for',?) ON DUPLICATE KEY UPDATE value=?",[$page,$page]);
                return true;
            }
            return social_transition($id,(string)($_POST['action']??''),$_POST);
        });
        flash($ok?'success':'error',$ok?'Banner settings updated.':'Update blocked. Refresh the preview and check eligibility and consent.');
        redirect('banners.php'.($id?'?card='.$id:''));
    }
    if ($id) {
        $row=q('SELECT * FROM social_cards WHERE id=?',[$id])->fetch();
        if (!$row || ($admin ? ($row['phase']==='draft' && $row['kind']!=='job') : (int)$row['owner_id']!==uid())) {
            http_response_code(404); exit('Not available');
        }
        $data=$row['phase']==='draft' ? social_payload($row,true) : social_valid($row);
    }
    if (!is_post() && (input('sample')!=='' || input('png')!=='' || input('thumbnail')==='1')) session_write_close();
    if ($admin && input('sample')!=='' && ctype_digit(input('sample')) && (int)input('sample')<108) {
        $n=(int)input('sample');
        $sample=intdiv($n,6)%2===0
          ? ['kind'=>'job','title'=>['PHP Developer','Social Media Manager','Support Executive','Graphic Designer','Data Analyst','Frontend Developer'][$n%6],
             'subtitle'=>'Sample vacancy','facts'=>['Gurugram  /  Full-time','Example only'],'url'=>SITE_URL.'/jobs.php']
          : ['kind'=>'student','title'=>['Ananya!','Riya!','Aditya!','Rahul!','Priya!','Aman!'][$n%6],
             'subtitle'=>'Welcome to Talent Freelancer','facts'=>['BCA  /  Fresher','Excel  +  Graphic Design']];
        $png=banner_png($sample,$n,'square',input('size')==='thumb');
        header('Content-Type: image/png');
        echo $png; exit;
    }
    if (input('thumbnail')==='1' && !$admin && $row && $row['phase']==='draft' && $data) {
        $png=banner_png($data,social_design($row));
        header('Content-Type: image/png');
        echo $png; exit;
    }
    if (input('png')!=='') {
        if (!$data || !hash_equals(social_digest($data,$row),input('png'))) {
            http_response_code(404); exit('Preview expired');
        }
        $format=$row['phase']==='draft' && isset(BANNER_FORMATS[input('format')]) ? input('format') : 'square';
        $png=banner_png($data,social_design($row),$format);
        header('Content-Type: image/png');
        if (input('download')==='1') header('Content-Disposition: attachment; filename="talent-banner.png"');
        echo $png; exit;
    }
} catch(Throwable $error) {
    http_response_code(503);
    exit('Banner studio temporarily unavailable. No publishing action confirmed. Please refresh before trying again.');
}
$pageTitle=$admin?'Social media manager':'My social banner';
include __DIR__.'/includes/header.php';
?>
<style>
.tf-studio{width:min(1120px,92%);margin:38px auto 60px}
.tf-studio h1{font-size:clamp(26px,4vw,38px)}
.tf-studio .tf-columns{display:grid;grid-template-columns:1.1fr 1fr;align-items:start;gap:26px;margin-top:22px}
.tf-studio .tf-columns>*{min-width:0;overflow-wrap:anywhere}
.tf-studio img{display:block;width:100%;border-radius:18px;margin-bottom:16px}
.tf-studio .tf-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr));gap:14px}
.tf-studio .tf-caption{white-space:pre-line;background:#eef6ff;padding:14px;border-radius:12px;overflow-wrap:anywhere}
.tf-studio .tf-list .card{margin:0;overflow-wrap:anywhere}
.tf-studio .tf-list img{aspect-ratio:1}
@media(max-width:760px){.tf-studio .tf-columns{grid-template-columns:1fr}}
</style>
<div class="tf-studio">
<?php if ($admin && !$row): ?>
  <h1>Social media manager</h1>
  <section class="card">
    <h2>Facebook job drafts</h2>
    <p>Talent Freelancer - Jobs &middot; <?= e(TF_TARGET_PAGE) ?>. New public jobs appear here for your review. Nothing posts without approval.</p>
    <div class="tf-list">
    <?php $draftCount=0;
    foreach(q("SELECT sc.* FROM social_cards sc JOIN jobs j ON sc.source_id=j.id JOIN users u ON u.id=j.client_id
        WHERE sc.kind='job' AND sc.phase='draft' AND sc.attempted_at IS NULL AND ".active_job_sql()." ORDER BY sc.id DESC LIMIT 60")->fetchAll() as $draftRow):
        $preview=social_payload($draftRow);
        if (!$preview) continue;
        $draftCount++; ?>
      <a class="card" href="banners.php?card=<?= (int)$draftRow['id'] ?>">
        <strong><?= e($preview['title']) ?></strong>
        <p><?= e($preview['subtitle']) ?></p>Review banner &amp; caption
      </a>
    <?php endforeach; if (!$draftCount): ?><p>No new eligible jobs yet.</p><?php endif; ?>
    </div>
  </section>
  <section class="card">
    <h2>Your banner library</h2>
    <p>Live job alerts, student welcomes, career posts and festival designs. Private drafts stay with their owners.</p>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
      <a class="btn" href="banner-library.php">All job banners</a>
      <a class="btn btn-outline" href="banner-library.php?group=students">Student banners</a>
      <a class="btn btn-outline" href="banner-library.php?group=all">Generate all &amp; ZIP</a>
      <a class="btn btn-outline" href="banner-library.php?group=calendar">Calendar</a>
    </div>
  </section>
  <div class="card">
    <h2>Facebook posting is <?= social_enabled()?'on':'off' ?></h2>
    <a class="btn btn-outline" href="admin.php?tab=facebook">Manage Facebook connection</a>
    <a class="btn btn-outline" href="admin.php?tab=instagram">Instagram</a>
    <a class="btn btn-outline" href="admin.php?tab=linkedin">LinkedIn</a>
    <p>Maximum 3 posts per day, at least 3 hours apart. Scheduler <?= social_worker_ready()?'ready':'inactive (no successful check in the last 30 minutes)' ?>.</p>
    <?php if (!banner_ready()): ?><p>GD with FreeType is required for previews.</p><?php endif; ?>
    <?php if (social_page() || setting('social_enabled_for','')===TF_TARGET_PAGE): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="switch">
      <button class="btn btn-outline" name="enabled" value="<?= setting('social_enabled_for','')===TF_TARGET_PAGE?0:1 ?>"><?= setting('social_enabled_for','')===TF_TARGET_PAGE?'Pause posting':'Enable posting for approved banners' ?></button>
    </form><?php endif; ?>
  </div>
  <?php if (banner_ready()): ?>
  <section class="card">
    <h2>Design gallery</h2>
    <p>108 styles. Fictional examples only. No student photos or contact details are used. Open a design to inspect it.</p>
    <div class="tf-list">
      <?php for ($sample=0;$sample<108;$sample++): ?>
        <a href="banners.php?sample=<?= $sample ?>"><img alt="<?= intdiv($sample,6)%2===0?'Job alert':'Welcome' ?> example <?= 1+$sample ?>" loading="lazy" src="banners.php?sample=<?= $sample ?>&amp;size=thumb"></a>
      <?php endfor; ?>
    </div>
  </section>
  <?php endif; ?>
  <h2>Review and activity</h2>
  <p>Check every banner before approval. Check Facebook before resolving an uncertain delivery or removal request.</p>
  <div class="tf-list">
  <?php $recent=q("SELECT * FROM social_cards WHERE phase NOT IN ('draft','removed') ORDER BY FIELD(phase,'removal','sending','uncertain','review','queued','published'),id DESC LIMIT 60")->fetchAll();
  if (!$recent) echo '<p>No promotion requests yet.</p>';
  foreach ($recent as $r): $payload=social_valid($r); ?>
    <a class="card" href="banners.php?card=<?= (int)$r['id'] ?>">
      <?php if ($payload && banner_ready()): ?><img loading="lazy" alt="" src="banners.php?card=<?= (int)$r['id'] ?>&amp;png=<?= social_digest($payload,$r) ?>"><?php endif; ?>
      <strong><?= e(ucfirst($r['kind'])) ?> #<?= (int)$r['id'] ?> &middot; <?= e($r['phase']) ?></strong>
      <p><?= e($payload['title']??'Preview unavailable') ?></p>
    </a>
  <?php endforeach; ?>
  </div>
<?php elseif ($row):
  $draft=$row['phase']==='draft';
  $student=$row['kind']==='student';
  $choices=json_decode($row['choices'],true);
  $digest=$data?social_digest($data,$row):'';
?>
  <a href="<?= $admin?'banners.php':'dashboard.php' ?>">&larr; <?= $admin?'Social media manager':'Dashboard' ?></a>
  <h1><?= $student?'Welcome banner':'Job alert' ?></h1>
  <p>Design #<?= (int)$id ?>.<?= (int)$row['variant']+1 ?> &middot; <?= $draft?'Private preview':e(ucfirst($row['phase'])) ?></p>
  <div class="tf-columns">
    <div>
    <?php if ($data && banner_ready()): ?>
      <img alt="<?= e($data['title']) ?>" src="banners.php?card=<?= (int)$id ?>&amp;png=<?= $digest ?>">
      <a class="btn btn-outline" href="banners.php?card=<?= (int)$id ?>&amp;png=<?= $digest ?>&amp;download=1">Download PNG</a>
      <?php if ($draft): ?>
      <details style="margin:12px 0"><summary>Download other sizes</summary>
        <?php foreach(BANNER_FORMATS as $code=>[$name,$width,$height]): if ($code==='square') continue; ?>
          <p><a href="banners.php?card=<?= (int)$id ?>&amp;png=<?= $digest ?>&amp;download=1&amp;format=<?= $code ?>"><?= e($name) ?> (<?= $width ?> x <?= $height ?>)</a></p>
        <?php endforeach; ?>
      </details>
      <form method="post" style="display:inline-block;margin-top:8px">
        <?= csrf_field() ?><input type="hidden" name="card" value="<?= (int)$id ?>">
        <button class="btn" name="action" value="rotate">Try another design</button>
      </form>
      <?php endif; ?>
    <?php else: ?><div class="card">Preview unavailable. Check approval, eligibility, text and rendering support. Changed details need a new review.</div><?php endif; ?>
    </div>
    <div>
      <?php if ($student && $draft): ?>
      <form class="card form" method="post">
        <?= csrf_field() ?><input type="hidden" name="card" value="<?= (int)$id ?>">
        <h2>Personalize your welcome</h2>
        <p>No photo, contact details, address, private documents or profile link. Choose only what you want to share.</p>
        <label class="check"><input type="checkbox" name="first" value="1" <?= !empty($choices['first'])?'checked':'' ?>> Include my first name if supported</label>
        <?php foreach (['qualification'=>'Education','level'=>'Experience','skill'=>'Skill','skill2'=>'Second skill'] as $key=>$label): ?>
        <label><?= $label ?><select name="<?= $key ?>"><option value="">Leave out</option>
          <?php foreach (SOCIAL_OPTIONS[$key==='skill2'?'skill':$key] as $opt): ?><option <?= ($choices[$key]??'')===$opt?'selected':'' ?>><?= e($opt) ?></option><?php endforeach; ?>
        </select></label>
        <?php endforeach; ?>
        <button class="btn btn-outline" name="action" value="customize">Update private preview</button>
      </form>
      <?php endif; ?>
      <?php if ($data): ?><section class="card"><h2>Caption</h2><p class="tf-caption"><?= e($data['caption']) ?></p></section><?php endif; ?>
      <form class="card form" method="post">
        <?= csrf_field() ?><input type="hidden" name="card" value="<?= (int)$id ?>"><input type="hidden" name="digest" value="<?= e($digest) ?>">
        <?php if ($row['remote_id']): ?><p>Facebook reference <?= e($row['remote_id']) ?></p><?php endif; ?>
        <?php if ($admin && $draft && !$student): ?>
          <h2>Talent Freelancer - Jobs</h2>
          <?php if ($data && social_enabled()): ?>
            <label><input type="checkbox" name="checked" value="1" required> I reviewed this banner and caption and have permission to publish this job on this Page.</label>
            <button class="btn" name="action" value="queue_job">Approve for Facebook queue</button>
          <?php else: ?><p>Private draft. Publishing requires an eligible preview and an enabled Facebook connection.</p><?php endif; ?>
        <?php elseif (!$admin && $draft): ?>
          <h2>Optional public promotion</h2>
          <?php if (!social_page()): ?><p>Facebook is not connected. Nothing will be published.</p>
          <?php elseif (!$data || !social_payload($row) || !banner_ready()): ?><p>Available after approval and a valid preview.</p>
          <?php else: ?>
            <p>Only the saved preview above will be submitted. You can withdraw here. Copies shared by others may remain.</p>
            <?php if ($student): ?><label class="check"><input type="checkbox" name="adult" value="1" required>I confirm I am at least 18 years old.</label><?php endif; ?>
            <label class="check"><input type="checkbox" name="consent" value="1" required>I authorize public sharing of this exact banner and caption on the Talent Freelancer Facebook Page <?= e(social_page()) ?> after review.</label>
            <button class="btn" name="action" value="request">Request promotion</button>
          <?php endif; ?>
        <?php elseif (!$admin): ?>
          <?php if (!in_array($row['phase'],['removed','removal'],true)): ?>
          <p>Withdrawing cancels pending publication. If already sent, an admin must remove the post on Facebook.</p>
          <button class="btn btn-outline" name="action" value="withdraw">Withdraw permission</button>
          <?php else: ?><p><?= $row['phase']==='removal'?'Removal requested. An admin must confirm removal.':'Removal confirmed by admin.' ?></p><?php endif; ?>
        <?php else: ?>
          <p>Source #<?= (int)$row['source_id'] ?> &middot; Consent <?= e($row['consent_at']??'withdrawn') ?> UTC</p>
          <?php if ($row['phase']==='review' && $data && banner_ready()): ?>
            <label class="check"><input type="checkbox" name="checked" value="1" required>I reviewed the image and caption, confirmed accuracy, permission and adult eligibility, and found no private data.</label>
            <button class="btn" name="action" value="approve">Approve for queue</button>
          <?php endif; ?>
          <?php if (in_array($row['phase'],['review','queued'],true)): ?><button class="btn btn-outline" formnovalidate name="action" value="reject">Return to private draft</button><?php endif; ?>
          <?php if (in_array($row['phase'],['removal','uncertain','sending'],true)): ?><button class="btn" name="action" value="removed">I verified removal on Facebook</button><?php endif; ?>
        <?php endif; ?>
      </form>
    </div>
  </div>
<?php endif; ?>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
