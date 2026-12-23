<?php
/* Minimal email sender – SMTP (STARTTLS/SSL + AUTH LOGIN), PHP mail(), or log-only.
   Every email is recorded in the email_log table so admins can see what was sent. */

function cfg($name, $default = '')
{
    return defined($name) ? constant($name) : $default;
}

function email_layout($title, $bodyHtml, $ctaText = '', $ctaUrl = '')
{
    $btn = $ctaText && $ctaUrl
        ? '<p style="margin:28px 0"><a href="' . e($ctaUrl) . '" style="background:#1a73e8;color:#fff;text-decoration:none;padding:13px 24px;border-radius:10px;font-weight:700;display:inline-block">' . e($ctaText) . '</a></p>'
        : '';
    return '<!DOCTYPE html><html><body style="margin:0;background:#f5f7fb;font-family:Inter,Segoe UI,Arial,sans-serif;color:#3d4f66">'
        . '<div style="max-width:560px;margin:0 auto;padding:28px 16px">'
        . '<div style="text-align:center;margin-bottom:18px"><img src="' . e(SITE_URL) . '/assets/img/logo.png" alt="' . e(SITE_NAME) . '" height="44"></div>'
        . '<div style="background:#fff;border:1px solid #e6ebf3;border-radius:16px;padding:28px">'
        . '<h2 style="color:#0d1b2e;margin:0 0 14px;font-size:20px">' . e($title) . '</h2>'
        . '<div style="font-size:15px;line-height:1.6">' . $bodyHtml . '</div>' . $btn
        . '</div>'
        . '<p style="text-align:center;font-size:12px;color:#7184a0;margin-top:18px">' . e(SITE_NAME) . ' – the free jobs &amp; freelance marketplace.<br>'
        . 'You can turn off email notifications in your <a href="' . e(SITE_URL) . '/profile-edit.php" style="color:#1a73e8">account settings</a>.</p>'
        . '</div></body></html>';
}

function send_email($to, $subject, $html, $logBody = true)
{
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $mode = cfg('MAIL_MODE', 'mail');
    $status = 'sent';
    $error = null;
    $text = trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/h2|/div|/li)[^>]*>#i', "\n", $html)), ENT_QUOTES, 'UTF-8'));

    if ($mode === 'log') {
        $status = 'logged';
    } elseif ($mode === 'smtp' && cfg('SMTP_HOST')) {
        $error = smtp_send($to, $subject, $html, $text);
        if ($error) $status = 'failed';
    } else {
        $boundary = 'b' . bin2hex(random_bytes(8));
        $headers = 'From: ' . mail_encode(cfg('MAIL_FROM_NAME', SITE_NAME)) . ' <' . cfg('MAIL_FROM', SITE_EMAIL) . ">\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $ok = @mail($to, mail_encode($subject), mime_body($boundary, $text, $html), $headers);
        if (!$ok) { $status = 'failed'; $error = 'mail() returned false'; }
    }
    if (!$logBody) return $status === 'sent';
    try {
        q('INSERT INTO email_log (to_email, subject, body, status, error) VALUES (?,?,?,?,?)', [$to, mb_substr($subject, 0, 255), $html, $status, $error]);
    } catch (Exception $ex) { /* logging must never break the page */ }
    return $status !== 'failed';
}

function mail_encode($s)
{
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function mime_body($boundary, $text, $html)
{
    return "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
        . "--$boundary--\r\n";
}

// Returns null on success or an error message
function smtp_send($to, $subject, $html, $text)
{
    $host = cfg('SMTP_HOST');
    $port = (int)cfg('SMTP_PORT', 587);
    $secure = cfg('SMTP_SECURE', 'tls');
    $from = cfg('MAIL_FROM', SITE_EMAIL);
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15);
    if (!$fp) return 'Could not connect to SMTP server: ' . $errstr;
    stream_set_timeout($fp, 20);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function ($c, $expect) use ($fp, $read) {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), (array)$expect, true)) throw new Exception(trim($r) ?: 'No response');
        return $r;
    };
    try {
        $hello = $read();
        if ((int)substr($hello, 0, 3) !== 220) throw new Exception(trim($hello) ?: 'No greeting');
        $ehlo = 'EHLO ' . (parse_url(SITE_URL, PHP_URL_HOST) ?: 'localhost');
        $cmd($ehlo, 250);
        if ($secure === 'tls') {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new Exception('TLS negotiation failed');
            $cmd($ehlo, 250);
        }
        if (cfg('SMTP_USER') !== '') {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode(cfg('SMTP_USER')), 334);
            $cmd(base64_encode(cfg('SMTP_PASS')), 235);
        }
        $cmd('MAIL FROM:<' . $from . '>', 250);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', 354);
        $boundary = 'b' . bin2hex(random_bytes(8));
        $msg = 'From: ' . mail_encode(cfg('MAIL_FROM_NAME', SITE_NAME)) . " <$from>\r\n"
            . "To: <$to>\r\n"
            . 'Subject: ' . mail_encode($subject) . "\r\n"
            . 'Date: ' . date('r') . "\r\n"
            . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (parse_url(SITE_URL, PHP_URL_HOST) ?: 'localhost') . ">\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n"
            . mime_body($boundary, $text, $html);
        $msg = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $msg));
        $cmd($msg . "\r\n.", 250);
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return null;
    } catch (Exception $ex) {
        @fclose($fp);
        return 'SMTP error: ' . mb_substr($ex->getMessage(), 0, 300);
    }
}

// Creates a single-use token (reset / verify) and returns the raw value for the link
function create_user_token($userId, $type, $hours)
{
    $raw = bin2hex(random_bytes(32));
    q('UPDATE user_tokens SET used_at = NOW() WHERE user_id = ? AND type = ? AND used_at IS NULL', [$userId, $type]);
    q('INSERT INTO user_tokens (user_id, type, token_hash, expires_at) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL ? HOUR))', [$userId, $type, hash('sha256', $raw), (int)$hours]);
    return $raw;
}

// Validates a token; returns the token row (with user_id) or null
function find_user_token($raw, $type)
{
    if (!is_string($raw) || !preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
    return q('SELECT * FROM user_tokens WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $raw), $type])->fetch() ?: null;
}

function send_verification_email($user)
{
    $raw = create_user_token($user['id'], 'verify', 72);
    $url = SITE_URL . '/verify-email.php?token=' . $raw;
    return send_email($user['email'], 'Verify your email – ' . SITE_NAME, email_layout(
        'Welcome, ' . explode(' ', $user['name'])[0] . '! 👋',
        '<p>Thanks for joining ' . e(SITE_NAME) . '. Please confirm your email address to start applying and posting jobs.</p><p style="font-size:13px;color:#7184a0">This link is valid for 3 days.</p>',
        'Verify my email', $url));
}

function needs_verification()
{
    $u = current_user();
    return $u && $u['role'] !== 'admin' && empty($u['email_verified_at']) && setting('require_email_verification', '1') === '1';
}

// Stops an action until the user has verified their email
function require_verified($back = 'dashboard.php')
{
    if (needs_verification()) {
        flash('info', 'Please verify your email address first. We sent you a link – or resend it from your dashboard.');
        redirect($back);
    }
}

// Turnstile CAPTCHA
function captcha_enabled() { return cfg('TURNSTILE_SITE_KEY') !== '' && cfg('TURNSTILE_SECRET') !== ''; }

function captcha_widget()
{
    if (!captcha_enabled()) return '';
    return '<div class="cf-turnstile" data-sitekey="' . e(TURNSTILE_SITE_KEY) . '" style="margin:10px 0 16px"></div>'
        . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
}

function captcha_ok()
{
    if (!captcha_enabled()) return true;
    $token = $_POST['cf-turnstile-response'] ?? '';
    if (!$token) return false;
    $res = http_post_json('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'secret' => TURNSTILE_SECRET, 'response' => $token, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ], [], true);
    return !empty($res['success']);
}

// Small HTTP helper (curl if available, otherwise streams). $form=true sends x-www-form-urlencoded.
function http_post_json($url, array $data, array $headers = [], $form = false, $timeout = 30)
{
    $body = $form ? http_build_query($data) : json_encode($data);
    $headers[] = 'Content-Type: ' . ($form ? 'application/x-www-form-urlencoded' : 'application/json');
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
                                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout]);
        $out = curl_exec($ch);
        curl_close($ch);
    } else {
        $out = @file_get_contents($url, false, stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => $timeout, 'ignore_errors' => true]]));
    }
    return $out ? json_decode($out, true) : null;
}

function http_get_json($url, array $headers = [])
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
        $out = curl_exec($ch);
        curl_close($ch);
    } else {
        $out = @file_get_contents($url, false, stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => 20, 'ignore_errors' => true]]));
    }
    return $out ? json_decode($out, true) : null;
}
