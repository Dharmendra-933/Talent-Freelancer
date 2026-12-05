<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About & FAQ';
$pageDesc = 'Talent Freelancer is a completely free jobs and freelance marketplace. Learn how it works and why we charge zero fees.';
$faqs = [
    'Is Talent Freelancer really free?' => 'Yes. Posting unlimited jobs, creating a profile, applying, viewing profiles, messaging and hiring are all free. There are no paid packages, no commission and no fees for bids or connects.',
    'How do payments work?' => 'Clients and freelancers agree payment terms directly (bank transfer, UPI, PayPal, Wise, etc.). Because we do not process payments, we never take a cut. Use milestones and agree on scope by email or WhatsApp before starting work.',
    'Who can post jobs?' => 'Employers register their company. After our team approves the company, they can post unlimited jobs and projects for free. Every job is reviewed before it appears on the website.',
    'Why do profiles and jobs need approval?' => 'A quick review of every company, job and profile helps reduce spam and scams. It is a basic content check – not an identity or background check – so always do your own checks before sharing documents, starting work or paying anyone.',
    'Is my phone number or email public?' => 'No. Candidate contact details are only shown to employers you apply to. Employers choose whether their company email and phone are shown publicly – they are hidden by default.',
    'What kind of work can be posted?' => 'Freelance projects, contracts, part-time and full-time jobs — remote, on-site or hybrid. Jobs must be legal and must never ask applicants to pay.',
    'How are reviews protected?' => 'Reviews can only be left after a client marks a job as completed, and only between the client and the people hired for that job.',
    'How do you keep the platform safe?' => 'Any member can report a job or profile. Our team reviews reports and suspends accounts that break the rules.',
    'How do I delete my account?' => 'Go to Edit profile → Delete account. All your data is removed immediately.',
];
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'About us', 'title' => 'Talent should keep what it earns', 'sub' => 'A free, moderated marketplace for jobs and freelance projects – for everyone.']; include __DIR__ . '/includes/page-hero.php'; ?>
<section class="section">
  <div class="container narrow">
    <div class="card">
    <h2>Our mission</h2>
    <p class="lead">We built Talent Freelancer because talent should keep what it earns. Big marketplaces take 10–20% of freelancer income and add fees for clients. We take nothing.</p>
    <p>Our mission is simple: a clean, trustworthy place where businesses post jobs and projects, and skilled people find work — without middle-man fees.</p>
    </div>
    <h2>Frequently asked questions</h2>
    <?php foreach ($faqs as $q => $a): ?>
      <details class="faq card"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
    <?php endforeach; ?>
    <p>Still have questions? <a href="contact.php">Contact us</a>.</p>
  </div>
</section>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(function ($q, $a) { return ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]]; }, array_keys($faqs), $faqs),
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
