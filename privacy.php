<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Privacy Policy';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow prose">
    <h1>Privacy Policy</h1>
    <p class="muted">Last updated: <?= date('F Y') ?>. This is a starting template — have it reviewed for your jurisdiction (e.g. GDPR, India DPDP Act).</p>
    <h3>What we collect</h3>
    <ul>
      <li>Account details: name, email, password (stored only as a secure hash).</li>
      <li>Profile details you choose to add: photo, headline, bio, skills, rate, location, website.</li>
      <li>Content you create: jobs, proposals, reviews and reports.</li>
      <li>A session cookie needed to keep you logged in. We do not use advertising trackers.</li>
    </ul>
    <h3>Optional social promotion</h3>
    <p>Your banner preview is private. If you request promotion, our team reviews the saved banner and caption for public sharing on the specified Facebook Page. We retain your selections, consent time, review status and delivery reference to manage that request. Student promotion is for adults and excludes photos and contact details. Withdraw from your banner page or contact us to request removal. Copies made by other people can remain outside our control.</p>
    <h3>Optional analytics</h3>
    <p>When enabled, Google Analytics loads only after you allow analytics. Google receives public page addresses, device information and online identifiers to measure visits. We store your choice in this browser. Use Analytics preferences in the footer to stop future measurement. You can clear existing cookies in your browser.</p>
    <h3>How we use it</h3>
    <p>To measure visits with permission and run the marketplace, we show your profile and jobs, send notifications, prevent abuse, and reply to support requests. We do not sell your data.</p>
    <h3>What is public</h3>
    <p>Your profile (except email), jobs you post and reviews are public. Proposals – and your email and phone – are visible only to you and the employers whose jobs you apply to.</p>
    <h3>Your rights</h3>
    <p>You can edit your profile at any time and delete your account from Edit profile, which removes your data. For other requests email <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
