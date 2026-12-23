<?php
if (!function_exists('is_admin') || !is_admin()) { http_response_code(403); exit; }
$ready=tf_fb_ready() && $fbRow!==null && (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off');
$usable=$fbRow && $ready && tf_fb_token($fbRow)!=='';
?>
<style>
.fb-panel{max-width:820px;display:grid;gap:18px}
.fb-panel .fb-line{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.fb-panel .fb-logo{display:grid;place-items:center;width:48px;height:48px;background:#1764dc;color:white;border-radius:14px;font:bold 38px Arial}
.fb-panel h2,.fb-panel p{margin:0}
.fb-panel .fb-status{padding:6px 12px;border-radius:30px;background:#f1f4fa;color:#40577a;font-weight:650;font-size:13px}
.fb-panel .fb-good{background:#dcf8ec;color:#086548}
.fb-panel .fb-spread{display:grid;gap:16px}
.fb-panel .fb-danger{color:#ae2237;border-color:#edbbbf}
.fb-panel details summary{font-weight:700;cursor:pointer}
.fb-panel li{margin:8px 0}
</style>
<div class="fb-panel">
  <h1>Facebook connection</h1>
  <section class="card fb-spread">
    <div class="fb-line">
      <span class="fb-logo" aria-hidden="true">f</span>
      <div class="grow"><h2>Talent Freelancer - Jobs</h2><p class="muted small">Page ID <?= TF_TARGET_PAGE ?></p></div>
      <span class="fb-status <?= $usable?'fb-good':'' ?>"><?= $usable?'Connected':($fbRow?'Check connection':'Not connected') ?></span>
    </div>
    <?php if ($fbRow): ?>
      <p>Last verified <?= e($fbRow['verified_at']) ?> UTC</p>
      <form method="post" class="fb-line">
        <?= csrf_field() ?>
        <button class="btn btn-outline" name="fb_action" value="check" <?= $usable?'':'disabled' ?>>Check connection</button>
        <button class="btn btn-outline fb-danger" name="fb_action" value="disconnect" onclick="return confirm('Remove the saved token from this website and pause posting? Facebook permissions are managed separately in Meta.')">Disconnect</button>
      </form>
    <?php endif; ?>
    <p>Only this Page can connect. Connecting does not publish anything or enable automatic posting.</p>
    <?php if (!$ready): ?>
      <div class="alert alert-error">Connection setup needs HTTPS, PHP cURL, OpenSSL, database access and a private server key. Configure TF_FACEBOOK_KEY with at least 32 random characters in the private server config if APP_SECRET is missing or still the default.</div>
    <?php else: ?>
      <form method="post" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <label>Facebook Page access token
          <input type="password" name="page_token" required minlength="20" maxlength="4096" autocomplete="new-password" spellcheck="false" placeholder="Paste the Page token here">
        </label>
        <small>Use a Page token only. Never enter your Facebook password or app secret. The token is encrypted before storage.</small>
        <button class="btn" name="fb_action" value="connect"><?= $fbRow?'Replace and verify token':'Connect Facebook Page' ?></button>
      </form>
    <?php endif; ?>
    <details><summary>How to get a Page token</summary>
      <ol>
        <li>Open <a href="https://developers.facebook.com/apps/<?= TF_FB_APP ?>/" target="_blank" rel="noopener noreferrer">Talent Freelancer Jobs</a> and configure Page posting permissions.</li>
        <li>In <a href="https://developers.facebook.com/tools/explorer/" target="_blank" rel="noopener noreferrer">Meta Graph API Explorer</a>, select that app and authorize only Talent Freelancer - Jobs. Choose a Page access token for the Page ID shown above.</li>
        <li>Paste it in this form only. If the token expires, replace it here. Verification checks Page identity. Publishing permission is separate.</li>
      </ol>
    </details>
  </section>
  <section class="card fb-spread">
    <div class="fb-line"><h2 class="grow">Job banners</h2><span class="fb-status"><?= $usable && social_enabled()?'Posting enabled':'Posting off' ?></span></div>
    <p>Review banners and captions in Social. Publishing requires the server worker and separate approval.</p>
    <div class="fb-line"><a class="btn btn-outline" href="banners.php">Manage posting</a><a href="banner-library.php">Job banners</a></div>
  </section>
</div>
