<?php
require_once __DIR__ . '/includes/functions.php';
// Resend
if (is_post() && input('action') === 'resend') {
    verify_csrf();
    $u = require_login();
    if (empty($u['email_verified_at'])) {
        if (rate_limited('verify_resend', 3, 3600)) flash('error', 'Please wait a while before requesting another email.');
        elseif (send_verification_email($u)) flash('success', 'Verification email sent to ' . $u['email'] . '. Check your inbox and spam folder.');
        else flash('error', 'We could not send the email right now. Please try again later or contact us.');
    }
    redirect(dashboard_url());
}
$tok = find_user_token($_GET['token'] ?? '', 'verify');
if ($tok) {
    q('UPDATE users SET email_verified_at = NOW() WHERE id = ? AND email_verified_at IS NULL', [$tok['user_id']]);
    q('UPDATE user_tokens SET used_at = NOW() WHERE id = ?', [$tok['id']]);
    log_activity('email_verified', 'Email address verified', null, (int)$tok['user_id']);
    flash('success', '✅ Your email is verified. Welcome to ' . SITE_NAME . '!');
    redirect(current_user() ? dashboard_url() : 'login.php');
}
flash('error', 'This verification link is invalid or has expired. Log in to request a new one.');
redirect(current_user() ? dashboard_url() : 'login.php');
