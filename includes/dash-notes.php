<?php /* Expects $notes (latest notifications) */ ?>
<div class="card">
  <div class="card-head"><h3>🔔 Notifications</h3><a href="notifications.php" class="small">View all</a></div>
  <?php if (!$notes): ?><p class="muted small">No notifications yet.</p><?php endif; ?>
  <?php foreach ($notes as $n): ?>
    <a href="notifications.php?open=<?= (int)$n['id'] ?>" class="notif notif-sm<?= $n['is_read'] ? '' : ' unread' ?>"><span><?= e($n['message']) ?></span><small class="muted"><?= e(time_ago($n['created_at'])) ?></small></a>
  <?php endforeach; ?>
</div>
