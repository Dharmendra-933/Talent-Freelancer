<?php
require_once __DIR__ . '/includes/functions.php';
$rawNext = $_GET['next'] ?? $_POST['next'] ?? '';
$next = safe_next($rawNext);
if (current_user()) redirect($rawNext ? $next : dashboard_url());

$error = '';
$email = input('email');
if (is_post()) {
    verify_csrf();
    if (rate_limited('login', 8, 900)) {
        $error = 'Too many login attempts. Please wait 15 minutes and try again.';
    } else {
        $u = q('SELECT * FROM users WHERE email = ?', [strtolower($email)])->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            if ($u['is_banned']) {
                $error = 'This account has been suspended. Contact ' . SITE_EMAIL . ' for help.';
            } else {
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
                }
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];
                if (!empty($_POST['remember'])) {
                    ini_set('session.gc_maxlifetime', (string)(30 * 86400));
                    $p = session_get_cookie_params();
                    setcookie(session_name(), session_id(), ['expires' => time() + 30 * 86400, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
                }
                flash('success', 'Welcome back, ' . $u['name'] . '!');
                log_activity('login', $u['name'] . ' logged in', null, (int)$u['id']);
                redirect($rawNext ? $next : ($u['role'] === 'admin' ? 'admin.php' : 'dashboard.php'));
            }
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Log in';
include __DIR__ . '/includes/header.php';
?>
<section class="auth auth-login">
  <div class="auth-visual login-visual">
    <div class="aurora a1" aria-hidden="true"></div><div class="aurora a2" aria-hidden="true"></div><div class="aurora a3" aria-hidden="true"></div>
    <div class="x-grid" aria-hidden="true"></div><div class="noise" aria-hidden="true"></div>
    <div class="lv-inner">
      <span class="x-badge"><span class="x-badge-new">FREE</span> <?= e(t('100% free for everyone · No fees, ever')) ?></span>
      <h2><?= e(t('Welcome back')) ?> <span class="wave">👋</span></h2>
      <p class="lv-lead"><?= e(t('Log in to track applications, manage your profile and jobs – all in one place.')) ?></p>

      <div class="lv-stack" aria-hidden="true">
        <div class="glass lv-c1">
          <div class="gc-row"><span class="gc-check">✔</span><div><b><?= e(t("You've been shortlisted!")) ?></b><small>Junior Accountant · Sweet Bakes</small></div></div>
        </div>
        <div class="glass lv-c2">
          <div class="gc-row"><span class="gc-ico">👀</span><div><b><?= e(t('Your profile was viewed')) ?></b><small>Sweet Bakes Pvt Ltd · 2 min ago</small></div></div>
        </div>
        <div class="glass lv-c3">
          <div class="gc-row"><span class="gc-av">RM</span><div><b><?= e(t('New job matches your skills')) ?></b><small>Accounts Assistant · Pune</small></div></div>
        </div>
      </div>

      <div class="lv-stats">
        <div><b>0%</b><span><?= e(t('Platform fee')) ?></span></div>
        <div><b>✔</b><span><?= e(t('Approved companies')) ?></span></div>
        <div><b>∞</b><span><?= e(t('Free applications')) ?></span></div>
      </div>
    </div>
  </div>

  <div class="auth-form login-form">
    <div class="login-card">
      <img src="assets/img/logo.png" alt="<?= e(SITE_NAME) ?>" class="login-logo">
      <h1><?= e(t('Log in to your account')) ?></h1>
      <p class="muted"><?= e(t('Good to see you again! Enter your details below.')) ?></p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <?php include __DIR__ . '/includes/social-login.php'; ?>
      <form method="post" class="login-fields" id="login-form">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="lf-label" for="lf-email"><?= e(t('Email')) ?></label>
        <div class="lf-input">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v12H4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
          <input id="lf-email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" placeholder="you@example.com" <?= $email ? '' : 'autofocus' ?>>
        </div>
        <div class="lf-row"><label class="lf-label" for="lf-pass"><?= e(t('Password')) ?></label><a href="forgot-password.php" class="small"><?= e(t('Forgot your password?')) ?></a></div>
        <div class="lf-input">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V7a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
          <input id="lf-pass" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" <?= $email ? 'autofocus' : '' ?>>
          <button type="button" class="lf-eye" aria-label="<?= e(t('Show password')) ?>" data-toggle-pass="lf-pass">👁</button>
        </div>
        <label class="lf-remember"><input type="checkbox" name="remember" value="1" checked> <?= e(t('Keep me logged in for 30 days')) ?></label>
        <button class="btn btn-block btn-lg lf-submit" type="submit"><span><?= e(t('Log in')) ?></span> <b aria-hidden="true">→</b></button>
      </form>
      <div class="lf-new">
        <span><?= e(t('New to Talent Freelancer?')) ?></span>
        <div class="lf-new-btns">
          <a href="register.php?type=seeker">🎓 <?= e(t("I'm looking for work")) ?></a>
          <a href="register.php?type=employer">🏢 <?= e(t("I'm hiring")) ?></a>
        </div>
      </div>
      <p class="lf-secure">🔒 <?= e(t('Secure login · Your data is never sold')) ?></p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
