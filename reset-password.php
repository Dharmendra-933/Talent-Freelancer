<?php
require_once __DIR__ . '/includes/functions.php';
$raw = $_GET['token'] ?? $_POST['token'] ?? '';
$tok = find_user_token($raw, 'reset');
$errors = [];
if ($tok && is_post()) {
    verify_csrf();
    $p1 = $_POST['password'] ?? '';
    if (strlen($p1) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($p1 !== ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        q('UPDATE users SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [password_hash($p1, PASSWORD_DEFAULT), $tok['user_id']]);
        q('UPDATE user_tokens SET used_at = NOW() WHERE id = ?', [$tok['id']]);
        log_activity('password_reset', 'Password was reset via email link', null, (int)$tok['user_id']);
        flash('success', 'Your password has been changed. Please log in.');
        redirect('login.php');
    }
}
$pageTitle = 'Choose a new password';
include __DIR__ . '/includes/header.php';
?>
<section class="auth auth-single">
  <div class="auth-form">
    <div class="auth-card">
      <h1>Choose a new password</h1>
      <?php if (!$tok): ?>
        <div class="alert alert-error">This reset link is invalid or has expired.</div>
        <a class="btn btn-block" href="forgot-password.php">Request a new link</a>
      <?php else: ?>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="form">
          <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($raw) ?>">
          <label>New password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
          <label>Confirm new password<input type="password" name="password2" minlength="8" required autocomplete="new-password"></label>
          <button class="btn btn-block" type="submit">Save new password</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
