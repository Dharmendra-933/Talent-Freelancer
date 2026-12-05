<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/alerts.php';

// One-click unsubscribe from an email (no login needed)
if (isset($_GET['unsubscribe'], $_GET['sig'])) {
    $aid = (int)$_GET['unsubscribe'];
    if (hash_equals(hash_hmac('sha256', 'alert' . $aid, cfg('APP_SECRET', 'x')), (string)$_GET['sig'])) {
        $owner = q('SELECT user_id FROM job_alerts WHERE id = ?', [$aid])->fetchColumn();
        q('DELETE FROM job_alerts WHERE id = ?', [$aid]);
        if ($owner) log_activity('job_alert_unsubscribed', 'Unsubscribed from a job alert by email link', null, (int)$owner);
        flash('success', 'You have been unsubscribed from that job alert.');
    }
    redirect('jobs.php');
}

$me = require_login();
if (is_post()) {
    verify_csrf();
    if (input('action') === 'create') {
        $L = labels();
        $kw = mb_substr(input('q'), 0, 150);
        $cat = (int)input('category') ?: null;
        $kind = isset($L['job_kind'][input('job_kind')]) ? input('job_kind') : null;
        $loc = isset($L['location_type'][input('location_type')]) ? input('location_type') : null;
        if ((int)q('SELECT COUNT(*) FROM job_alerts WHERE user_id = ?', [uid()])->fetchColumn() >= 10) {
            flash('error', 'You can have up to 10 job alerts. Delete one to add another.');
        } else {
            q('INSERT INTO job_alerts (user_id, keywords, category_id, job_kind, location_type) VALUES (?,?,?,?,?)', [uid(), $kw ?: null, $cat, $kind, $loc]);
            log_activity('job_alert_created', $me['name'] . ' created a job alert', null, null, ['Keywords' => $kw, 'Job type' => $kind ? label('job_kind', $kind) : '', 'Location' => $loc ? label('location_type', $loc) : '']);
            flash('success', '🔔 Job alert created! We\'ll email you when new matching jobs are posted.');
        }
        redirect('alerts.php');
    }
    if (input('action') === 'delete') {
        q('DELETE FROM job_alerts WHERE id = ? AND user_id = ?', [(int)input('id'), uid()]);
        log_activity('job_alert_deleted', $me['name'] . ' deleted a job alert');
        flash('info', 'Job alert deleted.');
        redirect('alerts.php');
    }
}
$alerts = q('SELECT * FROM job_alerts WHERE user_id = ? ORDER BY created_at DESC', [uid()])->fetchAll();
$pageTitle = 'Job alerts';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <div class="section-head"><h1>🔔 Job alerts</h1><a href="jobs.php" class="btn btn-sm">Find jobs &amp; create alert</a></div>
    <p class="muted">Search for jobs, then click <strong>“Create job alert”</strong>. We email you new matching jobs once a day.<?= !$me['email_notifications'] ? ' <strong>Note:</strong> your email notifications are switched off in account settings.' : '' ?></p>
    <?php if (!$alerts): ?><div class="empty">No job alerts yet.</div><?php endif; ?>
    <?php foreach ($alerts as $a): ?>
      <div class="card alert-row">
        <div class="grow"><strong><?= e(alert_label($a)) ?></strong><div class="small muted">Created <?= e(time_ago($a['created_at'])) ?><?= $a['last_sent_at'] ? ' · last email ' . e(time_ago($a['last_sent_at'])) : '' ?></div></div>
        <a class="btn btn-sm btn-ghost" href="jobs.php?<?= e(http_build_query(array_filter(['q' => $a['keywords'], 'category' => $a['category_id'], 'job_kind' => $a['job_kind'], 'location_type' => $a['location_type']]))) ?>">View jobs</a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-ghost">Delete</button></form>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
