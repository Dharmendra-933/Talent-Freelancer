<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();

// Admins may edit any company (?id=), employers edit their own
if (is_admin() && !empty($_GET['id'])) {
    $company = q('SELECT * FROM companies WHERE id = ?', [(int)$_GET['id']])->fetch();
    if (!$company) die('Company not found.');
} else {
    require_employer();
    $company = my_company();
    if (!$company) {
        // Employer without a company row (should not happen) – create an empty one
        q("INSERT INTO companies (user_id, name, status) VALUES (?, ?, ?)", [uid(), $me['name'], setting('approve_companies', '1') === '1' ? 'pending' : 'approved']);
        $company = q('SELECT * FROM companies WHERE user_id = ?', [uid()])->fetch();
    }
}
$adminEdit = is_admin();
$errors = [];

if (is_post()) {
    verify_csrf();
    $d = [
        'name'            => mb_substr(input('name'), 0, 150),
        'industry'        => mb_substr(input('industry'), 0, 100),
        'company_size'    => isset(labels()['company_size'][input('company_size')]) ? input('company_size') : null,
        'website'         => input('website'),
        'email'           => input('email'),
        'phone'           => mb_substr(input('phone'), 0, 30),
        'location'        => mb_substr(input('location'), 0, 150),
        'registration_no' => mb_substr(input('registration_no'), 0, 100),
        'about'           => mb_substr(input('about'), 0, 8000),
        'show_email'      => input('show_email') === '1' ? 1 : 0,
        'show_phone'      => input('show_phone') === '1' ? 1 : 0,
    ];
    if (mb_strlen($d['name']) < 2) $errors[] = 'Company name is required.';
    if ($d['website'] !== '' && !preg_match('#^https?://#i', $d['website'])) $errors[] = 'Website must start with http:// or https://';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid company email.';

    $logo = $company['logo'];
    if ($new = save_image_upload('logo', 'logos', 'c' . $company['id'], $errors)) {
        if ($logo) @unlink(__DIR__ . '/uploads/logos/' . basename($logo));
        $logo = $new;
    }

    if (!$errors) {
        q('UPDATE companies SET name=?, industry=?, company_size=?, website=?, email=?, phone=?, location=?, registration_no=?, about=?,
             show_email=?, show_phone=?, logo=? WHERE id=?', [
            $d['name'], $d['industry'] ?: null, $d['company_size'], $d['website'] ?: null, $d['email'] ?: null, $d['phone'] ?: null,
            $d['location'] ?: null, $d['registration_no'] ?: null, $d['about'], $d['show_email'], $d['show_phone'], $logo, $company['id'],
        ]);
        if ($adminEdit) {
            log_activity('admin_edit_company', 'Admin edited company: ' . $d['name'], 'company.php?id=' . $company['id'], null, company_alert_fields($d));
            flash('success', 'Company updated.');
            redirect('admin.php?tab=companies');
        }
        log_activity('company_updated', $d['name'] . ' updated company profile', 'company.php?id=' . $company['id'], null, company_alert_fields($d));
        if ($company['status'] === 'rejected') {
            q("UPDATE companies SET status='pending', status_note=NULL WHERE id=?", [$company['id']]);
            notify_admins('🏢 Company re-submitted for approval: ' . $d['name'], 'admin.php?tab=approvals');
            flash('success', 'Company profile updated and re-submitted for approval.');
        } else {
            flash('success', 'Company profile saved.');
        }
        redirect('dashboard.php');
    }
    $company = array_merge($company, $d);
}

$pageTitle = 'Company profile';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <div class="section-head">
      <h1><?= $adminEdit ? 'Edit company (admin)' : 'Company profile' ?></h1>
      <a class="btn btn-outline btn-sm" href="company.php?id=<?= (int)$company['id'] ?>">View public page</a>
    </div>
    <div class="profile-status-bar status-box-<?= e($company['status']) ?>">
      <strong>Status: <?= e(label('company', $company['status'])) ?></strong>
      <?php if ($company['status'] === 'pending'): ?><span>Our team is verifying your company. You'll be notified when it is approved – then you can publish jobs.</span>
      <?php elseif ($company['status'] === 'approved'): ?><span>Your company is approved. Post unlimited jobs for free.</span>
      <?php else: ?><span>Please update the details and save to re-submit.<?= $company['status_note'] ? ' Reviewer note: “' . e($company['status_note']) . '”' : '' ?></span><?php endif; ?>
    </div>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?>
      <div class="card">
        <h3 class="form-section">🏢 Company details</h3>
        <div class="avatar-row">
          <?= company_logo_html($company, 80) ?>
          <label>Company logo <small class="muted">(JPG/PNG, max 2 MB)</small><input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
        </div>
        <div class="grid-2">
          <label>Company name *<input type="text" name="name" value="<?= e($company['name']) ?>" required maxlength="150"></label>
          <label>Industry<input type="text" name="industry" value="<?= e($company['industry']) ?>" maxlength="100"></label>
        </div>
        <div class="grid-3">
          <label>Company size<select name="company_size"><option value="">Select…</option><?= select_options('company_size', (string)$company['company_size']) ?></select></label>
          <label>Location<input type="text" name="location" value="<?= e($company['location']) ?>" maxlength="150"></label>
          <label>Registration / GST no. <small class="muted">(private)</small><input type="text" name="registration_no" value="<?= e($company['registration_no']) ?>" maxlength="100"></label>
        </div>
        <label>Website<input type="url" name="website" value="<?= e($company['website']) ?>" placeholder="https://"></label>
        <label>About the company<textarea name="about" rows="6" maxlength="8000" placeholder="What your company does, culture, benefits, why people should work with you."><?= e($company['about']) ?></textarea></label>
      </div>
      <div class="card">
        <h3 class="form-section">📞 Contact details &amp; privacy</h3>
        <p class="small muted">Contact details are <strong>hidden by default</strong>. Switch them on only if you want job seekers to see them on your company page.</p>
        <div class="grid-2">
          <div>
            <label>Company email<input type="email" name="email" value="<?= e($company['email']) ?>"></label>
            <label class="switch"><input type="checkbox" name="show_email" value="1" <?= $company['show_email'] ? 'checked' : '' ?>><span class="slider"></span> Show email publicly</label>
          </div>
          <div>
            <label>Company phone<input type="text" name="phone" value="<?= e($company['phone']) ?>" maxlength="30"></label>
            <label class="switch"><input type="checkbox" name="show_phone" value="1" <?= $company['show_phone'] ? 'checked' : '' ?>><span class="slider"></span> Show phone publicly</label>
          </div>
        </div>
      </div>
      <button class="btn btn-lg" type="submit">Save company profile</button>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
