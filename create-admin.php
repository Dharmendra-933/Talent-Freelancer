<?php
// Create or promote an admin account from the command line:
//   php create-admin.php "email@example.com" "StrongPassword" "Admin Name"
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/includes/functions.php';
[$_, $email, $password, $name] = array_pad($argv, 4, null);
if (!$email || !$password || strlen($password) < 8) {
    fwrite(STDERR, "Usage: php create-admin.php EMAIL PASSWORD(min 8 chars) [NAME]\n");
    exit(1);
}
$email = strtolower($email);
$existing = q('SELECT id FROM users WHERE email = ?', [$email])->fetch();
if ($existing) {
    q("UPDATE users SET role='admin', password_hash=?, is_banned=0, email_verified_at=COALESCE(email_verified_at, NOW()) WHERE id=?", [password_hash($password, PASSWORD_DEFAULT), $existing['id']]);
    echo "Updated existing user #{$existing['id']} to admin.\n";
} else {
    q("INSERT INTO users (name, email, password_hash, role, account_type, profile_status, email_verified_at) VALUES (?,?,?,'admin','seeker','approved',NOW())",
      [$name ?: 'Administrator', $email, password_hash($password, PASSWORD_DEFAULT)]);
    log_activity('admin_created', 'Admin account created: ' . $email, null, (int)db()->lastInsertId());
    echo "Created admin account for $email.\n";
}
