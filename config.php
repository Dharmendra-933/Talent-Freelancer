<?php
// ============================================================
//  Talent Freelancer - configuration
//  Edit these values to match your hosting account.
// ============================================================

// Local development: if config.local.php exists it is used instead.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
    return;
}

// Live server: real passwords/keys live OUTSIDE the website folder and outside Git,
// e.g. /home/CPANELUSER/talentfreelancer-config.php, so auto-deploy never overwrites them.
if (is_file(dirname(__DIR__) . '/talentfreelancer-config.php')) {
    require dirname(__DIR__) . '/talentfreelancer-config.php';
    return;
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'talentfreelancer');
define('DB_USER', 'db_user');
define('DB_PASS', 'db_password');

define('SITE_NAME', 'Talent Freelancer');
define('SITE_URL', 'https://talentfreelancer.com');   // no trailing slash
define('SITE_EMAIL', 'hello@talentfreelancer.com');

// Set to false on the live site so errors are not shown to visitors.
define('DEBUG', false);

// ---------- Email (SMTP) ----------
// MAIL_MODE: 'smtp' (recommended), 'mail' (PHP mail()), or 'log' (do not send; only record in Admin > Emails)
// Free SMTP options: Brevo (smtp-relay.brevo.com, port 587) or Gmail with an app password (smtp.gmail.com, 587)
define('MAIL_MODE', 'smtp');
define('SMTP_HOST', 'smtp-relay.brevo.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');          // 'tls' (STARTTLS, port 587), 'ssl' (port 465) or '' (none)
define('SMTP_USER', '');               // your SMTP login
define('SMTP_PASS', '');               // your SMTP password / key
define('MAIL_FROM', 'hello@talentfreelancer.com');
define('MAIL_FROM_NAME', 'Talent Freelancer');

// ---------- Cloudflare Turnstile (free CAPTCHA) – https://dash.cloudflare.com > Turnstile ----------
define('TURNSTILE_SITE_KEY', '');
define('TURNSTILE_SECRET', '');

// ---------- Social login (leave empty to hide the buttons) ----------
// Google: https://console.cloud.google.com > APIs & Services > Credentials > OAuth client ID (Web)
//   Authorised redirect URI: https://talentfreelancer.com/oauth.php?provider=google
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');
// LinkedIn: https://www.linkedin.com/developers > Create app > Auth > add product "Sign In with LinkedIn using OpenID Connect"
//   Authorised redirect URL: https://talentfreelancer.com/oauth.php?provider=linkedin
define('LINKEDIN_CLIENT_ID', '');
define('LINKEDIN_CLIENT_SECRET', '');

// Country code added to 10-digit phone numbers for WhatsApp / call links (91 = India).
define('DEFAULT_COUNTRY_CODE', '91');

// Every form submission / update is emailed here (turn off in Admin > Settings).
define('ADMIN_NOTIFY_EMAIL', 'info@amjamsolutions.com');

// Secret used for unsubscribe links etc. Change to any long random string.
define('APP_SECRET', 'change-this-to-a-long-random-string');

date_default_timezone_set('UTC');
