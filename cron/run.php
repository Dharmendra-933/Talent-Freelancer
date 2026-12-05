<?php
// Scheduled tasks. Run once a day from cron:
//   php /home/USER/public_html/cron/run.php
// or call over the web: https://talentfreelancer.com/cron/run.php?key=YOUR_APP_SECRET_HASH (see DEPLOY.md)
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/alerts.php';
if (PHP_SAPI !== 'cli') {
    if (!hash_equals(substr(hash('sha256', 'cron' . cfg('APP_SECRET', 'x')), 0, 32), (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('Forbidden'); }
    header('Content-Type: text/plain');
}
$sent = run_job_alerts();
// housekeeping
q('DELETE FROM user_tokens WHERE expires_at < NOW() - INTERVAL 7 DAY');
q('DELETE FROM email_log WHERE created_at < NOW() - INTERVAL 90 DAY');
log_activity('cron', "Daily tasks ran: $sent job alert emails sent", null, null);
echo "Job alert emails sent: $sent\n";
