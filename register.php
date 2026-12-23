<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect(dashboard_url());

require_once __DIR__ . '/includes/signup-otp.php';
$errors = [];
$verified = false;
$pending = $_SESSION['signup_pending'] ?? null;
if ($pending && $pending['until'] <= time()) {
    unset($_SESSION['signup_pending'], $_SESSION['signup_code']);
    $pending = null;
}
$checking = $pending && isset($_GET['verify']);
$type = input('account_type', $_GET['type'] ?? 'seeker');
if (!in_array($type, ['seeker', 'employer'], true)) $type = 'seeker';
$f = [
    'name' => input('name'), 'email' => input('email'),
    'company_name' => input('company_name'), 'industry' => input('industry'),
    'phone' => input('phone'), 'location' => input('location'), 'website' => input('website'),
];

if (is_post()) {
    verify_csrf();
    if (isset($_GET['verify']) || isset($_POST['otp_action'])) {
        if (!$pending || !hash_equals($pending['id'], input('signup_id'))) {
            $errors[] = 'Registration session changed or expired. Please start again.';
        } elseif (input('otp_action') === 'resend') {
            $error = signup_send_code($pending['fields']['email']);
            if ($error) $errors[] = $error;
            else redirect('register.php?verify=1');
        } elseif (input('otp_action') === 'check') {
            $error = signup_check_code(input('code'));
            if ($error) $errors[] = $error;
            else {
                $f = $pending['fields'];
                $type = $pending['type'];
                $passwordHash = $pending['password_hash'];
                unset($_SESSION['signup_pending']);
                if (q('SELECT id FROM users WHERE email = ?', [$f['email']])->fetch()) {
                    $checking = false;
                    $errors[] = 'Account already exists. Please log in.';
                } else $verified = true;
            }
        }
    } else {
        $password = $_POST['password'] ?? '';
        if (input('website_url') !== '') $errors[] = 'Spam detected.'; // honeypot
        if (mb_strlen($f['name']) < 2 || mb_strlen($f['name']) > 100) $errors[] = 'Please enter your full name.';
        if (strlen($f['email']) > 190 || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($type === 'employer') {
            if (mb_strlen($f['company_name']) < 2) $errors[] = 'Please enter your company name.';
            if ($f['website'] !== '' && !preg_match('#^https?://#i', $f['website'])) $errors[] = 'Company website must start with http:// or https://';
        }
        if (empty($_POST['agree'])) $errors[] = 'Please accept the terms to continue.';
        if (!$errors && !captcha_ok()) $errors[] = 'Please complete the security check.';
        if (!$errors && rate_limited('register', 5, 3600)) $errors[] = 'Too many sign-ups from this session. Please try again later.';
        if (!$errors && q('SELECT id FROM users WHERE email = ?', [strtolower($f['email'])])->fetch()) {
            $errors[] = 'An account with this email already exists. Try logging in.';
        }

        if (!$errors) {
            $f['email'] = strtolower($f['email']);
            $error = signup_send_code($f['email']);
            if ($error) $errors[] = $error;
            else {
                $_SESSION['signup_pending'] = [
                    'id' => bin2hex(random_bytes(16)), 'until' => time()+1800,
                    'type' => $type, 'fields' => $f, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ];
                redirect('register.php?verify=1');
            }
        }
    }
    if ($verified) {
        db()->beginTransaction();
        q('INSERT INTO users (name, email, password_hash, account_type, phone, location, email_verified_at) VALUES (?,?,?,?,?,?,NOW())', [
            $f['name'], strtolower($f['email']), $passwordHash, $type,
            mb_substr($f['phone'], 0, 30) ?: null, mb_substr($f['location'], 0, 100) ?: null,
        ]);
        $newId = (int)db()->lastInsertId();
        if ($type === 'employer') {
            $status = setting('approve_companies', '1') === '1' ? 'pending' : 'approved';
            q('INSERT INTO companies (user_id, name, industry, website, email, phone, location, status) VALUES (?,?,?,?,?,?,?,?)', [
                $newId, mb_substr($f['company_name'], 0, 150), mb_substr($f['industry'], 0, 100) ?: null, $f['website'] ?: null,
                strtolower($f['email']), mb_substr($f['phone'], 0, 30) ?: null, mb_substr($f['location'], 0, 150) ?: null, $status,
            ]);
            $cid = (int)db()->lastInsertId();
            log_activity('company_registered', $f['company_name'] . ' registered by ' . $f['name'], 'company.php?id=' . $cid, $newId,
                ['Company' => $f['company_name'], 'Industry' => $f['industry'], 'Website' => $f['website'], 'Location' => $f['location'], 'Contact person' => $f['name'], 'Email' => $f['email'], 'Phone' => $f['phone']]);
            if ($status === 'pending') notify_admins('🏢 New company awaiting approval: ' . $f['company_name'], 'admin.php?tab=approvals');
        } else {
            log_activity('seeker_registered', $f['name'] . ' joined as a job seeker', 'profile.php?id=' . $newId, $newId,
                ['Name' => $f['name'], 'Email' => $f['email'], 'Phone' => $f['phone']]);
        }
        db()->commit();
        session_regenerate_id(true);
        $_SESSION['uid'] = $newId;
        if ($type === 'employer') {
            flash('success', 'Welcome! Complete your company profile. Our team will review and approve your company shortly.');
            redirect('company-edit.php');
        }
        flash('success', 'Welcome to Talent Freelancer! Build your profile so employers can find you.');
        redirect('profile-edit.php');
    }
}

if ($checking) $type = $pending['type'];
$pageTitle = $type === 'employer' ? 'Register your company' : 'Create your free profile';
if ($checking) $pageTitle = 'Verify your email';
include __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <div class="auth-visual">
    <div class="aurora a1" aria-hidden="true"></div><div class="aurora a3" aria-hidden="true"></div><div class="noise" aria-hidden="true"></div>
    <span class="x-eyebrow" style="background:rgba(125,211,252,.1);color:#7dd3fc;width:max-content"><?= e(t('Free forever')) ?></span>
    <h2><?= $type === 'employer' ? 'Hire talent – free.' : 'Your career starts here.' ?></h2>
    <p><?= $type === 'employer' ? 'Register your company once and post unlimited jobs and projects.' : 'Build a profile employers love, apply to unlimited jobs and download a polished resume.' ?></p>
    <ul>
      <?php if ($type === 'employer'): ?>
        <li>Unlimited job posts, zero fees</li><li>Approved company badge</li><li>Contact details hidden unless you choose</li><li>Shortlist and contact candidates directly</li>
      <?php else: ?>
        <li>Unlimited applications – no credits</li><li>LinkedIn-style profile builder</li><li>Download your resume as PDF</li><li>Approved companies only</li>
      <?php endif; ?>
    </ul>
    <div class="glass"><div class="gc-row"><span class="gc-av">PS</span><div><b>Priya got hired! 🎉</b><small>Junior Accountant · Pune</small></div></div></div>
  </div>
  <div class="auth-form">
  <div class="auth-card auth-card-wide">
    <?php if ($checking): ?>
    <h1>Verify your email</h1>
    <p>Enter the 6-digit code sent to <strong><?= e($pending['fields']['email']) ?></strong>. It expires in 10 minutes.</p>
    <?php foreach ($errors as $er): ?><div role="alert" class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form class="form" method="post" action="register.php?verify=1">
      <?= csrf_field() ?>
      <input type="hidden" name="signup_id" value="<?= e($pending['id']) ?>">
      <label>Email OTP<input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus></label>
      <button class="btn btn-block" name="otp_action" value="check">Verify and create account</button>
      <button class="btn btn-outline btn-block" name="otp_action" value="resend" formnovalidate>Resend code</button>
      <small>Wait 60 seconds before requesting another code. Check your spam folder too.</small>
      <a href="register.php?type=<?= e($type) ?>">Change email or start again</a>
    </form>
    <?php else: ?>
    <h1><?= $type === 'employer' ? 'Register your company' : 'Create your free account' ?></h1>
    <p class="muted">100% free for everyone. Unlimited job posts, unlimited applications, free profile views.</p>
    <div class="type-switch">
      <a href="register.php?type=seeker" class="<?= $type === 'seeker' ? 'on' : '' ?>"><span>🎓 Job Seeker / Student</span><small>Find jobs &amp; projects</small></a>
      <a href="register.php?type=employer" class="<?= $type === 'employer' ? 'on' : '' ?>"><span>🏢 Employer</span><small>Register company &amp; hire</small></a>
    </div>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <?php $socialType = $type; include __DIR__ . '/includes/social-login.php'; ?>
    <form method="post" class="form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="account_type" value="<?= e($type) ?>">
      <?php if ($type === 'employer'): ?>
        <h3 class="form-section">Company details</h3>
        <div class="grid-2">
          <label>Company name *<input type="text" name="company_name" value="<?= e($f['company_name']) ?>" required maxlength="150"></label>
          <label>Industry<input type="text" name="industry" value="<?= e($f['industry']) ?>" maxlength="100" placeholder="e.g. IT Services, Education"></label>
        </div>
        <div class="grid-2">
          <label>Company website<input type="url" name="website" value="<?= e($f['website']) ?>" placeholder="https://"></label>
          <label>City / Country<input type="text" name="location" value="<?= e($f['location']) ?>" maxlength="150"></label>
        </div>
        <h3 class="form-section">Your login details</h3>
      <?php endif; ?>
      <div class="grid-2">
        <label><?= $type === 'employer' ? 'Contact person name' : 'Full name' ?> *<input type="text" name="name" value="<?= e($f['name']) ?>" required maxlength="100" autocomplete="name"></label>
        <label>Phone<input type="text" name="phone" value="<?= e($f['phone']) ?>" maxlength="30" autocomplete="tel"></label>
      </div>
      <div class="grid-2">
        <label>Email *<input type="email" name="email" value="<?= e($f['email']) ?>" required autocomplete="email"></label>
        <label>Password * <small class="muted">(min 8 characters)</small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      </div>
      <input type="text" name="website_url" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <?= captcha_widget() ?>
      <label class="check"><input type="checkbox" name="agree" value="1"> I agree to the <a href="terms.php" target="_blank"><?= e(t('Terms')) ?></a> and <a href="privacy.php" target="_blank">Privacy Policy</a></label>
      <button class="btn btn-block" type="submit">Send email OTP</button>
    </form>
    <?php if ($type === 'employer'): ?><p class="center small muted">Your phone and email stay hidden on your company page unless you choose to show them.</p><?php endif; ?>
    <?php endif; ?>
    <p class="center small">Already a member? <a href="login.php"><?= e(t('Log in')) ?></a></p>
  </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
