<?php
require_once __DIR__ . '/includes/functions.php';
$errors = [];
$sent = false;
$me = current_user();
$name = input('name', $me['name'] ?? '');
$email = input('email', $me['email'] ?? '');
$subject = input('subject');
$message = input('message');

if (is_post()) {
    verify_csrf();
    if (input('website_url') !== '') $errors[] = 'Spam detected.';
    if (mb_strlen($name) < 2) $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (mb_strlen($subject) < 3) $errors[] = 'Please add a subject.';
    if (mb_strlen($message) < 10) $errors[] = 'Please write a longer message.';
    if (!$errors && !captcha_ok()) $errors[] = 'Please complete the security check.';
    if (rate_limited('contact', 5, 3600)) $errors[] = 'Too many messages. Please try again later.';
    if (!$errors) {
        q('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)',
          [mb_substr($name, 0, 100), $email, mb_substr($subject, 0, 200), mb_substr($message, 0, 5000)]);
        $headers = 'From: ' . SITE_NAME . ' <' . SITE_EMAIL . ">\r\nReply-To: " . str_replace(["\r", "\n"], '', $email) . "\r\nContent-Type: text/plain; charset=UTF-8";
        send_email(SITE_EMAIL, '[Contact] ' . str_replace(["\r", "\n"], ' ', $subject), email_layout('New contact message',
            '<p><strong>From:</strong> ' . e($name) . ' &lt;' . e($email) . '&gt;</p><p>' . nl2br(e($message)) . '</p>'));
        log_activity('contact_form', 'Contact form: ' . $subject, 'admin.php?tab=contacts', null, ['Name' => $name, 'Email' => $email, 'Subject' => $subject, 'Message' => $message]);
        $sent = true;
    }
}

$pageTitle = 'Contact us';
include __DIR__ . '/includes/header.php';
?>
<?php $hero = ['eyebrow' => 'Contact', 'title' => 'We’d love to hear from you', 'sub' => 'Questions, feedback or need help? We usually reply within a day.']; include __DIR__ . '/includes/page-hero.php'; ?>
<section class="section">
  <div class="container narrow">
    <p class="muted">Email us at <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a> or use the form below.</p>
    <?php if ($sent): ?>
      <div class="alert alert-success">Thanks! We received your message and will reply soon.</div>
    <?php else: ?>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="card form">
        <?= csrf_field() ?>
        <div class="grid-2">
          <label>Name<input type="text" name="name" value="<?= e($name) ?>" required maxlength="100"></label>
          <label>Email<input type="email" name="email" value="<?= e($email) ?>" required></label>
        </div>
        <label>Subject<input type="text" name="subject" value="<?= e($subject) ?>" required maxlength="200"></label>
        <label>Message<textarea name="message" rows="6" required maxlength="5000"><?= e($message) ?></textarea></label>
        <input type="text" name="website_url" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <?= captcha_widget() ?>
        <button class="btn" type="submit">Send message</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
