<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../includes/job-seo.php';
const SITE_URL = 'https://example.org';
const SITE_NAME = 'Test';
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function slugify($name) { return strtolower(str_replace(' ', '-', $name)); }
function q($sql, $args = []) {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
$salary = salary_from_description("Role\n\u{2022} Salary: \u{20b9}35,000\u{2013}\u{20b9}55,000 per month (INR)");
check($salary['value']['minValue'] === 35000 && $salary['value']['maxValue'] === 55000 && $salary['value']['unitText'] === 'MONTH', 'INR range');
foreach (['Salary: INR 900-100 per hour','Salary: INR 500-900','Salary: USD 10-20 per hour'] as $invalid) {
    check(!salary_from_description($invalid), 'Ambiguous salary');
}
check(substr_count(job_breadcrumbs('</script>', 'job/1'), '</script>') === 1, 'Safe JSON');
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->sqliteCreateFunction('UTC_DATE', fn()=>gmdate('Y-m-d'));
$db->sqliteCreateFunction('SUBSTRING_INDEX', fn($s,$sep,$n)=>explode($sep,$s)[0]);
$db->exec("CREATE TABLE users(id INTEGER, is_banned INTEGER);
CREATE TABLE jobs(client_id INTEGER, status TEXT, deadline TEXT, location TEXT, location_type TEXT, category_id INTEGER, job_kind TEXT);
CREATE TABLE categories(id INTEGER, name TEXT);
INSERT INTO users VALUES (1,0),(2,1);
INSERT INTO categories VALUES (3,'Web Design');
INSERT INTO jobs VALUES
(1,'open',NULL,'Gurugram (Gurgaon), Haryana, India','onsite',3,'fulltime'),
(1,'open',UTC_DATE(),'Gurgaon','hybrid',3,'fulltime'),
(1,'open',NULL,'Gurgaon','remote',3,'freelance'),
(1,'open',NULL,'India','remote',3,'freelance'),
(2,'open',NULL,'Delhi','onsite',3,'fulltime'),
(1,'closed',NULL,'Delhi','onsite',3,'fulltime'),
(1,'open','2000-01-01','Delhi','onsite',3,'fulltime');");
$db->exec("ALTER TABLE jobs ADD COLUMN experience TEXT;
ALTER TABLE jobs ADD COLUMN title TEXT;
UPDATE jobs SET title='Analyst (Fresher)' WHERE location_type != 'remote';
INSERT INTO jobs VALUES (1,'open',NULL,'Gurgaon','onsite',NULL,'other','expert','Accountant');");
$topics = job_topics();
check(count($topics) === 6, 'Unexpected topic');
foreach (['freshers-jobs-in-gurgaon'=>2,'jobs-in-gurgaon'=>3,'jobs-category-3-web-design'=>4,'jobs-fulltime'=>2,'jobs-freelance'=>2,'jobs-remote'=>2] as $key=>$expected) {
    [, $sql, $arg] = $topics[$key];
    $count = q('SELECT COUNT(*) FROM jobs j JOIN users u ON u.id=j.client_id WHERE '.active_job_sql().' AND '.$sql, [$arg])->fetchColumn();
    check((int)$count === $expected, $key);
}
echo "SEO checks passed\n";
