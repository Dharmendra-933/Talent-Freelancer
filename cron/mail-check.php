<?php
// Email diagnostic – command line only (cPanel Terminal / SSH):
//   php ~/talentfreelancer.com/cron/mail-check.php          show settings, connection and recent errors
//   php ~/talentfreelancer.com/cron/mail-check.php send     also send a test email to MAIL_FROM
// Never prints the SMTP password.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/functions.php';

echo "MAIL_MODE   = " . cfg('MAIL_MODE') . (cfg('MAIL_MODE') === 'log' ? "   <-- 'log' never sends; set it to 'smtp'" : '') . "\n";
echo "SMTP_HOST   = " . cfg('SMTP_HOST') . "\n";
echo "SMTP_PORT   = " . cfg('SMTP_PORT') . "\n";
echo "SMTP_SECURE = " . cfg('SMTP_SECURE') . "\n";
echo "SMTP_USER   = " . cfg('SMTP_USER') . "\n";
echo "SMTP_PASS   = " . (cfg('SMTP_PASS') === '' ? '(empty)' : '(set, ' . strlen(cfg('SMTP_PASS')) . ' chars)') . "\n";
echo "MAIL_FROM   = " . cfg('MAIL_FROM') . "\n";
echo "PHP " . PHP_VERSION . ", openssl " . (extension_loaded('openssl') ? 'yes' : 'NO') . "\n\n";

$host = cfg('SMTP_HOST');
$port = (int)cfg('SMTP_PORT');
$fp = @stream_socket_client((cfg('SMTP_SECURE') === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $no, $str, 10);
echo "Connect $host:$port -> " . ($fp ? 'OK: ' . trim((string)fgets($fp, 515)) : "FAILED ($no) $str") . "\n";
if ($fp) fclose($fp);

echo "\nLast 8 emails:\n";
foreach (q('SELECT created_at, to_email, subject, status, error FROM email_log ORDER BY id DESC LIMIT 8')->fetchAll() as $r) {
    echo "- {$r['created_at']} | {$r['status']} | {$r['to_email']} | " . mb_substr($r['subject'], 0, 40) . "\n";
    if ($r['error']) echo "    ERROR: {$r['error']}\n";
}

if (($argv[1] ?? '') === 'send') {
    $to = cfg('MAIL_FROM');
    $err = smtp_send($to, 'SMTP test – ' . SITE_NAME, '<p>SMTP test</p>', 'SMTP test');
    echo "\nTest send to $to -> " . ($err ?: 'OK, accepted by the mail server') . "\n";
}
