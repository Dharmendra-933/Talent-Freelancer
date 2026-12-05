<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect(dashboard_url());
$sent = false;
$error = '';
$email = strtolower(input('email'));
if (is_post()) {
    verify_csrf();
    if (!captcha_ok()) {
        $error = 'Please complete the security check.';
    } elseif (rate_limited('forgot', 5, 3600)) {
        $error = 'Too many requests. Please try again in an hour.';
    } else {
        $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? q('SELECT * FROM users WHERE email = ? AND is_banned = 0', [$email])->fetch() : null;
        if ($u) {
            $raw = create_user_token($u['id'], 'reset', 1);
            send_email($u['email'], 'Reset your password – ' . SITE_NAME, email_layout(
                'Reset your password',
                '<p>We received a request to reset the password for your ' . e(SITE_NAME) . ' account.</p><p style="font-size:13px;color:#7184a0">This link is valid for 1 hour. If you didn\'t ask for this, you can ignore this email – your password won\'t change.</p>',
                'Choose a new password', SITE_URL . '/reset-password.php?token=' . $raw));
            log_activity('password_reset_requested', 'Password reset requested for ' . $u['email'], null, (int)$u['id']);
        }
        $sent = true; // same message either way, so emails can't be guessed
    }
}
$pageTitle = 'Forgot password';
include __DIR__ . '/includes/header.php';
?>
<section class="auth auth-single">
  <div class="auth-form">
    <div class="auth-card">
      <h1>Forgot your password?</h1>
      <?php if ($sent): ?>
        <div class="alert alert-success">If an account exists for <strong><?= e($email) ?></strong>, we've emailed a link to reset your password. Check your inbox (and spam folder).</div>
        <p class="center small"><a href="login.php">← Back to log in</a></p>
      <?php else: ?>
        <p class="muted">Enter your account email and we'll send you a reset link.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
          <?= captcha_widget() ?>
          <button class="btn btn-block" type="submit">Send reset link</button>
        </form>
        <p class="center small"><a href="login.php">← Back to log in</a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
