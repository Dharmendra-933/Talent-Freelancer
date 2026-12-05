<?php
// Sign in with Google / LinkedIn (OpenID Connect). Configure the client IDs in config.php to enable.
require_once __DIR__ . '/includes/functions.php';

$providers = [
    'google' => [
        'id' => cfg('GOOGLE_CLIENT_ID'), 'secret' => cfg('GOOGLE_CLIENT_SECRET'),
        'auth' => 'https://accounts.google.com/o/oauth2/v2/auth', 'token' => 'https://oauth2.googleapis.com/token',
        'userinfo' => 'https://openidconnect.googleapis.com/v1/userinfo', 'scope' => 'openid email profile', 'col' => 'google_id',
    ],
    'linkedin' => [
        'id' => cfg('LINKEDIN_CLIENT_ID'), 'secret' => cfg('LINKEDIN_CLIENT_SECRET'),
        'auth' => 'https://www.linkedin.com/oauth/v2/authorization', 'token' => 'https://www.linkedin.com/oauth/v2/accessToken',
        'userinfo' => 'https://api.linkedin.com/v2/userinfo', 'scope' => 'openid profile email', 'col' => 'linkedin_id',
    ],
];
$name = $_GET['provider'] ?? '';
$p = $providers[$name] ?? null;
if (!$p || !$p['id'] || !$p['secret']) { flash('error', 'This sign-in option is not available.'); redirect('login.php'); }
$redirectUri = SITE_URL . '/oauth.php?provider=' . $name;

// Step 1: send the user to the provider
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    $_SESSION['oauth_type'] = in_array($_GET['type'] ?? '', ['seeker', 'employer'], true) ? $_GET['type'] : 'seeker';
    $_SESSION['oauth_next'] = safe_next($_GET['next'] ?? '');
    redirect($p['auth'] . '?' . http_build_query([
        'response_type' => 'code', 'client_id' => $p['id'], 'redirect_uri' => $redirectUri,
        'scope' => $p['scope'], 'state' => $_SESSION['oauth_state'], 'prompt' => 'select_account',
    ]));
}

// Step 2: provider sent the user back
if (isset($_GET['error']) || !hash_equals($_SESSION['oauth_state'] ?? '', (string)($_GET['state'] ?? ''))) {
    flash('error', 'Sign-in was cancelled or could not be verified. Please try again.');
    redirect('login.php');
}
unset($_SESSION['oauth_state']);
$tok = http_post_json($p['token'], ['grant_type' => 'authorization_code', 'code' => $_GET['code'], 'redirect_uri' => $redirectUri,
                                    'client_id' => $p['id'], 'client_secret' => $p['secret']], ['Accept: application/json'], true);
$info = !empty($tok['access_token']) ? http_get_json($p['userinfo'], ['Authorization: Bearer ' . $tok['access_token']]) : null;
$sub = $info['sub'] ?? null;
$email = strtolower((string)($info['email'] ?? ''));
if (!$sub || !filter_var($email, FILTER_VALIDATE_EMAIL) || (isset($info['email_verified']) && !$info['email_verified'] && $info['email_verified'] !== 'true')) {
    flash('error', 'We could not get a verified email address from ' . ucfirst($name) . '. Please register with email instead.');
    redirect('register.php');
}
$fullName = trim($info['name'] ?? (($info['given_name'] ?? '') . ' ' . ($info['family_name'] ?? ''))) ?: explode('@', $email)[0];

$user = q("SELECT * FROM users WHERE {$p['col']} = ? OR email = ? ORDER BY ({$p['col']} = ?) DESC LIMIT 1", [$sub, $email, $sub])->fetch();
if ($user) {
    if ($user['is_banned']) { flash('error', 'This account has been suspended.'); redirect('login.php'); }
    q("UPDATE users SET {$p['col']} = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?", [$sub, $user['id']]);
    $uid = (int)$user['id'];
    log_activity('login', $user['name'] . ' logged in with ' . ucfirst($name), null, $uid);
    flash('success', 'Welcome back, ' . $user['name'] . '!');
    $dest = $_SESSION['oauth_next'] && $_SESSION['oauth_next'] !== 'dashboard.php' ? $_SESSION['oauth_next'] : ($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
} else {
    $type = $_SESSION['oauth_type'] ?? 'seeker';
    q("INSERT INTO users (name, email, password_hash, account_type, email_verified_at, {$p['col']}) VALUES (?,?,?,?,NOW(),?)",
      [mb_substr($fullName, 0, 100), $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $type, $sub]);
    $uid = (int)db()->lastInsertId();
    if ($type === 'employer') {
        q('INSERT INTO companies (user_id, name, email, status) VALUES (?,?,?,?)', [$uid, mb_substr($fullName, 0, 150) . "'s company", $email, setting('approve_companies', '1') === '1' ? 'pending' : 'approved']);
        notify_admins('🏢 New company awaiting approval (via ' . ucfirst($name) . ' sign-up)', 'admin.php?tab=approvals', false);
    }
    log_activity($type === 'employer' ? 'company_registered' : 'seeker_registered', $fullName . ' joined with ' . ucfirst($name), null, $uid);
    flash('success', 'Welcome to ' . SITE_NAME . '! ' . ($type === 'employer' ? 'Please add your company details.' : 'Build your profile so employers can find you.'));
    $dest = $type === 'employer' ? 'company-edit.php' : 'profile-edit.php';
}
unset($_SESSION['oauth_type'], $_SESSION['oauth_next']);
session_regenerate_id(true);
$_SESSION['uid'] = $uid;
redirect($dest);
