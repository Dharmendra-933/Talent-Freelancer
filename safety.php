<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Safety tips';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow prose">
    <h1>Stay safe on Talent Freelancer</h1>
    <div class="card">
      <h3>For freelancers &amp; job seekers</h3>
      <ul>
        <li><strong>Never pay to get a job.</strong> Real clients don't ask for “registration”, “training” or “equipment” fees.</li>
        <li>Agree scope, price and deadline in writing (by email or WhatsApp) before starting.</li>
        <li>For larger projects, ask for an upfront deposit or milestone payments.</li>
        <li>Don't share passwords, OTPs, bank PINs or ID documents.</li>
        <li>Be careful with links or files from people you don't know.</li>
      </ul>
    </div>
    <div class="card">
      <h3>For clients &amp; employers</h3>
      <ul>
        <li>Check profiles, portfolios and reviews before hiring.</li>
        <li>Start with a small paid test task for big projects.</li>
        <li>Pay in milestones tied to delivered work.</li>
        <li>Keep important agreements in writing (email) so there's a record.</li>
      </ul>
    </div>
    <p>See something suspicious? Use the <strong>Report</strong> link on any job or profile, or email <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
