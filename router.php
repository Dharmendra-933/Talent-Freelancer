<?php
// Router for PHP's built-in server (local development only). On Apache the same rules live in .htaccess.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = ['job' => 'job.php', 'talent' => 'profile.php', 'company' => 'company.php'];
if (preg_match('#^/(job|talent|company)/(\d+)(?:-[A-Za-z0-9-]*)?/?$#', $path, $m)) {
    $_GET['id'] = $m[2];
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/' . $routes[$m[1]];
    chdir(__DIR__);
    require __DIR__ . '/' . $routes[$m[1]];
    return true;
}
if ($path === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
if (preg_match('#^/(includes|uploads/resumes|vendor|scripts)/#', $path) || preg_match('#^/cron/(?!run\.php)#', $path) || preg_match('#/composer\.(json|lock)$#', $path) || preg_match('#/(config(\.local)?\.php|database\.sql|create-admin\.php|migrate_v\d\.sql)$#', $path)) { http_response_code(403); echo 'Forbidden'; return true; }
// Unknown paths: 404 like Apache (PHP's built-in server would otherwise fall back to index.php)
if ($path !== '/' && !file_exists(__DIR__ . $path)) { http_response_code(404); echo 'Not found'; return true; }
return false; // serve the file as-is
