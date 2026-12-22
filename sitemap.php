<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/job-seo.php';
require_once __DIR__ . '/includes/guides.php';
// Change detection for the indexing worker. Only canonical URLs and public listing fingerprints.
if (input('format') === 'job-changes') {
    header('Content-Type: application/json');
    header('X-Robots-Tag: noindex');
    $changes = [];
    $sql = "SELECT j.id,j.title,j.description,j.skills,j.job_kind,j.budget_type,j.budget_min,j.budget_max,
        j.location,j.location_type,j.deadline,j.created_at,COALESCE(c.name,u.name) employer,c.logo,c.website
        FROM jobs j JOIN users u ON u.id=j.client_id LEFT JOIN companies c ON c.id=j.company_id
        WHERE ".active_job_sql()." ORDER BY j.id DESC LIMIT 5000";
    foreach (q($sql) as $row) {
        [$parts,$country] = job_address_parts(trim((string)$row['location']));
        if (!$country || ($row['location_type'] !== 'remote' && count($parts)<2)) continue;
        $changes[SITE_URL.'/'.url_job($row)] = hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));
    }
    echo json_encode((object)$changes, JSON_UNESCAPED_SLASHES);
    exit;
}
header('Content-Type: application/xml; charset=utf-8');
$base = SITE_URL;
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['/', '/jobs.php', '/freelancers.php', '/companies.php', '/cv-templates.php', '/about.php', '/safety.php', '/contact.php'] as $p) {
    echo '<url><loc>' . e($base . $p) . "</loc></url>\n";
}
echo '<url><loc>' . e($base . '/guides.php') . "</loc></url>\n";
foreach (array_keys(career_guides()) as $slug) {
    echo '<url><loc>' . e($base . '/guides.php?article=' . $slug) . "</loc></url>\n";
}
foreach (array_keys(job_topics()) as $path) {
    echo '<url><loc>' . e($base . '/jobs.php?topic=' . $path) . "</loc></url>\n";
}
foreach (q("SELECT j.id, j.title FROM jobs j JOIN users u ON u.id=j.client_id WHERE " . active_job_sql() . " ORDER BY j.id DESC LIMIT 5000")->fetchAll() as $j) {
    echo '<url><loc>' . e($base . '/' . url_job($j)) . "</loc></url>\n";
}
foreach (q("SELECT id, name FROM users WHERE is_banned = 0 AND account_type = 'seeker' AND profile_status = 'approved' ORDER BY id DESC LIMIT 5000")->fetchAll() as $u) {
    echo '<url><loc>' . e($base . '/' . url_profile($u['id'], $u['name'])) . "</loc></url>\n";
}
foreach (q("SELECT c.id, c.name FROM companies c JOIN users u ON u.id=c.user_id WHERE c.status = 'approved' AND u.is_banned=0 ORDER BY c.id DESC LIMIT 5000")->fetchAll() as $c) {
    echo '<url><loc>' . e($base . '/' . url_company($c)) . "</loc></url>\n";
}
echo '</urlset>';
