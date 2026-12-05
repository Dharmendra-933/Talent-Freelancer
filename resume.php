<?php
// Streams a candidate's resume. Allowed: the candidate, admins, and employers.
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$u = q("SELECT id, name, resume FROM users WHERE id = ? AND account_type = 'seeker'", [$id])->fetch();
if (!$u || !$u['resume'] || !(uid() === $id || is_admin() || is_employer())) {
    http_response_code(404);
    die('Resume not available.');
}
$path = __DIR__ . '/uploads/resumes/' . basename($u['resume']);
if (!is_file($path)) {
    http_response_code(404);
    die('Resume not available.');
}
$filename = preg_replace('/[^A-Za-z0-9_-]+/', '_', $u['name']) . '_Resume.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
