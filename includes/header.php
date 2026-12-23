<?php
// Expects optional $pageTitle and $pageDesc before include.
$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' – Free Jobs & Freelance Marketplace, Zero Fees';
$pageDesc  = $pageDesc ?? 'Talent Freelancer is a 100% free marketplace for jobs and freelance projects. Post jobs, hire talent and get hired with zero fees and zero commission.';
$navUser = current_user();
$notifs = $navUser ? notif_count() : 0;
$pendingTotal = is_admin() ? (int)q("SELECT (SELECT COUNT(*) FROM companies WHERE status='pending') + (SELECT COUNT(*) FROM jobs WHERE status='pending') + (SELECT COUNT(*) FROM users WHERE profile_status='pending')")->fetchColumn() : 0;
$current = basename($_SERVER['PHP_SELF']);
if (in_array($current, ['login.php','register.php','forgot-password.php','reset-password.php','verify-email.php','admin.php','dashboard.php','saved.php','alerts.php','notifications.php'], true)) $noIndex = true;
function nav_active($file, $current) { return $file === $current ? ' class="active"' : ''; }
?><!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($noIndex)): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<?php if (preg_match('#^/(job|talent|company)/#', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))): ?><base href="<?= e(rtrim(parse_url(SITE_URL, PHP_URL_PATH) ?? '', '/')) ?>/"><?php endif; ?>
<link rel="canonical" href="<?= e(isset($canonical) ? SITE_URL . '/' . ltrim($canonical, '/') : SITE_URL . strtok($_SERVER['REQUEST_URI'], '#')) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:image" content="<?= e(SITE_URL) ?>/assets/img/logo.png">
<meta property="og:type" content="<?= $current === 'guides.php' && !empty($guide) ? 'article' : 'website' ?>">
<meta property="og:url" content="<?= e(isset($canonical) ? SITE_URL . '/' . ltrim($canonical, '/') : SITE_URL . strtok($_SERVER['REQUEST_URI'], '#')) ?>">
<meta name="twitter:card" content="summary">
<link rel="manifest" href="manifest.json">
<link rel="apple-touch-icon" href="assets/img/icon-192.png">
<?= $headExtra ?? '' ?>
<meta name="theme-color" content="#1677b8">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="assets/img/favicon-32.png" sizes="32x32">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Talent Freelancer">
<script>document.documentElement.className += " js";</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300..900&display=swap">
<link rel="stylesheet" href="assets/css/style.css?v=15">
<link rel="stylesheet" href="assets/css/mobile.css">
<?php require_once __DIR__.'/mobile-ui.php'; ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<header class="site-header" id="site-header">
  <div class="container nav-wrap">
    <a href="index.php" class="brand"><img src="assets/img/logo.png" alt="<?= e(SITE_NAME) ?>" height="44" width="106" class="logo-color"><img src="assets/img/logo.png" alt="" height="44" width="106" class="logo-white" aria-hidden="true"></a>
    <div class="m-only m-account">
      <?php if ($navUser): ?>
        <a href="notifications.php" aria-label="Notifications"><?= mobile_icon('bell') ?><?php if ($notifs): ?><b><?= (int)$notifs ?></b><?php endif; ?></a>
      <?php else: ?><a class="m-login" href="login.php"><?= e(t('Log in')) ?></a><?php endif; ?>
    </div>
    <a class="lang-switch" href="<?= e(lang_switch_url(current_lang() === 'hi' ? 'en' : 'hi')) ?>" title="Language"><?= current_lang() === 'hi' ? 'EN' : 'हिं' ?></a>
    <button class="nav-toggle" aria-label="Menu" aria-expanded="false">☰</button>
    <nav class="main-nav">
      <?php if (is_admin()): ?>
        <a href="banners.php"<?= nav_active('banners.php', $current) ?>>Social</a>
        <a href="seo-admin.php"<?= nav_active('seo-admin.php', $current) ?>>SEO</a>
        <a href="admin.php"<?= nav_active('admin.php', $current) ?>><?= e(t('Admin Dashboard')) ?><?php if ($pendingTotal): ?> <span class="badge"><?= $pendingTotal ?></span><?php endif; ?></a>
        <a href="jobs.php"<?= nav_active('jobs.php', $current) ?>><?= e(t('Jobs')) ?></a>
        <a href="freelancers.php"<?= nav_active('freelancers.php', $current) ?>><?= e(t('Talent')) ?></a>
      <?php elseif (is_employer()): ?>
        <a href="dashboard.php"<?= nav_active('dashboard.php', $current) ?>><?= e(t('Dashboard')) ?></a>
        <a href="post-job.php"<?= nav_active('post-job.php', $current) ?>><?= e(t('Post a Job')) ?></a>
        <a href="freelancers.php"<?= nav_active('freelancers.php', $current) ?>><?= e(t('Find Talent')) ?></a>
      <?php else: ?>
        <a href="jobs.php"<?= nav_active('jobs.php', $current) ?>><?= e(t('Find Jobs')) ?></a>
        <a href="freelancers.php"<?= nav_active('freelancers.php', $current) ?>><?= e(t('Talent')) ?></a>
        <a href="cv-templates.php"<?= nav_active('cv-templates.php', $current) ?>><?= e(t('Resume Builder')) ?> <span class="nav-new"><?= e(t('Free')) ?></span></a>
        <?php if (!$navUser): ?><a href="register.php?type=employer"<?= nav_active('register.php', $current) ?>><?= e(t('For Employers')) ?></a><?php endif; ?>
        <?php if ($navUser): ?><a href="dashboard.php"<?= nav_active('dashboard.php', $current) ?>><?= e(t('Dashboard')) ?></a><?php endif; ?>
      <?php endif; ?>
      <?php if ($navUser): ?>
        <a href="notifications.php" class="nav-bell<?= $current === 'notifications.php' ? ' active' : '' ?>" aria-label="Notifications">🔔<?php if ($notifs): ?><span class="badge"><?= $notifs ?></span><?php endif; ?></a>
        <div class="nav-user">
          <a href="<?= is_employer() && my_company() ? 'company.php?id=' . (int)my_company()['id'] : 'profile.php?id=' . (int)$navUser['id'] ?>" class="nav-avatar"><?= avatar_html($navUser, 34) ?></a>
          <div class="nav-dropdown">
            <div class="nav-dropdown-head"><strong><?= e($navUser['name']) ?></strong><span class="muted small"><?= is_admin() ? 'Administrator' : e(label('account_type', $navUser['account_type'])) ?></span></div>
            <a href="<?= e(dashboard_url()) ?>"><?= e(t('Dashboard')) ?></a>
            <?php if (is_employer()): ?>
              <a href="company-edit.php"><?= e(t('Company profile')) ?></a>
              <a href="post-job.php"><?= e(t('Post a job')) ?></a>
            <?php elseif (is_seeker()): ?>
              <a href="profile.php?id=<?= (int)$navUser['id'] ?>"><?= e(t('My profile')) ?></a>
              <a href="saved.php"><?= e(t('Saved jobs')) ?></a>
              <a href="alerts.php">🔔 Job alerts</a>
              <a href="portfolio.php">🖼 Portfolio</a>
              <a href="cv-templates.php">📄 Resume builder</a>
              <a href="resume-import.php">✨ Import from resume / LinkedIn</a>
            <?php endif; ?>
            <a href="profile-edit.php"><?= e(t('Account settings')) ?></a>
            <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit" class="link-btn"><?= e(t('Log out')) ?></button></form>
          </div>
        </div>
      <?php else: ?>
        <a href="login.php"<?= nav_active('login.php', $current) ?>><?= e(t('Log in')) ?></a>
        <a href="register.php" class="btn btn-sm"><?= e(t('Join free')) ?></a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<?php if (needs_verification() && basename($_SERVER['PHP_SELF']) !== 'verify-email.php'): ?>
  <div class="verify-bar"><div class="container">
    <span>📧 Please verify your email <strong><?= e($navUser['email']) ?></strong> to apply and post jobs.</span>
    <form method="post" action="verify-email.php"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><button class="btn btn-sm btn-light">Resend email</button></form>
  </div></div>
<?php endif; ?>
<?php foreach (get_flashes() as $f): ?>
  <div class="container"><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div></div>
<?php endforeach; ?>
