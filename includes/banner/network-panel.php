<?php
if (!function_exists('is_admin') || !is_admin()) { http_response_code(403); exit; }
$ig=$tab==='instagram';
$platform=$ig?'Instagram':'LinkedIn';
$ready=tf_fb_ready() && $networkRow!==null && !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
$usable=$ready && $networkRow && tf_network_crypt($tab,$networkRow['account_id'],$networkRow['encrypted_token'],false)!=='';
?>
<style>
.network-panel{max-width:820px;display:grid;gap:18px;overflow-wrap:anywhere}
.network-panel .card{display:grid;gap:16px;min-width:0}
.network-panel .line{display:flex;align-items:center;flex-wrap:wrap;gap:12px}
.network-panel h2,.network-panel p{margin:0}
.network-panel .brand{display:grid;place-items:center;width:48px;height:48px;color:white;font:700 24px Arial;border-radius:14px;background:#0a66c2}
.network-panel .ig{background:linear-gradient(135deg,#6936bd,#c22965,#dd6939)}
.network-panel .state{border-radius:25px;background:#edf2fb;color:#3f5476;font-size:13px;font-weight:650;padding:7px 12px}
.network-panel .good{background:#dcf8ec;color:#086548}
.network-panel summary{font-weight:700;cursor:pointer}
.network-panel li{margin:10px 0}
</style>
<div class="network-panel">
  <h1><?= $platform ?> connection</h1>
  <section class="card">
    <div class="line">
      <span class="brand <?= $ig?'ig':'' ?>" aria-hidden="true"><?= $ig?'IG':'in' ?></span>
      <div class="grow">
        <h2><?= $networkRow?e(($ig?'@':'').$networkRow['display_name']):'Talent Freelancer' ?></h2>
        <p class="small muted"><?= $ig?'Instagram professional account':'LinkedIn Company Page' ?></p>
      </div>
      <span class="state <?= $usable?'good':'' ?>"><?= $usable?'Connected':($networkRow?'Check connection':'Not connected') ?></span>
    </div>
    <?php if ($networkRow): ?>
      <p>Account ID <?= e($networkRow['account_id']) ?> &middot; Last verified <?= e($networkRow['verified_at']) ?> UTC</p>
    <?php endif; ?>
    <p><?= $ig?'Only the professional account linked to Talent Freelancer - Jobs (Facebook Page 614037728454155) can connect.':'Use the numeric Page ID for Talent Freelancer or Talent Freelancer - Jobs. The token must belong to an approved Page administrator.' ?></p>
    <form method="post" autocomplete="off" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="network" value="<?= e($tab) ?>">
      <input type="hidden" name="current_id" value="<?= e($networkRow['account_id']??'') ?>">
      <?php if ($networkRow): ?>
        <div class="line">
          <button class="btn btn-outline" name="network_action" value="check" formnovalidate <?= $usable?'':'disabled' ?>>Check connection</button>
          <button class="btn btn-outline" style="color:#a12234" name="network_action" value="disconnect" formnovalidate onclick="return confirm('Remove this connection from the website? Other accounts will stay connected.')">Disconnect</button>
        </div>
      <?php endif; ?>
      <?php if ($ready): ?>
        <?php if (!$networkRow): ?>
          <label><?= $ig?'Instagram username':'LinkedIn Company Page ID' ?>
            <input name="target" required maxlength="<?= $ig?31:19 ?>" placeholder="<?= $ig?'@username':'Numeric organization ID' ?>" <?= $ig?'':'inputmode="numeric"' ?>>
          </label>
        <?php endif; ?>
        <label><?= $ig?'Facebook Page access token with Instagram access':'LinkedIn member access token' ?>
          <input type="password" name="network_token" minlength="20" maxlength="4096" required autocomplete="new-password" spellcheck="false" placeholder="Paste access token here">
        </label>
        <small>Never enter your password or app secret. Tokens are encrypted before storage.</small>
        <button class="btn" name="network_action" value="connect"><?= $networkRow?'Replace and verify token':'Connect '.$platform ?></button>
      <?php else: ?>
        <p class="alert alert-error">Connection unavailable. Check HTTPS, cURL, OpenSSL, private server key and database access.</p>
      <?php endif; ?>
    </form>
    <details><summary>How to connect <?= $platform ?></summary>
      <?php if ($ig): ?>
        <ol><li>Link your professional account to Talent Freelancer - Jobs in <a href="https://business.facebook.com/latest/home?business_id=1774226010092852&amp;page_id=614037728454155" target="_blank" rel="noopener noreferrer">Meta Business Suite</a>.</li>
        <li>Use <a href="https://developers.facebook.com/tools/explorer/" target="_blank" rel="noopener noreferrer">Meta Graph API Explorer</a> with an authorized app to generate a Page token with Instagram basic access.</li><li>Enter the matching username and Page token here.</li></ol>
      <?php else: ?>
        <ol><li>Open <a href="https://www.linkedin.com/developers/apps" target="_blank" rel="noopener noreferrer">LinkedIn Developers</a> and select the app with organization access.</li>
        <li>Authorize a Page admin with organization lookup and admin role access. A website sign-in token alone may lack these permissions.</li>
        <li>Enter the organization ID and member access token here.</li></ol>
      <?php endif; ?>
    </details>
  </section>
  <section class="card">
    <div class="line"><h2 class="grow">Job banners</h2><span class="state">Posting off</span></div>
    <p>Connecting verifies the account only. No posts will be sent.</p>
    <div class="line"><a class="btn btn-outline" href="banner-library.php">Job banners</a><a href="banners.php">Social manager</a></div>
  </section>
</div>
