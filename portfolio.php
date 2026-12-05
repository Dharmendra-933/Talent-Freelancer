<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
if (!is_seeker()) redirect('dashboard.php');
$errors = [];
if (is_post()) {
    verify_csrf();
    if (input('action') === 'delete') {
        $it = q('SELECT * FROM portfolio_items WHERE id = ? AND user_id = ?', [(int)input('id'), uid()])->fetch();
        if ($it) {
            if ($it['image']) @unlink(__DIR__ . '/uploads/portfolio/' . basename($it['image']));
            q('DELETE FROM portfolio_items WHERE id = ?', [$it['id']]);
            log_activity('portfolio_deleted', $me['name'] . ' removed a portfolio item: ' . $it['title']);
            flash('info', 'Portfolio item removed.');
        }
        redirect('portfolio.php');
    }
    $title = mb_substr(input('title'), 0, 150);
    $url = input('url');
    $desc = mb_substr(input('description'), 0, 1000);
    if (mb_strlen($title) < 3) $errors[] = 'Please give your project a title.';
    if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
    if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'The link is not a valid URL.';
    if ((int)q('SELECT COUNT(*) FROM portfolio_items WHERE user_id = ?', [uid()])->fetchColumn() >= 24) $errors[] = 'You can add up to 24 portfolio items.';
    $img = $errors ? null : save_image_upload('image', 'portfolio', 'p' . uid(), $errors);
    if (!$errors && !$img && $url === '') $errors[] = 'Add an image or a link (or both).';
    if (!$errors) {
        q('INSERT INTO portfolio_items (user_id, title, url, image, description) VALUES (?,?,?,?,?)', [uid(), $title, $url ?: null, $img, $desc]);
        log_activity('portfolio_added', $me['name'] . ' added a portfolio item: ' . $title, url_profile(uid(), $me['name']), null, ['Title' => $title, 'Link' => $url, 'Description' => $desc]);
        flash('success', 'Added to your portfolio.');
        redirect('portfolio.php');
    }
}
$items = q('SELECT * FROM portfolio_items WHERE user_id = ? ORDER BY created_at DESC', [uid()])->fetchAll();
$pageTitle = 'My portfolio';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="section-head"><h1>🖼 My portfolio</h1><a class="btn btn-sm btn-outline" href="<?= e(url_profile(uid(), $me['name'])) ?>">View my profile</a></div>
    <p class="muted">Show your best work – designs, projects, certificates, GitHub repos, articles. Shown on your public profile.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <div class="builder-layout">
      <div>
        <?php if (!$items): ?><div class="empty">Nothing here yet – add your first project →</div><?php endif; ?>
        <div class="pf-grid">
          <?php foreach ($items as $it): ?>
            <div class="pf-item">
              <?= portfolio_media($it) ?>
              <div class="pf-body"><strong><?= e($it['title']) ?></strong>
                <?php if ($it['description']): ?><p class="small muted"><?= e($it['description']) ?></p><?php endif; ?>
                <div class="actions"><?php if ($it['url']): ?><a class="btn btn-sm btn-ghost" href="<?= e($it['url']) ?>" target="_blank" rel="noopener">Open ↗</a><?php endif; ?>
                  <form method="post" onsubmit="return confirm('Remove this item?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn btn-sm btn-ghost">🗑 Remove</button></form></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <aside>
        <form method="post" enctype="multipart/form-data" class="card form sticky">
          <?= csrf_field() ?><input type="hidden" name="action" value="add">
          <h3>＋ Add project</h3>
          <label>Title *<input type="text" name="title" maxlength="150" required placeholder="e.g. Bakery website redesign"></label>
          <label>Link <small class="muted">(GitHub, Behance, Drive, website…)</small><input type="text" name="url" placeholder="https://"></label>
          <label>Image / certificate <small class="muted">(JPG/PNG, max 2 MB)</small><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
          <label>Short description<textarea name="description" rows="3" maxlength="1000"></textarea></label>
          <button class="btn btn-block" type="submit">Add to portfolio</button>
        </form>
      </aside>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
