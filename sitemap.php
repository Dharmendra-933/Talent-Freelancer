<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=utf-8');
$base = SITE_URL;
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['/', '/jobs.php', '/freelancers.php', '/companies.php', '/cv-templates.php', '/about.php', '/safety.php', '/contact.php'] as $p) {
    echo '<url><loc>' . e($base . $p) . "</loc></url>\n";
}
foreach (q("SELECT id, title, created_at FROM jobs WHERE status = 'open' ORDER BY id DESC LIMIT 5000")->fetchAll() as $j) {
    echo '<url><loc>' . e($base . '/' . url_job($j)) . '</loc><lastmod>' . date('Y-m-d', strtotime($j['created_at'])) . "</lastmod></url>\n";
}
foreach (q("SELECT id, name FROM users WHERE is_banned = 0 AND account_type = 'seeker' AND profile_status = 'approved' ORDER BY id DESC LIMIT 5000")->fetchAll() as $u) {
    echo '<url><loc>' . e($base . '/' . url_profile($u['id'], $u['name'])) . "</loc></url>\n";
}
foreach (q("SELECT id, name FROM companies WHERE status = 'approved' ORDER BY id DESC LIMIT 5000")->fetchAll() as $c) {
    echo '<url><loc>' . e($base . '/' . url_company($c)) . "</loc></url>\n";
}
echo '</urlset>';
