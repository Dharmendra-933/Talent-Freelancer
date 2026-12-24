<?php
// Reserve one delivery before sending. Keep the code out of the admin email log.
function signup_send_code($email)
{
    $subject = 'Your Talent Freelancer registration code';
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $limit = 'Too many codes requested. Wait at least a minute. Up to five codes per email per hour.';
    db()->beginTransaction();
    try {
        $hits = q("SELECT to_email, body, created_at > NOW() - INTERVAL 60 SECOND recent
                   FROM email_log WHERE created_at >= NOW() - INTERVAL 1 HOUR AND subject = ?
                   AND (to_email = ? OR body = ?) FOR UPDATE", [$subject, $email, $ip])->fetchAll();
        $addressCount = $ipCount = 0;
        foreach ($hits as $hit) {
            if ($hit['body'] === $ip) ++$ipCount;
            if ($hit['to_email'] === $email) $addressCount += $hit['recent'] ? 5 : 1;
        }
        if ($addressCount >= 5 || $ipCount >= 30) {
            db()->rollBack();
            return $limit;
        }
        q("INSERT INTO email_log (to_email, subject, body, status) VALUES (?,?,?,'sending')", [$email, $subject, $ip]);
        $id = db()->lastInsertId();
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        return 'Verification is temporarily unavailable. Please try again later.';
    }
    $code = (string)random_int(100000, 999999);
    // Registration is transactional. Keep marketing, remote assets and settings links out.
    $html = '<!doctype html><html lang="en"><body style="font:16px/1.5 Arial,sans-serif;color:#172b48">'
        . '<p>Use this code to finish creating your Talent Freelancer account.</p>'
        . '<h2>' . $code . '</h2>'
        . '<p>This code expires in 10 minutes. Do not share it with anyone.</p>'
        . '<p>If you did not request this code, you can ignore this email.</p>'
        . '</body></html>';
    try {
        $sent = send_email($email, $subject, $html, false);
    } catch (Throwable $ex) {
        $sent = false;
    }
    q('UPDATE email_log SET status = ? WHERE id = ?', [$sent ? 'sent' : 'failed', $id]);
    if (!$sent) return 'We could not send the verification email. Please try again later.';
    $_SESSION['signup_code'] = ['hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => time()+600, 'tries' => 5];
    return null;
}

function signup_check_code($code)
{
    $otp = $_SESSION['signup_code'] ?? null;
    if (!$otp || time() >= $otp['expires']) return 'Code expired. Request a new code.';
    if ($otp['tries'] <= 0) return 'Too many attempts. Request a new code.';
    --$_SESSION['signup_code']['tries'];
    if (!preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $otp['hash'])) {
        return $_SESSION['signup_code']['tries'] ? 'Incorrect code. Please try again.' : 'Too many attempts. Request a new code.';
    }
    unset($_SESSION['signup_code']);
    return null;
}
