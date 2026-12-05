<?php
// Daily backup: database (gzipped SQL) + uploads (zip). Keeps the last 14 days.
// Run from cron:  php /home/USER/public_html/cron/backup.php
// Backups are written OUTSIDE the website folder (one level above), so they can't be downloaded.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/functions.php';
$dir = cfg('BACKUP_DIR', dirname(__DIR__, 2) . '/backups');
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) { fwrite(STDERR, "Cannot create $dir\n"); exit(1); }
$stamp = date('Y-m-d_His');
$pdo = db();
$sql = "-- " . SITE_NAME . " backup $stamp\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
    $sql .= "DROP TABLE IF EXISTS `$table`;\n$create;\n";
    $rows = $pdo->query("SELECT * FROM `$table`", PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $vals = array_map(function ($v) use ($pdo) { return $v === null ? 'NULL' : $pdo->quote((string)$v); }, $row);
        $sql .= "INSERT INTO `$table` (`" . implode('`,`', array_keys($row)) . "`) VALUES (" . implode(',', $vals) . ");\n";
    }
    $sql .= "\n";
}
$sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
file_put_contents("$dir/db_$stamp.sql.gz", gzencode($sql, 9));
$msg = "Database backup: $dir/db_$stamp.sql.gz (" . round(filesize("$dir/db_$stamp.sql.gz") / 1024) . " KB)";
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open("$dir/uploads_$stamp.zip", ZipArchive::CREATE) === true) {
        $base = realpath(__DIR__ . '/../uploads');
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $f) {
            $zip->addFile($f->getPathname(), substr($f->getPathname(), strlen($base) + 1));
        }
        $zip->close();
        $msg .= " | uploads: $dir/uploads_$stamp.zip";
    }
}
foreach (glob("$dir/{db_,uploads_}*", GLOB_BRACE) as $old) if (filemtime($old) < time() - 14 * 86400) @unlink($old);
log_activity('backup', 'Daily backup created');
echo $msg . "\n";
