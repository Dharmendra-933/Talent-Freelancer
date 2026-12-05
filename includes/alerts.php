<?php
// Job alerts: emails each alert owner the new live jobs that match their saved search.
function alert_matches_sql(array $a, array &$params)
{
    $w = ["j.status = 'open'", 'j.created_at > ?'];
    $params[] = $a['last_sent_at'] ?: $a['created_at'];
    if ($a['keywords']) { $w[] = '(j.title LIKE ? OR j.description LIKE ? OR j.skills LIKE ?)'; $l = '%' . $a['keywords'] . '%'; array_push($params, $l, $l, $l); }
    if ($a['category_id']) { $w[] = 'j.category_id = ?'; $params[] = $a['category_id']; }
    if ($a['job_kind']) { $w[] = 'j.job_kind = ?'; $params[] = $a['job_kind']; }
    if ($a['location_type']) { $w[] = 'j.location_type = ?'; $params[] = $a['location_type']; }
    return implode(' AND ', $w);
}

function alert_label(array $a)
{
    $parts = [];
    if ($a['keywords']) $parts[] = '“' . $a['keywords'] . '”';
    if ($a['category_id']) foreach (categories() as $c) if ((int)$c['id'] === (int)$a['category_id']) $parts[] = $c['name'];
    if ($a['job_kind']) $parts[] = label('job_kind', $a['job_kind']);
    if ($a['location_type']) $parts[] = label('location_type', $a['location_type']);
    return $parts ? implode(' · ', $parts) : 'All new jobs';
}

function run_job_alerts()
{
    $sent = 0;
    $alerts = q("SELECT a.*, u.name, u.email FROM job_alerts a JOIN users u ON u.id = a.user_id WHERE u.is_banned = 0 AND u.email_notifications = 1")->fetchAll();
    foreach ($alerts as $a) {
        $params = [];
        $jobs = q('SELECT j.id, j.title, j.budget_type, j.budget_min, j.budget_max, j.location_type, j.location, co.name company_name FROM jobs j
                   LEFT JOIN companies co ON co.id = j.company_id WHERE ' . alert_matches_sql($a, $params) . ' ORDER BY j.created_at DESC LIMIT 15', $params)->fetchAll();
        if (!$jobs) continue;
        $list = '';
        foreach ($jobs as $j) {
            $list .= '<li style="margin-bottom:12px"><a href="' . e(SITE_URL . '/' . url_job($j)) . '" style="color:#1a73e8;font-weight:700;text-decoration:none">' . e($j['title']) . '</a><br>'
                . '<span style="color:#7184a0;font-size:13px">' . e(($j['company_name'] ?: '') . ' · ' . budget_label($j) . ' · ' . label('location_type', $j['location_type'])) . '</span></li>';
        }
        $unsub = SITE_URL . '/alerts.php?unsubscribe=' . $a['id'] . '&sig=' . hash_hmac('sha256', 'alert' . $a['id'], cfg('APP_SECRET', 'x'));
        send_email($a['email'], count($jobs) . ' new job' . (count($jobs) > 1 ? 's' : '') . ' for ' . strip_tags(alert_label($a)), email_layout(
            'New jobs matching your alert',
            '<p>Alert: <strong>' . e(alert_label($a)) . '</strong></p><ul style="padding-left:18px">' . $list . '</ul>'
            . '<p style="font-size:12px;color:#7184a0"><a href="' . e($unsub) . '" style="color:#7184a0">Unsubscribe from this alert</a></p>',
            'See all jobs', SITE_URL . '/jobs.php'));
        q('UPDATE job_alerts SET last_sent_at = NOW() WHERE id = ?', [$a['id']]);
        $sent++;
    }
    return $sent;
}
