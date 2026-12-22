</main>
<footer class="x-footer">
  <div class="x-footer-glow" aria-hidden="true"></div>
  <div class="container">
    <div class="x-footer-cta">
      <div><h3><?= e(t('Hiring or looking for work?')) ?></h3><p><?= e(t('Join the free marketplace – no fees, no limits.')) ?></p></div>
      <div class="x-cta-btns"><a href="register.php?type=seeker" class="x-btn x-btn-white"><?= e(t('Get started free')) ?></a><a href="register.php?type=employer" class="x-btn x-btn-glass"><?= e(t('Register company')) ?></a></div>
    </div>
    <div class="x-footer-grid">
      <div class="x-footer-brand">
        <img src="assets/img/logo.png" alt="<?= e(SITE_NAME) ?>" height="48" width="116" decoding="async" loading="lazy" class="logo-white">
        <p><?= e(t('The 100% free marketplace for jobs and freelance projects. Approved companies. Reviewed listings. Zero commission.')) ?></p>
        <a class="x-mail" href="mailto:<?= e(SITE_EMAIL) ?>">✉ <?= e(SITE_EMAIL) ?></a>
      </div>
      <div><h4><?= e(t('Job seekers')) ?></h4><a href="jobs.php"><?= e(t('Browse jobs')) ?></a><a href="companies.php"><?= e(t('Companies')) ?></a><a href="register.php?type=seeker"><?= e(t('Create profile')) ?></a><a href="guides.php">Career guides</a><a href="cv-templates.php"><?= e(t('Resume builder')) ?></a><a href="safety.php"><?= e(t('Safety tips')) ?></a></div>
      <div><h4><?= e(t('Employers')) ?></h4><a href="register.php?type=employer"><?= e(t('Register company')) ?></a><a href="post-job.php"><?= e(t('Post a job')) ?></a><a href="freelancers.php"><?= e(t('Find talent')) ?></a></div>
      <div><h4><?= e(t('Company')) ?></h4><a href="about.php"><?= e(t('About & FAQ')) ?></a><a href="contact.php"><?= e(t('Contact')) ?></a><a href="terms.php"><?= e(t('Terms')) ?></a><a href="privacy.php"><?= e(t('Privacy')) ?></a></div>
    </div>
    <div class="x-footer-bottom"><button type="button" class="x-install" id="install-app" hidden>📲 Install the app</button><span>© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Free for everyone, forever.</span><span>Made with ❤ for talent everywhere</span></div>
  </div>
</footer>
<?php
$gaId = analytics_measurement_id();
if (preg_match('/^G-[A-Z0-9]{6,16}$/D',$gaId) && !is_admin() && empty($noIndex)
    && in_array($current,['index.php','job.php','jobs.php','company.php','companies.php','guides.php','privacy.php'],true)): ?>
<div class="container" id="tf-consent" data-id="<?= e($gaId) ?>" style="padding-block:16px">
  <button type="button" class="btn btn-outline" id="tf-choices" hidden>Analytics preferences</button>
  <div id="tf-prompt" class="card" style="position:fixed;bottom:1rem;left:4%;width:min(92%,480px);z-index:1000;margin:0" hidden>
    <p>Allow Google Analytics cookies to measure visits to public pages? You can change this choice in the footer. <a href="privacy.php">Privacy</a></p>
    <button type="button" class="btn btn-outline" id="tf-yes">Allow analytics</button>
    <button type="button" class="btn btn-outline" id="tf-no">Decline</button>
  </div>
</div>
<script src="assets/js/analytics.js?v=1"></script>
<?php endif; ?>
<script src="assets/js/app.js?v=6"></script>
</body>
</html>
