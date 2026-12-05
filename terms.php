<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Terms of Service';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow prose">
    <h1>Terms of Service</h1>
    <p class="muted">Last updated: <?= date('F Y') ?>. This is a starting template — have it reviewed by a legal professional for your jurisdiction.</p>
    <h3>1. The service</h3>
    <p><?= e(SITE_NAME) ?> is a free online marketplace that lets clients post jobs and projects and lets freelancers and job seekers apply. We do not charge fees or commission, and we do not process payments.</p>
    <h3>2. Your account</h3>
    <p>You must provide accurate information, be at least 18 years old, and keep your password secure. You are responsible for activity on your account.</p>
    <h3>3. Agreements between users</h3>
    <p><strong><?= e(SITE_NAME) ?> is only a listing platform.</strong> We do not employ anyone, do not conduct interviews, do not take part in conversations between users, and do not process or guarantee any payment. Our approval of a company, job or profile is a basic content check, not a background check or a guarantee of identity, quality or legality. Users must do their own checks before sharing personal information, starting work or paying anyone.</p>
    <p>Contracts, payments and deliverables are agreed directly between clients and freelancers. <?= e(SITE_NAME) ?> is not a party to those agreements and is not responsible for payment disputes, work quality or the conduct of users.</p>
    <h3>4. Prohibited content and behaviour</h3>
    <ul>
      <li>Jobs that require applicants to pay any fee, or that are illegal, fraudulent, adult or discriminatory.</li>
      <li>Spam, fake reviews, impersonation, harassment or collecting other users' personal data.</li>
      <li>Uploading malware or attempting to break the site's security.</li>
    </ul>
    <p>We may remove content or suspend accounts that break these rules.</p>
    <h3>5. Disclaimer</h3>
    <p>The service is provided “as is” without warranties. To the extent permitted by law, we are not liable for losses arising from use of the site or from dealings between users.</p>
    <h3>6. Contact</h3>
    <p>Questions: <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
