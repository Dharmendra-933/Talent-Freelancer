<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/job-seo.php';

$latest = q("SELECT j.*, c.name cat_name, u.name client_name, co.name company_name, co.logo company_logo,
                (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
             FROM jobs j
             JOIN users u ON u.id = j.client_id
             LEFT JOIN companies co ON co.id = j.company_id
             LEFT JOIN categories c ON c.id = j.category_id
             WHERE " . active_job_sql() . "
             ORDER BY j.created_at DESC LIMIT 6")->fetchAll();

$catCounts = [];
foreach (q("SELECT j.category_id, COUNT(*) n FROM jobs j JOIN users u ON u.id=j.client_id WHERE " . active_job_sql() . " GROUP BY j.category_id")->fetchAll() as $r) {
    $catCounts[$r['category_id']] = $r['n'];
}

$stats = q("SELECT
    (SELECT COUNT(*) FROM users WHERE is_banned = 0 AND role = 'member' AND account_type = 'seeker') seekers,
    (SELECT COUNT(*) FROM companies WHERE status = 'approved') companies,
    (SELECT COUNT(*) FROM jobs WHERE status IN " . PUBLIC_JOB_STATUSES . ") jobs,
    (SELECT COUNT(*) FROM proposals) proposals")->fetch();

$talent = q("SELECT u.*, (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.reviewee_id = u.id) avg_rating
             FROM users u WHERE u.role='member' AND u.account_type='seeker' AND u.profile_status='approved' AND u.is_banned=0
             ORDER BY (u.avatar IS NOT NULL) DESC, u.created_at DESC LIMIT 8")->fetchAll();

$skillsMarquee = ['Web Development', 'UI/UX Design', 'Accounting', 'Content Writing', 'Digital Marketing', 'Data Entry', 'Python', 'Video Editing',
                  'Sales', 'Customer Support', 'Mobile Apps', 'SEO', 'Graphic Design', 'Tally & GST', 'Teaching', 'AI & Data', 'HR & Recruiting', 'WordPress'];

$canonical = '/';
$pageTitle = 'Find Jobs, Remote Work & Freelance Projects';
$pageDesc = 'Browse job openings by city, category and work type. Explore employer profiles, compare requirements and apply free on Talent Freelancer.';
seo_metadata('home', $pageTitle, $pageDesc);
$bodyClass = 'home';
$headExtra = '<script type="application/ld+json">' . json_encode([
    ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => SITE_NAME, 'url' => SITE_URL, 'logo' => SITE_URL . '/assets/img/logo.png', 'email' => SITE_EMAIL],
    ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => SITE_NAME, 'url' => SITE_URL,
     'potentialAction' => ['@type' => 'SearchAction', 'target' => SITE_URL . '/jobs.php?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
include __DIR__ . '/includes/header.php';
?>
<?php require __DIR__.'/includes/mobile-home.php'; ?>
<!-- ================= HERO ================= -->
<section class="x-hero" id="top">
  <div class="x-hero-bg" aria-hidden="true">
    <div class="aurora a1"></div><div class="aurora a2"></div><div class="aurora a3"></div>
    <div class="x-grid"></div>
    <canvas id="particles"></canvas>
    <div class="noise"></div>
  </div>

  <div class="container x-hero-inner">
    <div class="x-hero-copy">
      <a href="about.php" class="x-badge"><span class="x-badge-new"><?= e(t('NEW')) ?></span> <?= e(t('100% free for everyone · No fees, ever')) ?> <span aria-hidden="true">→</span></a>
      <h1 class="x-title">
        <span class="line"><?= e(t('Where great talent')) ?></span>
        <span class="line"><?= e(t('meets')) ?> <span class="rotator" data-words="<?= e(t('great companies|real projects|dream jobs|fair pay')) ?>"><span class="rot-word"><?= e(explode('|', t('great companies|real projects|dream jobs|fair pay'))[0]) ?></span></span></span>
      </h1>
      <p class="x-lead"><?= e(t('The free marketplace for jobs & freelance projects. Approved companies, reviewed listings and candidate profiles – with')) ?> <strong><?= e(t('zero commission')) ?></strong> <?= e(t('on what you earn.')) ?></p>

      <form class="x-search" action="jobs.php" method="get" id="hero-search">
        <div class="x-search-tabs" role="tablist">
          <button type="button" class="on" data-action="jobs.php" data-ph="Job title, skill or keyword"><?= e(t('Find jobs')) ?></button>
          <button type="button" data-action="freelancers.php" data-ph="Skill or role, e.g. accountant, designer"><?= e(t('Find talent')) ?></button>
          <button type="button" data-action="companies.php" data-ph="Company name or industry"><?= e(t('Companies')) ?></button>
        </div>
        <div class="x-search-row">
          <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          <input type="search" name="q" placeholder="<?= e(t('Job title, skill or keyword')) ?>" aria-label="Search">
          <button class="x-btn x-btn-primary" type="submit"><?= e(t('Search')) ?></button>
        </div>
      </form>
      <div class="x-popular">
        <span><?= e(t('Popular:')) ?></span>
        <?php foreach (['Web Developer', 'Accountant', 'Graphic Designer', 'Content Writer', 'Data Entry'] as $p): ?>
          <a href="jobs.php?q=<?= urlencode($p) ?>"><?= e($p) ?></a>
        <?php endforeach; ?>
      </div>

      <div class="x-trust">
        <div class="x-avatars"><span style="--h:200">PS</span><span style="--h:260">AK</span><span style="--h:160">RM</span><span style="--h:20">NV</span><span class="more">+</span></div>
        <p><strong><?= e(t('Free forever')) ?></strong> <?= e(t('for job seekers, students & employers.')) ?><br><span><?= e(t('Unlimited job posts · Free profile views')) ?></span></p>
      </div>
    </div>

    <!-- 3D globe scene -->
    <div class="x-scene" aria-hidden="true">
      <div class="x-stage" id="stage">
        <div class="globe-glow"></div>
        <div class="globe">
          <?php for ($i = 0; $i < 9; $i++): ?><span class="meridian" style="--r:<?= $i * 20 ?>deg"></span><?php endfor; ?>
          <?php foreach ([-60, -30, 0, 30, 60] as $lat): ?><span class="parallel" style="--s:<?= round(cos(deg2rad($lat)), 3) ?>;--y:<?= round(sin(deg2rad($lat)) * 160) ?>px"></span><?php endforeach; ?>
        </div>
        <div class="orbit o1"><span class="sat"></span></div>
        <div class="orbit o2"><span class="sat"></span></div>

        <div class="glass gc-1">
          <div class="gc-row"><span class="gc-ico">💼</span><div><b>UI/UX Designer</b><small>Remote · $1.2k – $2k</small></div></div>
          <div class="gc-tags"><i>Figma</i><i>Prototyping</i></div>
          <div class="gc-foot"><span class="dot-live"></span> Approved &amp; live</div>
        </div>
        <div class="glass gc-2">
          <div class="gc-row"><span class="gc-av">PS</span><div><b>Priya got hired! 🎉</b><small>Junior Accountant · Pune</small></div></div>
        </div>
        <div class="glass gc-3"><span class="gc-check">✔</span><div><b>Company approved</b><small>Sweet Bakes Pvt Ltd</small></div></div>
        <div class="glass gc-4"><span class="gc-big">0%</span><small>platform fee</small></div>
        <div class="glass gc-5"><div class="gc-bars"><i style="--v:40%"></i><i style="--v:65%"></i><i style="--v:50%"></i><i style="--v:85%"></i><i style="--v:70%"></i><i style="--v:95%"></i></div><small>Applications this week</small></div>
      </div>
    </div>
  </div>

  <div class="container x-stats">
    <div><strong data-count="<?= (int)$stats['seekers'] ?>">0</strong><span><?= e(t('Job seekers')) ?></span></div>
    <div><strong data-count="<?= (int)$stats['companies'] ?>">0</strong><span><?= e(t('Approved companies')) ?></span></div>
    <div><strong data-count="<?= (int)$stats['jobs'] ?>">0</strong><span><?= e(t('Jobs posted')) ?></span></div>
    <div><strong>₹0 / $0</strong><span><?= e(t('Fees. Forever.')) ?></span></div>
  </div>

  <div class="marquee" aria-hidden="true">
    <div class="marquee-track">
      <?php for ($k = 0; $k < 2; $k++) foreach ($skillsMarquee as $s): ?><span><?= e($s) ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= CATEGORIES ================= -->
<section class="x-section m-categories" id="categories">
  <div class="container">
    <div class="x-head reveal">
      <span class="x-eyebrow"><?= e(t('Explore')) ?></span>
      <h2><?= e(t('Browse jobs by category')) ?></h2>
      <p><?= e(t('From first internships to senior roles and freelance projects.')) ?></p>
    </div>
    <div class="x-cats">
      <?php foreach (categories() as $i => $c): ?>
        <a class="x-cat tilt reveal" href="jobs.php?category=<?= (int)$c['id'] ?>" style="--h:<?= ($i * 29 + 190) % 360 ?>">
          <span class="x-cat-ico"><?= e($c['icon']) ?></span>
          <span class="x-cat-name"><?= e($c['name']) ?></span>
          <span class="x-cat-count"><?= (int)($catCounts[$c['id']] ?? 0) ?> <?= e(t('open jobs')) ?> <b>→</b></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= BENTO ================= -->
<section class="x-section x-dark">
  <div class="x-dark-bg" aria-hidden="true"><div class="aurora a2"></div><div class="noise"></div></div>
  <div class="container">
    <div class="x-head reveal">
      <span class="x-eyebrow"><?= e(t('Why Talent Freelancer')) ?></span>
      <h2><?= e(t('Everything you need.')) ?> <span class="grad"><?= e(t('Nothing you pay.')) ?></span></h2>
      <p><?= e(t('Other platforms take 10–20% of your income. We take nothing – and every listing is checked by a real person.')) ?></p>
    </div>
    <div class="bento">
      <div class="b-card b-wide spot reveal">
        <div class="b-zero"><span>0</span>%</div>
        <h3><?= e(t('Zero commission. Zero packages.')) ?></h3>
        <p>Unlimited job posts, unlimited applications, free profile views. Keep 100% of what you earn.</p>
        <div class="b-compare">
          <div><small>Typical platforms</small><div class="bar bar-them"><i style="width:80%"></i></div><b>10–20% fee</b></div>
          <div><small>Talent Freelancer</small><div class="bar bar-us"><i style="width:3%"></i></div><b>0% fee</b></div>
        </div>
      </div>
      <div class="b-card spot reveal">
        <div class="b-ico">🛡️</div>
        <h3><?= e(t('Every listing reviewed')) ?></h3>
        <p>Companies, jobs and profiles are approved by our team before going live. This basic check helps keep out spam and “pay to apply” scams – always do your own checks too.</p>
        <div class="b-flow"><span>Submitted</span><i>→</i><span>Reviewed</span><i>→</i><span class="ok">Live ✔</span></div>
      </div>
      <div class="b-card spot reveal">
        <div class="b-ico">🔒</div>
        <h3><?= e(t('Privacy by default')) ?></h3>
        <p>Employer phone &amp; email stay hidden unless they switch them on. Candidate contact details go only to employers you apply to.</p>
        <div class="b-toggles"><span class="tg on"><?= e(t('Email')) ?></span><span class="tg">Phone</span></div>
      </div>
      <div class="b-card spot reveal">
        <div class="b-ico">📞</div>
        <h3><?= e(t('Direct contact, no middleman')) ?></h3>
        <p><?= e(t('Employers reach applicants directly by email, WhatsApp or phone. Interviews and agreements happen between you – we only list.')) ?></p>
        <div class="b-flow"><span>✉ Email</span><span>💬 WhatsApp</span><span>📞 Call</span></div>
      </div>
      <div class="b-card spot reveal">
        <div class="b-ico">🎓</div>
        <h3><?= e(t('Built for students, freshers & pros')) ?></h3>
        <p>A guided profile builder helps you show skills, education, experience and your resume – so the right employers find you.</p>
        <div class="b-meter"><div class="b-meter-bar"><i></i></div><span>Profile strength <b>92%</b></span></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= LATEST JOBS ================= -->
<section class="x-section m-latest">
  <div class="container">
    <div class="x-head x-head-row reveal">
      <div><span class="x-eyebrow"><?= e(t('Fresh today')) ?></span><h2><?= e(t('Latest opportunities')) ?></h2></div>
      <a href="jobs.php" class="x-btn x-btn-ghost"><?= e(t('View all jobs →')) ?></a>
    </div>
    <div class="m-only m-heading"><h2><?= e(t('Latest jobs')) ?></h2><a href="jobs.php"><?= e(t('View all')) ?> &rarr;</a></div>
    <?php if (!$latest): ?>
      <div class="x-empty reveal"><span>🚀</span><h3>New jobs are on the way</h3><p>Companies are being reviewed right now. <a href="register.php?type=employer"><?= e(t('Register your company')) ?></a> to post the first job – it's free.</p></div>
    <?php else: ?>
      <div class="job-grid"><?php foreach ($latest as $job) include __DIR__ . '/includes/job-card.php'; ?></div>
    <?php endif; ?>
  </div>
</section>

<!-- ================= FEATURED TALENT ================= -->
<section class="x-section x-soft">
  <div class="container">
    <div class="x-head x-head-row reveal">
      <div><span class="x-eyebrow"><?= e(t('Approved talent')) ?></span><h2><?= e(t('Meet our candidates')) ?></h2></div>
      <a href="freelancers.php" class="x-btn x-btn-ghost"><?= e(t('Browse all talent →')) ?></a>
    </div>
    <?php if (!$talent): ?>
      <div class="x-empty reveal"><span>🎓</span><h3>Approved profiles coming soon</h3><p><a href="register.php?type=seeker">Create your free profile</a> and be among the first candidates employers see.</p></div>
    <?php else: ?>
      <div class="talent-grid">
        <?php foreach ($talent as $t): ?>
          <a class="talent-card tilt reveal" href="<?= e(url_profile($t['id'], $t['name'])) ?>">
            <div class="talent-top"><?= avatar_html($t, 64) ?><span class="verified small">✔ Approved</span></div>
            <h3><?= e($t['name']) ?></h3>
            <p class="talent-head"><?= e($t['headline'] ?: 'Job seeker') ?></p>
            <div class="chips"><?php foreach (array_slice(skills_list($t['skills']), 0, 3) as $s): ?><span class="chip"><?= e($s) ?></span><?php endforeach; ?></div>
            <div class="talent-foot"><span>📍 <?= e($t['location'] ?: '—') ?></span><?php if ($t['avg_rating']): ?><span class="stars">★ <?= e($t['avg_rating']) ?></span><?php endif; ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ================= HOW IT WORKS ================= -->
<section class="x-section x-soft">
  <div class="container">
    <div class="x-head reveal">
      <span class="x-eyebrow"><?= e(t('How it works')) ?></span>
      <h2><?= e(t('Simple for everyone')) ?></h2>
    </div>
    <div class="x-tabs reveal" data-tabs>
      <button class="on" data-tab="seek">🎓 For job seekers</button>
      <button data-tab="emp">🏢 For employers</button>
    </div>
    <div class="x-steps" data-pane="seek">
      <div class="x-step reveal"><span>01</span><h3><?= e(t('Create your profile')) ?></h3><p>Add skills, education, experience and your resume with our guided builder.</p></div>
      <div class="x-step reveal"><span>02</span><h3><?= e(t('Get approved')) ?></h3><p>Our team reviews your profile before it appears in Talent.</p></div>
      <div class="x-step reveal"><span>03</span><h3><?= e(t('Apply for free')) ?></h3><p>Apply to unlimited jobs and projects – no credits, no connects.</p></div>
      <div class="x-step reveal"><span>04</span><h3><?= e(t('Get hired')) ?></h3><p><?= e(t('Employers contact you directly by email, phone or WhatsApp. Track every application here.')) ?></p></div>
    </div>
    <div class="x-steps" data-pane="emp" hidden>
      <div class="x-step"><span>01</span><h3><?= e(t('Register your company')) ?></h3><p>Add your logo, details and choose what contact info to show.</p></div>
      <div class="x-step"><span>02</span><h3><?= e(t('Get approved')) ?></h3><p>We review your company – usually within a day.</p></div>
      <div class="x-step"><span>03</span><h3><?= e(t('Post unlimited jobs')) ?></h3><p>Every job is reviewed, then goes live to candidates across the platform.</p></div>
      <div class="x-step"><span>04</span><h3><?= e(t('Hire the best')) ?></h3><p><?= e(t('Shortlist, view resumes and contact candidates directly – completely free.')) ?></p></div>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="x-cta-wrap">
  <div class="container">
    <div class="x-cta reveal">
      <div class="x-cta-glow" aria-hidden="true"></div>
      <h2><?= e(t('Your next opportunity is one click away.')) ?></h2>
      <p><?= e(t('Join free in under a minute. No credit card. No hidden fees. Ever.')) ?></p>
      <div class="x-cta-btns">
        <a href="register.php?type=seeker" class="x-btn x-btn-white">🎓 I'm looking for work</a>
        <a href="register.php?type=employer" class="x-btn x-btn-glass">🏢 I'm hiring</a>
      </div>
    </div>
  </div>
</section>
<?php job_topic_links(); include __DIR__ . '/includes/footer.php'; ?>
