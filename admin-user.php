<?php
// Admin: review, edit and approve / reject a candidate profile
require_once __DIR__ . '/includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$u = q("SELECT * FROM users WHERE id = ? AND role = 'member'", [$id])->fetch();
if (!$u) die('User not found.');
$errors = [];

if (is_post()) {
    verify_csrf();
    $d = [
        'name' => input('name'), 'headline' => mb_substr(input('headline'), 0, 150), 'bio' => mb_substr(input('bio'), 0, 5000),
        'skills' => clean_skills(input('skills')), 'languages' => mb_substr(input('languages'), 0, 255),
        'location' => mb_substr(input('location'), 0, 100), 'phone' => mb_substr(input('phone'), 0, 30),
        'website' => input('website'), 'linkedin' => input('linkedin'),
    ];
    if (mb_strlen($d['name']) < 2) $errors[] = 'Name is required.';
    foreach (['website', 'linkedin'] as $k) if ($d[$k] !== '' && !preg_match('#^https?://#i', $d[$k])) $errors[] = ucfirst($k) . ' must start with http(s)://';
    $decision = input('decision');
    $note = mb_substr(input('note'), 0, 500);
    if ($decision === 'reject' && $note === '') $errors[] = 'Please add a reason when rejecting.';

    if (!$errors) $errors = save_entries($id);
    if (!$errors) {
        $status = $u['profile_status'];
        if ($decision === 'approve') $status = 'approved';
        if ($decision === 'reject') $status = 'rejected';
        q('UPDATE users SET name=?, headline=?, bio=?, skills=?, languages=?, location=?, phone=?, website=?, linkedin=?,
             profile_status=?, profile_note=? WHERE id=?', [
            $d['name'], $d['headline'], $d['bio'], $d['skills'], $d['languages'], $d['location'],
            $d['phone'] ?: null, $d['website'] ?: null, $d['linkedin'] ?: null, $status, $decision === 'reject' ? $note : null, $id,
        ]);
        log_activity('admin_edit_profile', 'Admin edited profile: ' . $d['name'] . ($decision ? " ($decision)" : ''), 'profile.php?id=' . $id);
        if ($decision === 'approve') notify($id, '✅ Your profile has been approved and is now visible to employers.', 'profile.php?id=' . $id);
        if ($decision === 'reject') notify($id, '✏️ Your profile needs changes before it can be published. Note: ' . $note, 'profile-edit.php');
        flash('success', 'Profile saved' . ($decision ? ' and ' . $decision . 'd' : '') . '.');
        redirect('admin.php?tab=seekers');
    }
    $u = array_merge($u, $d);
}

$pageTitle = 'Review profile – ' . $u['name'];
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <p><a href="admin.php?tab=seekers">← Back to job seekers</a></p>
    <div class="section-head">
      <div class="cell-user"><?= avatar_html($u, 56) ?><div><h1 style="margin:0"><?= e($u['name']) ?></h1><span class="muted small"><?= e($u['email']) ?> · joined <?= e(date('d M Y', strtotime($u['created_at']))) ?></span></div></div>
      <span class="status status-pr-<?= e($u['profile_status']) ?>"><?= e(label('profile', $u['profile_status'])) ?></span>
    </div>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="card form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="grid-2">
        <label>Name<input type="text" name="name" value="<?= e($u['name']) ?>" required></label>
        <label>Headline<input type="text" name="headline" value="<?= e($u['headline']) ?>" maxlength="150"></label>
      </div>
      <label>Summary<textarea name="bio" rows="5"><?= e($u['bio']) ?></textarea></label>
      <label>Skills<input type="text" name="skills" value="<?= e($u['skills']) ?>"></label>
      <?php $entriesUserId = $id; include __DIR__ . '/includes/entries-form.php'; ?>
      <div class="grid-3">
        <label>Location<input type="text" name="location" value="<?= e($u['location']) ?>"></label>
        <label>Phone<input type="text" name="phone" value="<?= e($u['phone']) ?>"></label>
        <label>Languages<input type="text" name="languages" value="<?= e($u['languages']) ?>"></label>
      </div>
      <div class="grid-2">
        <label>Portfolio<input type="url" name="website" value="<?= e($u['website']) ?>"></label>
        <label>LinkedIn<input type="url" name="linkedin" value="<?= e($u['linkedin']) ?>"></label>
      </div>
      <p>📄 <a href="cv.php?id=<?= $id ?>" target="_blank">Generated CV</a><?php if ($u['resume']): ?> · <a href="resume.php?id=<?= $id ?>" target="_blank">Uploaded resume (PDF)</a><?php endif; ?></p>
      <div class="decision-box">
        <strong>Decision</strong>
        <label class="radio-pill"><input type="radio" name="decision" value="" checked> Save changes only</label>
        <label class="radio-pill"><input type="radio" name="decision" value="approve"> ✔ Approve &amp; publish</label>
        <label class="radio-pill"><input type="radio" name="decision" value="reject"> ✖ Reject</label>
        <input type="text" name="note" maxlength="500" placeholder="Reason (required for rejection – shown to the candidate)">
      </div>
      <button class="btn btn-lg" type="submit">Save</button>
      <a class="btn btn-outline" href="profile.php?id=<?= $id ?>" target="_blank">Preview public profile</a>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
