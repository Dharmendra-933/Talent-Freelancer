<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$errors = [];
$seeker = is_seeker();

// Fields that make up a complete candidate profile, with tips shown in the builder
$checklist = [
    'avatar'     => ['Profile photo', 'A clear, friendly headshot builds trust.'],
    'headline'   => ['Professional headline', 'One line about what you do, e.g. "B.Com student | Excel & Tally".'],
    'bio'        => ['About you', 'Your strengths, career goals and what kind of work you want.'],
    'skills'     => ['Skills', 'Add 5–10 skills employers search for.'],
    'experience' => ['Work experience', 'Add each job, internship or project with ＋ Add experience.'],
    'education'  => ['Education', 'Add each degree or course with ＋ Add education.'],
    'location'   => ['Location', 'City and country so local employers can find you.'],
    'resume'     => ['Resume (PDF)', 'Employers can download it when you apply.'],
    'portfolio'  => ['Portfolio', 'Projects, designs or certificates – add them on the Portfolio page.'],
];

if (is_post()) {
    verify_csrf();
    $action = input('action', 'profile');

    if ($action === 'password') {
        if (!password_verify($_POST['current_password'] ?? '', $me['password_hash'])) $errors[] = 'Current password is incorrect.';
        if (strlen($_POST['new_password'] ?? '') < 8) $errors[] = 'New password must be at least 8 characters.';
        if (!$errors) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($_POST['new_password'], PASSWORD_DEFAULT), $me['id']]);
            log_activity('password_changed', $me['name'] . ' changed their password');
            flash('success', 'Password updated.');
            redirect('profile-edit.php');
        }
    } elseif ($action === 'delete') {
        if (is_admin()) {
            $errors[] = 'Admin accounts cannot be deleted here.';
        } elseif (!password_verify($_POST['confirm_password'] ?? '', $me['password_hash'])) {
            $errors[] = 'Password incorrect – account not deleted.';
        } else {
            if ($me['avatar']) @unlink(__DIR__ . '/uploads/avatars/' . basename($me['avatar']));
            if ($me['resume']) @unlink(__DIR__ . '/uploads/resumes/' . basename($me['resume']));
            log_activity('account_deleted', $me['name'] . ' deleted their account');
            q('DELETE FROM users WHERE id = ?', [$me['id']]);
            $_SESSION = [];
            session_destroy();
            session_start();
            flash('info', 'Your account and data have been deleted.');
            redirect('index.php');
        }
    } else {
        // Native quick edit only submits basic details. Preserve advanced profile fields.
        $quick = $action === 'mobile_profile';
        if ($quick) {
            foreach (['phone','languages','availability','hourly_rate','website','linkedin','email_notifications'] as $field) {
                $_POST[$field] = (string)($me[$field] ?? '');
            }
        }
        $d = [
            'name'         => input('name'),
            'phone'        => mb_substr(input('phone'), 0, 30),
            'headline'     => mb_substr(input('headline'), 0, 150),
            'bio'          => mb_substr(input('bio'), 0, 5000),
            'skills'       => clean_skills(input('skills')),
            'languages'    => mb_substr(input('languages'), 0, 255),
            'availability' => isset(labels()['availability'][input('availability')]) ? input('availability') : null,
            'hourly_rate'  => input('hourly_rate') === '' ? null : max(0, min(1000000, (float)input('hourly_rate'))),
            'location'     => mb_substr(input('location'), 0, 100),
            'website'      => input('website'),
            'linkedin'     => input('linkedin'),
        ];
        if (mb_strlen($d['name']) < 2) $errors[] = 'Name is required.';
        foreach (['website' => 'Portfolio website', 'linkedin' => 'LinkedIn'] as $k => $lbl) {
            if ($d[$k] !== '' && !preg_match('#^https?://#i', $d[$k])) $errors[] = "$lbl must start with http:// or https://";
        }

        $avatar = $me['avatar'];
        if ($new = save_image_upload('avatar', 'avatars', $me['id'], $errors)) {
            $avatar = $new;
        }

        $resume = $me['resume'];
        if ($seeker && !empty($_FILES['resume']['name'])) {
            $r = $_FILES['resume'];
            $head = $r['error'] === UPLOAD_ERR_OK ? file_get_contents($r['tmp_name'], false, null, 0, 5) : '';
            if ($head !== '%PDF-') {
                $errors[] = 'Resume must be a PDF file.';
            } elseif ($r['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Resume must be under 5 MB.';
            } else {
                $dir = __DIR__ . '/uploads/resumes';
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $name = $me['id'] . '_' . bin2hex(random_bytes(12)) . '.pdf';
                if (move_uploaded_file($r['tmp_name'], "$dir/$name")) {
                    if ($resume) @unlink("$dir/" . basename($resume));
                    $resume = $name;
                } else {
                    $errors[] = 'Could not save resume. Check that uploads/resumes is writable.';
                }
            }
        }
        if ($seeker && input('remove_resume') === '1' && $resume) {
            @unlink(__DIR__ . '/uploads/resumes/' . basename($resume));
            $resume = null;
        }

        if (!$errors && $seeker && !$quick) {
            $errors = save_entries($me['id']);
        }
        if ($errors && $new) {
            @unlink(__DIR__ . '/uploads/avatars/' . basename($new));
        }
        if (!$errors) {
            // Seeker profiles go to admin review whenever they change (if approval is switched on)
            $status = $me['profile_status'];
            if ($seeker) {
                $status = setting('approve_profiles', '1') === '1' ? 'pending' : 'approved';
            }
            q('UPDATE users SET email_notifications = ? WHERE id = ?', [input('email_notifications') === '1' ? 1 : 0, $me['id']]);
            q('UPDATE users SET name=?, phone=?, headline=?, bio=?, skills=?, languages=?, availability=?,
                 hourly_rate=?, location=?, website=?, linkedin=?, avatar=?, resume=?, profile_status=?, profile_note=NULL WHERE id=?', [
                $d['name'], $d['phone'] ?: null, $d['headline'], $d['bio'], $d['skills'], $d['languages'],
                $d['availability'], $d['hourly_rate'], $d['location'], $d['website'] ?: null, $d['linkedin'] ?: null, $avatar, $resume,
                $seeker ? $status : $me['profile_status'], $me['id'],
            ]);
            if ($new && $me['avatar']) {
                @unlink(__DIR__ . '/uploads/avatars/' . basename($me['avatar']));
            }
            if ($seeker) {
                $expList = array_map(function ($x) { return $x['title'] . ' – ' . $x['company'] . ' (' . exp_dates($x) . ')'; }, get_experiences($me['id']));
                $eduList = array_map(function ($x) { return implode(', ', array_filter([$x['degree'], $x['field'], $x['institution'], edu_years($x)])); }, get_educations($me['id']));
                log_activity('profile_updated', $d['name'] . ' updated their candidate profile', 'profile.php?id=' . $me['id'], null, [
                    'Name' => $d['name'], 'Phone' => $d['phone'], 'Headline' => $d['headline'], 'Location' => $d['location'], 'Availability' => $d['availability'] ? label('availability', $d['availability']) : '',
                    'Skills' => $d['skills'], 'Languages' => $d['languages'], 'Summary' => $d['bio'], 'Experience' => implode("\n", $expList), 'Education' => implode("\n", $eduList),
                    'LinkedIn' => $d['linkedin'], 'Website' => $d['website'], 'Resume attached' => $resume ? 'Yes' : 'No']);
                if ($status === 'pending') {
                    if ($me['profile_status'] !== 'pending') notify_admins('👤 Candidate profile awaiting review: ' . $d['name'], 'admin.php?tab=approvals');
                    flash('success', 'Profile saved and sent for review. It will be visible to employers once approved by our team.');
                } else {
                    flash('success', 'Profile saved.');
                }
                redirect('dashboard.php');
            }
            log_activity('account_updated', $d['name'] . ' updated account settings', null, null, ['Name' => $d['name'], 'Phone' => $d['phone']]);
            flash('success', 'Account details saved.');
            redirect('profile-edit.php');
        }
        $me = array_merge($me, $d);
    }
}

$me['experience'] = (int)q('SELECT COUNT(*) FROM experiences WHERE user_id = ?', [$me['id']])->fetchColumn();
$me['education'] = (int)q('SELECT COUNT(*) FROM educations WHERE user_id = ?', [$me['id']])->fetchColumn();
$me['portfolio'] = (int)q('SELECT COUNT(*) FROM portfolio_items WHERE user_id = ?', [$me['id']])->fetchColumn();
$done = 0;
foreach ($checklist as $k => $_) if (!empty($me[$k])) $done++;
$pct = (int)round($done / count($checklist) * 100);

$pageTitle = $seeker ? 'Build your profile' : 'Account settings';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container <?= $seeker ? 'builder-layout' : 'narrow' ?>">
    <div>
      <h1><?= $seeker ? 'Build your candidate profile' : 'Account settings' ?></h1>
      <?php if ($seeker): ?>
        <div class="profile-status-bar status-box-<?= e($me['profile_status']) ?>">
          <strong>Profile status: <?= e(label('profile', $me['profile_status'])) ?></strong>
          <?php if ($me['profile_status'] === 'draft'): ?><span>Fill in your details and save – your profile will be sent to our team for review.</span>
          <?php elseif ($me['profile_status'] === 'pending'): ?><span>Our team is reviewing your profile. You can still apply for jobs meanwhile.</span>
          <?php elseif ($me['profile_status'] === 'approved'): ?><span>Your profile is live in Find Talent. Editing it will send it for a quick re-review.</span>
          <?php else: ?><span>Please update your profile and save again.<?= $me['profile_note'] ? ' Reviewer note: “' . e($me['profile_note']) . '”' : '' ?></span><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if ($seeker): ?>
        <a href="resume-import.php" class="import-cta">
          <span class="import-cta-ico">✨</span>
          <span class="grow"><strong>Save time – import from your resume or LinkedIn</strong><br><small>Upload a PDF and we fill in experience, education &amp; skills for you to review.</small></span>
          <span class="btn btn-sm">Import →</span>
        </a>
      <?php endif; ?>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

      <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <div class="card">
          <h3 class="form-section">👤 Basic information</h3>
          <div class="avatar-row">
            <?= avatar_html($me, 80) ?>
            <label>Profile photo <small class="muted">(JPG/PNG, max 2 MB)</small><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif"></label>
          </div>
          <div class="grid-2">
            <label>Full name *<input type="text" name="name" value="<?= e($me['name']) ?>" required maxlength="100"></label>
            <label>Phone <small class="muted">(never shown publicly)</small><input type="text" name="phone" value="<?= e($me['phone']) ?>" maxlength="30"></label>
          </div>
          <label class="switch"><input type="checkbox" name="email_notifications" value="1" <?= $me['email_notifications'] ? 'checked' : '' ?>><span class="slider"></span> Email me about applications, approvals and messages</label>
          <?php if ($seeker): ?>
            <label>Professional headline<input type="text" name="headline" value="<?= e($me['headline']) ?>" maxlength="150" placeholder="e.g. Final-year B.Tech student | Java & SQL | Seeking internship"></label>
            <div class="grid-2">
              <label>Location<input type="text" name="location" value="<?= e($me['location']) ?>" maxlength="100" placeholder="City, Country"></label>
              <label>Available to join
                <select name="availability"><option value="">Select…</option><?= select_options('availability', (string)$me['availability']) ?></select></label>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($seeker): ?>
          <div class="card">
            <h3 class="form-section">📝 About you</h3>
            <label>Summary<textarea name="bio" rows="5" maxlength="5000" placeholder="Who you are, what you're good at and the kind of role or project you're looking for."><?= e($me['bio']) ?></textarea></label>
            <label>Skills <small class="muted">(comma separated)</small><input type="text" name="skills" value="<?= e($me['skills']) ?>" placeholder="MS Excel, Communication, Python, Graphic Design"></label>
            <label>Languages<input type="text" name="languages" value="<?= e($me['languages']) ?>" maxlength="255" placeholder="English, Hindi"></label>
          </div>
          <?php $entriesUserId = $me['id']; include __DIR__ . '/includes/entries-form.php'; ?>
          <div class="card">
            <h3 class="form-section">🔗 Links, rate &amp; resume</h3>
            <div class="grid-3">
              <label>Expected rate (USD/hr)<input type="number" name="hourly_rate" min="0" step="0.01" value="<?= e($me['hourly_rate']) ?>"></label>
              <label>Portfolio / website<input type="url" name="website" value="<?= e($me['website']) ?>" placeholder="https://"></label>
              <label>LinkedIn<input type="url" name="linkedin" value="<?= e($me['linkedin']) ?>" placeholder="https://linkedin.com/in/…"></label>
            </div>
            <label>Upload your own resume <small class="muted">(optional PDF, max 5 MB – or create one from your profile below)</small><input type="file" name="resume" accept="application/pdf"></label>
            <?php if ($me['resume']): ?>
              <p class="small">Current resume: <a href="resume.php?id=<?= (int)$me['id'] ?>" target="_blank">View PDF</a>
                <label class="check inline-check"><input type="checkbox" name="remove_resume" value="1"> Remove</label></p>
            <?php endif; ?>
          </div>
          <button class="btn btn-lg" type="submit"><?= $me['profile_status'] === 'draft' ? 'Save & submit for review' : 'Save profile' ?></button>
        <?php else: ?>
          <button class="btn" type="submit">Save</button>
        <?php endif; ?>
      </form>

      <div class="grid-2" style="margin-top:24px">
        <form method="post" class="card form">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <h3>Change password</h3>
          <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
          <label>New password<input type="password" name="new_password" minlength="8" required autocomplete="new-password"></label>
          <button class="btn btn-outline" type="submit">Update password</button>
        </form>
        <?php if (!is_admin()): ?>
        <form method="post" class="card form danger-zone" onsubmit="return confirm('Delete your account permanently? This cannot be undone.');">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete">
          <h3>Delete account</h3>
          <p class="small muted">Removes your <?= is_employer() ? 'company, jobs' : 'profile, applications' ?>, messages and reviews.</p>
          <label>Confirm password<input type="password" name="confirm_password" required autocomplete="current-password"></label>
          <button class="btn btn-danger" type="submit">Delete my account</button>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($seeker): ?>
    <aside class="builder-side">
      <div class="card sticky">
        <h3>Profile strength: <?= $pct ?>%</h3>
        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
        <p class="small muted">What you can mention on your profile:</p>
        <ul class="tip-list">
          <?php foreach ($checklist as $k => [$title, $tip]): ?>
            <li class="<?= !empty($me[$k]) ? 'done' : '' ?>"><strong><?= e($title) ?></strong><span><?= e($tip) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <a href="cv-templates.php" class="btn btn-block btn-outline">📄 Download profile as resume (PDF)</a>
        <p class="small muted" style="margin-top:12px">Profiles are reviewed by our team before they appear in Find Talent. This keeps the platform safe and professional.</p>
      </div>
    </aside>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
