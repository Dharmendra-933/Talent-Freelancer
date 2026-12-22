<?php
require_once __DIR__.'/includes/functions.php';
require_admin();
require_once __DIR__.'/includes/job-seo.php';
require_once __DIR__.'/includes/guides.php';
$pages = ['home'=>'Homepage','jobs'=>'All jobs'];
foreach (job_topics() as $key=>$topic) $pages[$key] = $topic[0];
$articles = career_guides(true);
$selected = input('target','home');
if (!isset($pages[$selected])) $selected = 'home';
$edit = input('edit');
if (is_post()) {
    verify_csrf();
    try {
        if (input('action') === 'analytics') {
            $measurement = strtoupper(input('measurement'));
            if ($measurement !== '' && !preg_match('/^G-[A-Z0-9]{6,16}$/D', $measurement)) {
                throw new InvalidArgumentException('Enter a GA4 measurement ID beginning with G-.');
            }
            q("INSERT INTO settings(name,value) VALUES ('ga4_id',?) ON DUPLICATE KEY UPDATE value=?", [$measurement,$measurement]);
            flash('success', $measurement ? 'Analytics ID saved. Tracking requires visitor consent.' : 'Analytics disabled.');
            redirect('seo-admin.php');
        }
        if (input('action') === 'metadata' && isset($pages[input('target')])) {
            db()->beginTransaction();
            foreach (['title'=>100,'desc'=>220] as $field=>$limit) {
                q('INSERT INTO settings(name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',
                    [seo_setting_key($selected,$field), mb_substr(input($field),0,$limit)]);
            }
            db()->commit();
            flash('success','Search preview saved.');
            redirect('seo-admin.php?target='.$selected.'#metadata');
        }
        if (input('action') === 'guide') {
            $key = $edit ?: rtrim(slugify(input('title')), '-');
            if (!$key || ($edit && !isset($articles[$edit])) || (!$edit && isset($articles[$key]))) {
                throw new InvalidArgumentException('Choose a unique title or edit the existing guide.');
            }
            $data = [];
            foreach (['title'=>150,'summary'=>240,'keyword'=>60,'body'=>12000] as $field=>$limit) {
                $v = input($field);
                if ($v === '' || mb_strlen($v)>$limit || ($field==='keyword' && strpbrk($v,'%_\\')!==false)) {
                    throw new InvalidArgumentException('Check the required fields and use plain words for the job keyword.');
                }
                $data[] = $v;
            }
            $data[] = input('published') === '1' ? 1 : 0;
            save_guide($key, $data);
            flash('success','Guide saved.');
            redirect('seo-admin.php?edit='.$key.'#editor');
        }
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        flash('error', $error instanceof InvalidArgumentException ? $error->getMessage() : 'Could not save. Check database permissions for settings and career_guides.');
    }
}
$article = $articles[$edit] ?? [];
$from = ' FROM jobs j JOIN users u ON u.id=j.client_id WHERE '.active_job_sql();
$stats = q("SELECT COUNT(*) openings, SUM(j.views) hits $from")->fetch();
$applications = q("SELECT COUNT(*) FROM proposals p JOIN jobs j ON j.id=p.job_id JOIN users u ON u.id=j.client_id WHERE ".active_job_sql())->fetchColumn();
$issues = q("SELECT j.id,j.title,j.location,j.skills,j.description $from AND
 (COALESCE(TRIM(j.location),'')='' OR COALESCE(TRIM(j.skills),'')='' OR CHAR_LENGTH(j.description)<200)
 ORDER BY j.id DESC LIMIT 50")->fetchAll();
$pageTitle = 'SEO and career guides';
$customPages = [];
foreach ($pages as $path=>$label) {
    if (setting(seo_setting_key($path,'title'),'') !== '' || setting(seo_setting_key($path,'desc'),'') !== '') {
        $customPages[] = $label;
    }
}
$published = array_filter($articles, fn($item)=>$item['published']);
$editing = isset($_GET['edit']) || is_post() && input('action')==='guide';
$noIndex = true;
include __DIR__.'/includes/header.php';
?>
<style>
.seo-overview{width:min(94%,960px);margin:0 auto;display:grid;gap:20px;padding:40px 0}
.seo-overview .card,.seo-overview form{min-width:0;overflow-wrap:anywhere}
.seo-overview summary{cursor:pointer;font-weight:700}
.seo-overview details[open]>summary{margin-bottom:16px}
.seo-overview .card>a{display:block;margin:10px 0}
.seo-overview .form input[type=text]{width:100%}
.seo-overview .seo-status{background:#e7faf2;color:#116449;padding:6px 12px;border-radius:20px;display:inline-block;font-weight:700;font-size:14px}
</style>
<div class="seo-overview">
  <section class="card">
    <span class="seo-status">Automatic SEO is on</span>
    <h1>SEO and career guides</h1>
    <p>Job titles, search descriptions, related jobs and the sitemap update with your listings. No setup or daily form filling required.</p>
    <?php if ($customPages): ?><p>Saved custom settings apply to <?= e(implode(', ', $customPages)) ?>.</p><?php endif; ?>
  </section>
  <details class="card">
    <summary>Google Analytics 4 &middot; <?= analytics_measurement_id() ? 'ID configured' : 'Off' ?></summary>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="analytics">
      <label>Web stream measurement ID<input type="text" name="measurement" maxlength="18" placeholder="G-XXXXXXXXXX" value="<?= e(analytics_measurement_id()) ?>"></label>
      <p>Only consenting visitors on public pages are measured. Clear the ID to disable tracking.</p>
      <button class="btn">Save Analytics settings</button>
    </form>
  </details>
  <section class="card stack">
    <h2>Active listings</h2>
    <p><?= number_format($stats['openings']) ?> jobs &middot; <?= number_format((int)$stats['hits']) ?> recorded views &middot; <?= number_format($applications) ?> applications &middot; <?= count($pages)-2 ?> collections</p>
    <p class="muted">Lifetime site totals for currently open jobs. Check Google clicks and indexing separately in Search Console.</p>
    <div class="chips"><a class="chip" href="sitemap.xml">View sitemap</a><a class="chip" href="https://search.google.com/search-console">Search Console</a><a class="chip" href="https://search.google.com/test/rich-results">Rich Results Test</a></div>
    <details><summary>Listing checks (up to 50 recent issues)</summary>
      <?php if (!$issues): ?>No missing locations, missing skills or short descriptions found.<?php endif; ?>
      <?php foreach ($issues as $row): ?>
      <p><a href="<?= e(url_job($row)) ?>"><?= e($row['title']) ?></a> &middot;
      <?= implode(', ',array_filter([!trim((string)$row['location'])?'Missing location':'',!trim((string)$row['skills'])?'Missing skills':'',mb_strlen($row['description'])<200?'Review short description':''])) ?></p>
      <?php endforeach; ?>
    </details>
  </section>
  <section class="card">
    <h2>Published guides (<?= count($published) ?>)</h2>
    <p class="muted">Matching job links refresh automatically as openings change.</p>
    <?php foreach ($published as $slug=>$row): ?>
      <a href="guides.php?article=<?= e($slug) ?>"><?= e($row['title']) ?></a>
    <?php endforeach; ?>
  </section>
  <details class="card" id="metadata" <?= isset($_GET['target']) || input('action')==='metadata' ? 'open' : '' ?>>
    <summary>Optional settings for search titles and descriptions</summary>
    <form method="get" action="seo-admin.php#metadata" class="form">
      <label>Page<select name="target"><?php foreach ($pages as $key=>$label): ?><option value="<?= e($key) ?>" <?= $selected===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-outline">Load page settings</button>
    </form>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="metadata"><input type="hidden" name="target" value="<?= e($selected) ?>">
      <strong><?= e($pages[$selected]) ?></strong>
      <label>Title without site name<input type="text" maxlength="100" name="title" value="<?= e(setting(seo_setting_key($selected,'title'),'')) ?>"></label>
      <label>Description<textarea maxlength="220" name="desc"><?= e(setting(seo_setting_key($selected,'desc'),'')) ?></textarea></label>
      <p class="muted small">Leave a field blank to use the automatic version.</p>
      <button class="btn">Save page settings</button>
    </form>
  </details>
  <details class="card" <?= $editing ? 'open' : '' ?>>
    <summary>Optional guide editor</summary>
    <a href="seo-admin.php?edit=#editor">+ New guide</a>
    <?php foreach ($articles as $key=>$row): ?>
      <a href="seo-admin.php?edit=<?= e($key) ?>#editor"><?= e($row['title']) ?> (<?= $row['published']?'Published':'Draft' ?>)</a>
    <?php endforeach; ?>
    <form id="editor" method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="guide"><input type="hidden" name="edit" value="<?= e($edit) ?>">
      <label>Guide title<input type="text" name="title" maxlength="150" required value="<?= e(input('action')==='guide'?input('title'):($article['title']??'')) ?>"></label>
      <label>Summary<textarea name="summary" required maxlength="240"><?= e(input('summary',$article['summary']??'')) ?></textarea></label>
      <label>Related job title keyword<input type="text" required name="keyword" maxlength="60" value="<?= e(input('keyword',$article['keyword']??'')) ?>"></label>
      <label>Article (start headings with ## followed by a space)<textarea required name="body" rows="14" maxlength="12000"><?= e(input('body',$article['body']??'')) ?></textarea></label>
      <label><input type="checkbox" name="published" value="1" <?= !empty($article['published'])?'checked':'' ?>> Publish on site and in sitemap</label>
      <button class="btn">Save guide</button>
    </form>
  </details>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
