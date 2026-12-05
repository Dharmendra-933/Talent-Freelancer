<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$user = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();

// Employer accounts are represented by their company page
if ($user && $user['account_type'] === 'employer' && $user['role'] !== 'admin') {
    $cid = q('SELECT id FROM companies WHERE user_id = ?', [$id])->fetchColumn();
    if ($cid) redirect('company.php?id=' . $cid);
}

$isMe = uid() === $id;
// Has this candidate applied to one of my jobs? (employers can then always see the profile)
$appliedToMe = $user && is_employer() && q('SELECT 1 FROM proposals p JOIN jobs j ON j.id = p.job_id WHERE p.freelancer_id = ? AND j.client_id = ? LIMIT 1', [$id, uid()])->fetch();
$canSee = $user && !$user['is_banned'] && ($user['profile_status'] === 'approved' || $isMe || is_admin() || $appliedToMe);
if ($user && $user['is_banned'] && is_admin()) $canSee = true;

if (!$canSee) {
    http_response_code(404);
    $pageTitle = 'Profile not available';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="empty">This profile is not available.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$privateView = $isMe || is_admin() || $appliedToMe;

$rating = user_rating($id);
$reviews = q('SELECT r.*, u.name reviewer_name, u.avatar, j.title job_title
              FROM reviews r JOIN users u ON u.id = r.reviewer_id JOIN jobs j ON j.id = r.job_id
              WHERE r.reviewee_id = ? ORDER BY r.created_at DESC LIMIT 20', [$id])->fetchAll();
$completed = (int)q("SELECT COUNT(*) FROM proposals p JOIN jobs j ON j.id = p.job_id WHERE p.freelancer_id = ? AND p.status='accepted' AND j.status='completed'", [$id])->fetchColumn();
$portfolio = q('SELECT * FROM portfolio_items WHERE user_id = ? ORDER BY created_at DESC', [$id])->fetchAll();
$exps = get_experiences($id);
$edus = get_educations($id);

$pageTitle = $user['name'] . ($user['headline'] ? ' – ' . $user['headline'] : '');
$canonical = url_profile($id, $user['name']);
// count profile views (not your own)
if (!$isMe && empty($_SESSION['pv'][$id])) { $_SESSION['pv'][$id] = 1; q('UPDATE users SET profile_views = profile_views + 1 WHERE id = ?', [$id]); }
$pageDesc = mb_strimwidth($user['bio'] ?: ($user['name'] . ' on Talent Freelancer'), 0, 155, '…');
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container profile-layout">
    <aside class="card profile-side">
      <div class="center"><?= avatar_html($user, 110) ?></div>
      <h1 class="center"><?= e($user['name']) ?><?php if ($user['profile_status'] === 'approved'): ?> <span class="verified small" title="Approved by our team (basic content check)">✔</span><?php endif; ?></h1>
      <?php if ($user['headline']): ?><p class="center muted"><?= e($user['headline']) ?></p><?php endif; ?>
      <p class="center">
        <?php if ($rating['cnt']): ?><?= stars($rating['avg_rating']) ?> <strong><?= e($rating['avg_rating']) ?></strong> <span class="muted">(<?= (int)$rating['cnt'] ?>)</span>
        <?php else: ?><span class="muted small">No reviews yet</span><?php endif; ?>
      </p>
      <ul class="facts">
        <?php if ($user['location']): ?><li><span>Location</span><strong><?= e($user['location']) ?></strong></li><?php endif; ?>
        <?php if ($user['availability']): ?><li><span>Available</span><strong><?= e(label('availability', $user['availability'])) ?></strong></li><?php endif; ?>
        <?php if ($user['hourly_rate']): ?><li><span>Expected rate</span><strong><?= money($user['hourly_rate']) ?>/hr</strong></li><?php endif; ?>
        <?php if ($user['languages']): ?><li><span>Languages</span><strong><?= e($user['languages']) ?></strong></li><?php endif; ?>
        <li><span>Jobs completed</span><strong><?= $completed ?></strong></li>
        <li><span>Member since</span><strong><?= e(date('M Y', strtotime($user['created_at']))) ?></strong></li>
        <?php if ($privateView && $user['phone']): ?><li><span>Phone</span><strong><?= e($user['phone']) ?></strong></li><?php endif; ?>
        <?php if ($privateView): ?><li><span>Email</span><strong class="small"><?= e($user['email']) ?></strong></li><?php endif; ?>
      </ul>
      <p class="center links-row">
        <?php if ($user['website']): ?><a href="<?= e($user['website']) ?>" target="_blank" rel="nofollow noopener ugc">Portfolio ↗</a><?php endif; ?>
        <?php if ($user['linkedin']): ?><a href="<?= e($user['linkedin']) ?>" target="_blank" rel="nofollow noopener ugc">LinkedIn ↗</a><?php endif; ?>
      </p>
      <?php if ($user['resume'] && ($isMe || is_admin() || is_employer())): ?>
        <a class="btn btn-block btn-outline" href="resume.php?id=<?= $id ?>" target="_blank">📄 View resume</a>
      <?php endif; ?>
      <?php if (can_view_cv($id)): ?>
        <a class="btn btn-block btn-outline" href="<?= $isMe ? 'cv-templates.php' : 'cv.php?id=' . $id ?>" target="<?= $isMe ? '_self' : '_blank' ?>">📄 <?= $isMe ? 'Download resume (PDF)' : 'View generated CV' ?></a>
      <?php endif; ?>
      <?php if ($user['profile_status'] === 'approved'): ?><div style="margin:12px 0"><?= share_buttons(SITE_URL . '/' . url_profile($id, $user['name']), $user['name'] . ' – ' . ($user['headline'] ?: 'profile') . ' on ' . SITE_NAME) ?></div><?php endif; ?>
      <?php if ($isMe): ?>
        <a class="btn btn-block" href="profile-edit.php">Edit profile</a>
      <?php elseif (is_admin()): ?>
        <a class="btn btn-block" href="admin-user.php?id=<?= $id ?>">Review / edit (admin)</a>
      <?php elseif (uid()): ?>
        <?php if ($privateView): ?><?= contact_buttons($user['email'], $user['phone'], 'Regarding your application on ' . SITE_NAME, 'Hi ' . explode(' ', $user['name'])[0] . ', ') ?>
        <?php else: ?><p class="small muted center"><?= e(t('Contact details are shared with employers when the candidate applies to their job.')) ?></p><?php endif; ?>
        <details class="report">
          <summary class="small muted">Report this profile</summary>
          <form method="post" action="report.php"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $id ?>">
            <textarea name="reason" rows="2" required maxlength="500" placeholder="What's wrong?"></textarea>
            <button class="btn btn-sm btn-outline" type="submit">Send report</button></form>
        </details>
      <?php else: ?>
        <a class="btn btn-block" href="login.php?next=<?= urlencode('/profile.php?id=' . $id) ?>">Log in to contact</a>
      <?php endif; ?>
    </aside>

    <div class="profile-main">
      <?php if ($user['profile_status'] !== 'approved'): ?>
        <div class="alert alert-info">This profile is <strong><?= e(strtolower(label('profile', $user['profile_status']))) ?></strong> and is not publicly visible yet.</div>
      <?php endif; ?>
      <div class="card">
        <h2>About</h2>
        <?php if ($user['bio']): ?><div class="prose"><?= nl2br(e($user['bio'])) ?></div>
        <?php else: ?><p class="muted">No summary yet.</p><?php endif; ?>
        <?php if ($skills = skills_list($user['skills'])): ?>
          <h3>Skills</h3>
          <div class="chips"><?php foreach ($skills as $s): ?><a class="chip" href="freelancers.php?q=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
      <?php if ($portfolio || $isMe): ?>
        <div class="card"><div class="card-head"><h2>🖼 Portfolio</h2><?php if ($isMe): ?><a class="btn btn-sm btn-outline" href="portfolio.php">Manage</a><?php endif; ?></div>
          <?php if (!$portfolio): ?><p class="muted small">Show your best work. <a href="portfolio.php">Add projects</a>.</p><?php endif; ?>
          <div class="pf-grid pf-grid-sm"><?php foreach ($portfolio as $it): ?>
            <a class="pf-item" href="<?= e($it['url'] ?: 'uploads/portfolio/' . rawurlencode((string)$it['image'])) ?>" target="_blank" rel="noopener nofollow ugc"><?= portfolio_media($it) ?><div class="pf-body"><strong><?= e($it['title']) ?></strong><?php if ($it['description']): ?><p class="small muted"><?= e(mb_strimwidth($it['description'], 0, 120, '…')) ?></p><?php endif; ?></div></a>
          <?php endforeach; ?></div></div>
      <?php endif; ?>
      <?php if ($exps): ?>
        <div class="card"><h2>💼 Experience</h2>
          <ul class="li-list">
            <?php foreach ($exps as $x): ?>
              <li class="li-item"><span class="entry-logo"><?= e(mb_strtoupper(mb_substr($x['company'], 0, 1))) ?></span>
                <div><b><?= e($x['title']) ?></b>
                  <div class="li-sub"><?= e($x['company']) ?><?= $x['employment_type'] ? ' · ' . e($x['employment_type']) : '' ?></div>
                  <div class="li-meta"><?= e(exp_dates($x)) ?><?= $x['location'] ? ' · ' . e($x['location']) : '' ?></div>
                  <?php if ($x['description']): ?><div class="li-desc"><?= e($x['description']) ?></div><?php endif; ?></div></li>
            <?php endforeach; ?>
          </ul></div>
      <?php endif; ?>
      <?php if ($edus): ?>
        <div class="card"><h2>🎓 Education</h2>
          <ul class="li-list">
            <?php foreach ($edus as $x): ?>
              <li class="li-item"><span class="entry-logo">🎓</span>
                <div><b><?= e($x['institution']) ?></b>
                  <div class="li-sub"><?= e(implode(', ', array_filter([$x['degree'], $x['field']]))) ?></div>
                  <div class="li-meta"><?= e(edu_years($x)) ?><?= $x['grade'] ? ' · Grade: ' . e($x['grade']) : '' ?></div>
                  <?php if ($x['description']): ?><div class="li-desc"><?= e($x['description']) ?></div><?php endif; ?></div></li>
            <?php endforeach; ?>
          </ul></div>
      <?php endif; ?>
      <div class="card">
        <h2>Reviews</h2>
        <?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <div class="review">
            <div class="review-head"><?= avatar_html(['name' => $r['reviewer_name'], 'avatar' => $r['avatar']], 36) ?>
              <div><strong><?= e($r['reviewer_name']) ?></strong> <?= stars($r['rating']) ?><br><span class="muted small"><?= e($r['job_title']) ?> · <?= e(time_ago($r['created_at'])) ?></span></div>
            </div>
            <?php if ($r['comment']): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
