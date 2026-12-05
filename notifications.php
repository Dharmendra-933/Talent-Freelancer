<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

// Open a notification: mark it read, then go to its link
if (!empty($_GET['open'])) {
    $n = q('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int)$_GET['open'], uid()])->fetch();
    if ($n) {
        q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]);
        $link = $n['link'] && preg_match('#^[a-z0-9\-]+\.php(\?[^\s]*)?(\#[\w-]+)?$#i', $n['link']) ? $n['link'] : 'notifications.php';
        redirect($link);
    }
}
if (is_post()) {
    verify_csrf();
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [uid()]);
    redirect('notifications.php');
}
$rows = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [uid()])->fetchAll();

$pageTitle = 'Notifications';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <div class="section-head">
      <h1>Notifications</h1>
      <?php if ($rows): ?><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline">Mark all as read</button></form><?php endif; ?>
    </div>
    <?php if (!$rows): ?><div class="empty">You're all caught up. 🎉</div><?php endif; ?>
    <div class="card notif-list">
      <?php foreach ($rows as $n): ?>
        <a href="notifications.php?open=<?= (int)$n['id'] ?>" class="notif<?= $n['is_read'] ? '' : ' unread' ?>">
          <span><?= e($n['message']) ?></span><small class="muted"><?= e(time_ago($n['created_at'])) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
