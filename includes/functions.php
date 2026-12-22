<?php
// Core helpers: database, session, security, formatting.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/lang.php';

if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// ---------- Session ----------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('tfsess');
    session_start();
}

// ---------- Database ----------
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            die(DEBUG ? 'Database error: ' . $ex->getMessage() : 'Service temporarily unavailable. Please try again shortly.');
        }
    }
    return $pdo;
}

function q($sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

// ---------- Output / requests ----------
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input($key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// ---------- CSRF ----------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        die('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

// ---------- Flash messages ----------
function flash($type, $msg)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function get_flashes()
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- Auth ----------
function current_user()
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            // single query per request
            $user = q('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null;
            if ($user && $user['is_banned']) {
                $_SESSION = [];
                $user = null;
            }
        }
    }
    return $user;
}

function uid()
{
    $u = current_user();
    return $u ? (int)$u['id'] : 0;
}

function require_login()
{
    if (!current_user()) {
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return current_user();
}

function is_admin()
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Access denied.');
    }
}

function safe_next($next)
{
    // Only allow local relative redirects.
    if ($next && preg_match('#^/[^/\\\\]#', $next)) {
        return $next;
    }
    return 'dashboard.php';
}

// ---------- Formatting ----------
function skills_list($str)
{
    $out = [];
    foreach (explode(',', (string)$str) as $s) {
        $s = trim($s);
        if ($s !== '') {
            $out[] = $s;
        }
    }
    return array_slice(array_unique($out), 0, 20);
}

function clean_skills($str)
{
    return implode(', ', skills_list($str));
}

function money($n)
{
    if ($n === null || $n === '') {
        return '';
    }
    return '$' . number_format((float)$n, ((float)$n == floor((float)$n)) ? 0 : 2);
}

function budget_label($job)
{
    $min = $job['budget_min'];
    $max = $job['budget_max'];
    $suffix = $job['budget_type'] === 'hourly' ? '/hr' : '';
    if ($min && $max) {
        return money($min) . ' – ' . money($max) . $suffix;
    }
    if (!$min && !$max) return t('Budget negotiable');
    if ($max) {
        return 'Up to ' . money($max) . $suffix;
    }
    if ($min) {
        return 'From ' . money($min) . $suffix;
    }
    return 'Budget negotiable';
}

function time_ago($datetime)
{
    $diff = time() - strtotime($datetime);
    if (current_lang() === 'hi') {
        if ($diff < 60) return 'अभी';
        foreach ([31536000 => 'साल', 2592000 => 'महीने', 604800 => 'हफ़्ते', 86400 => 'दिन', 3600 => 'घंटे', 60 => 'मिनट'] as $secs => $name) {
            if ($diff >= $secs) return floor($diff / $secs) . ' ' . $name . ' पहले';
        }
    }
    if ($diff < 60) return 'just now';
    $units = [31536000 => 'year', 2592000 => 'month', 604800 => 'week', 86400 => 'day', 3600 => 'hour', 60 => 'minute'];
    foreach ($units as $secs => $name) {
        if ($diff >= $secs) {
            $n = floor($diff / $secs);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

function avatar_url($user)
{
    if (!empty($user['avatar'])) {
        return 'uploads/avatars/' . rawurlencode($user['avatar']);
    }
    return '';
}

function avatar_html($user, $size = 48)
{
    $url = avatar_url($user);
    $s = (int)$size;
    if ($url) {
        return '<img decoding="async" class="avatar" src="' . e($url) . '" alt="' . e($user['name']) . '" width="' . $s . '" height="' . $s . '" style="width:' . $s . 'px;height:' . $s . 'px">';
    }
    $initials = '';
    foreach (array_slice(preg_split('/\s+/', trim($user['name'])), 0, 2) as $p) {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return '<span class="avatar avatar-initials" style="width:' . $s . 'px;height:' . $s . 'px;font-size:' . round($s * 0.38) . 'px">' . e($initials) . '</span>';
}

function stars($rating)
{
    $r = (int)round((float)$rating);
    return '<span class="stars" aria-label="' . e(round((float)$rating, 1)) . ' out of 5">' . str_repeat('★', $r) . '<span class="stars-off">' . str_repeat('★', 5 - $r) . '</span></span>';
}

function user_rating($userId)
{
    return q('SELECT ROUND(AVG(rating),1) avg_rating, COUNT(*) cnt FROM reviews WHERE reviewee_id = ?', [$userId])->fetch();
}

function labels()
{
    return [
        'job_kind' => ['freelance' => 'Freelance project', 'fulltime' => 'Full-time job', 'parttime' => 'Part-time job', 'contract' => 'Contract'],
        'budget_type' => ['fixed' => 'Fixed price', 'hourly' => 'Hourly'],
        'experience' => ['entry' => 'Entry level', 'intermediate' => 'Intermediate', 'expert' => 'Expert'],
        'location_type' => ['remote' => 'Remote', 'onsite' => 'On-site', 'hybrid' => 'Hybrid'],
        'status' => ['pending' => 'Pending approval', 'rejected' => 'Rejected', 'open' => 'Live', 'in_progress' => 'In progress', 'completed' => 'Completed', 'closed' => 'Closed'],
        'company' => ['pending' => 'Pending approval', 'approved' => 'Approved', 'rejected' => 'Rejected'],
        'profile' => ['draft' => 'Not submitted', 'pending' => 'Under review', 'approved' => 'Approved & visible', 'rejected' => 'Changes needed'],
        'availability' => ['immediate' => 'Immediately', '15days' => 'Within 15 days', '30days' => 'Within 30 days', '60days' => '1–2 months', 'not_looking' => 'Not actively looking'],
        'account_type' => ['seeker' => 'Job seeker / Student', 'employer' => 'Employer'],
        'company_size' => ['1-10' => '1–10 employees', '11-50' => '11–50 employees', '51-200' => '51–200 employees', '201-1000' => '201–1000 employees', '1000+' => '1000+ employees'],
        'proposal' => ['pending' => 'Pending', 'shortlisted' => 'Shortlisted', 'accepted' => 'Hired', 'rejected' => 'Not selected', 'withdrawn' => 'Withdrawn'],
    ];
}

function label($group, $key)
{
    $l = labels();
    return t($l[$group][$key] ?? $key);
}

function select_options($group, $selected = '', $withAny = false)
{
    $html = $withAny ? '<option value="">' . e(t('Any')) . '</option>' : '';
    foreach (labels()[$group] as $k => $v) {
        $html .= '<option value="' . e($k) . '"' . ($selected === $k ? ' selected' : '') . '>' . e(t($v)) . '</option>';
    }
    return $html;
}

function categories()
{
    static $cats = null;
    if ($cats === null) {
        $cats = q('SELECT * FROM categories ORDER BY id')->fetchAll();
    }
    return $cats;
}


function pagination($page, $total, $perPage)
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return '';
    $params = $_GET;
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i > 2 && $i < $pages - 1 && abs($i - $page) > 2) {
            if (abs($i - $page) === 3) $html .= '<span>…</span>';
            continue;
        }
        $params['page'] = $i;
        $html .= $i === $page
            ? '<span class="current">' . $i . '</span>'
            : '<a href="?' . e(http_build_query($params)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// Very small per-session rate limit (e.g. login attempts, messages).
function rate_limited($key, $max, $seconds)
{
    $now = time();
    $hits = array_filter($_SESSION['rl'][$key] ?? [], function ($t) use ($now, $seconds) {
        return $t > $now - $seconds;
    });
    if (count($hits) >= $max) {
        $_SESSION['rl'][$key] = $hits;
        return true;
    }
    $hits[] = $now;
    $_SESSION['rl'][$key] = $hits;
    return false;
}


// ============================================================
//  Roles, approvals, notifications, activity log
// ============================================================

// Job statuses that are visible on the public site (approved by admin)
const PUBLIC_JOB_STATUSES = "('open','in_progress','completed','closed')";

function is_employer()
{
    $u = current_user();
    return $u && $u['role'] !== 'admin' && $u['account_type'] === 'employer';
}

function is_seeker()
{
    $u = current_user();
    return $u && $u['role'] !== 'admin' && $u['account_type'] === 'seeker';
}

function my_company()
{
    static $c = false;
    if ($c === false) {
        $c = uid() ? (q('SELECT * FROM companies WHERE user_id = ?', [uid()])->fetch() ?: null) : null;
    }
    return $c;
}

function require_employer()
{
    require_login();
    if (!is_employer()) {
        flash('error', 'This area is for employer accounts only.');
        redirect('dashboard.php');
    }
    return my_company();
}

function setting($name, $default = '0')
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT name, value FROM settings')->fetchAll() as $r) {
            $cache[$r['name']] = $r['value'];
        }
    }
    return $cache[$name] ?? $default;
}

function notify($userId, $message, $link = null, $sendEmail = true)
{
    q('INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)', [(int)$userId, mb_substr($message, 0, 500), $link]);
    // Also email it (if the site and the user have email notifications switched on)
    if ($sendEmail && setting('email_notifications', '1') === '1') {
        $u = q('SELECT name, email, email_notifications, is_banned FROM users WHERE id = ?', [(int)$userId])->fetch();
        if ($u && $u['email_notifications'] && !$u['is_banned']) {
            $plain = trim(preg_replace('/^[^\p{L}\p{N}"]+/u', '', $message));
            send_email($u['email'], mb_strimwidth($plain, 0, 90, '…'), email_layout(
                'Hi ' . explode(' ', $u['name'])[0] . ',', '<p>' . e($message) . '</p>',
                $link ? 'Open ' . SITE_NAME : '', $link ? SITE_URL . '/' . ltrim($link, '/') : ''));
        }
    }
}

function notify_admins($message, $link = null, $sendEmail = true)
{
    foreach (q("SELECT id FROM users WHERE role = 'admin'")->fetchAll() as $a) {
        notify($a['id'], $message, $link, $sendEmail);
    }
}

function log_activity($action, $details = '', $link = null, $userId = null, array $fields = [])
{
    $userId = $userId ?? (uid() ?: null);
    q('INSERT INTO activity_log (user_id, action, details, link, ip) VALUES (?,?,?,?,?)', [
        $userId, $action, mb_substr((string)$details, 0, 500), $link, $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
    admin_form_alert($action, (string)$details, $link, $userId, $fields);
}

// Emails every form submission / update to the admin inbox (ADMIN_NOTIFY_EMAIL in config.php).
// Passwords and private messages are never included.
function admin_form_alert($action, $details, $link, $userId, array $fields)
{
    $to = cfg('ADMIN_NOTIFY_EMAIL', '');
    if ($to === '' || setting('admin_email_alerts', '1') !== '1') return;
    $u = $userId ? q('SELECT name, email, phone, account_type, role FROM users WHERE id = ?', [$userId])->fetch() : null;
    $rows = '';
    $add = function ($k, $v) use (&$rows) {
        if ($v === null || $v === '' || $v === []) return;
        if (is_array($v)) $v = implode(', ', $v);
        $rows .= '<tr><td style="padding:6px 10px;border-bottom:1px solid #eef2f7;color:#7184a0;white-space:nowrap;vertical-align:top">' . e($k) . '</td>'
              . '<td style="padding:6px 10px;border-bottom:1px solid #eef2f7">' . nl2br(e(mb_strimwidth((string)$v, 0, 3000, '…'))) . '</td></tr>';
    };
    $add('Activity', ucfirst(str_replace('_', ' ', $action)));
    $add('Summary', $details);
    if ($u) {
        $add('By', $u['name'] . ' <' . $u['email'] . '>');
        $add('Account', $u['role'] === 'admin' ? 'Administrator' : label('account_type', $u['account_type']));
        $add('Phone', $u['phone']);
    }
    foreach ($fields as $k => $v) {
        if (preg_match('/pass|token|csrf|secret/i', (string)$k)) continue;
        $add($k, $v);
    }
    $add('Time', date('d M Y, H:i') . ' (server time)');
    $add('IP address', $_SERVER['REMOTE_ADDR'] ?? 'cli');
    $label = ucfirst(str_replace('_', ' ', $action));
    send_email($to, '[' . SITE_NAME . '] ' . $label . ($details ? ': ' . mb_strimwidth($details, 0, 70, '…') : ''), email_layout(
        $label, '<table style="width:100%;border-collapse:collapse;font-size:14px">' . $rows . '</table>',
        $link ? 'Open in ' . SITE_NAME : '', $link ? SITE_URL . '/' . ltrim($link, '/') : ''));
}

function notif_count()
{
    if (!uid()) return 0;
    return (int)q('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [uid()])->fetchColumn();
}

function company_logo_html($company, $size = 48)
{
    $s = (int)$size;
    if (!empty($company['logo'])) {
        return '<img loading="lazy" decoding="async" class="company-logo" src="uploads/logos/' . e(rawurlencode($company['logo'])) . '" alt="' . e($company['name']) . '" style="width:' . $s . 'px;height:' . $s . 'px">';
    }
    return '<span class="company-logo company-logo-initial" style="width:' . $s . 'px;height:' . $s . 'px;font-size:' . round($s * 0.42) . 'px">' . e(mb_strtoupper(mb_substr($company['name'] ?? '?', 0, 1))) . '</span>';
}

// Save an uploaded image to uploads/<dir>/ and return the new file name (or null on error, appending to $errors)
function save_image_upload($field, $dir, $prefix, array &$errors, $maxBytes = 2097152)
{
    if (empty($_FILES[$field]['name'])) return null;
    $f = $_FILES[$field];
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
    if (!$info || !isset($allowed[$info['mime']])) { $errors[] = 'Image must be a JPG, PNG, WEBP or GIF.'; return null; }
    if ($f['size'] > $maxBytes) { $errors[] = 'Image must be under 2 MB.'; return null; }
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    $target = __DIR__ . '/../uploads/' . $dir;
    if (!is_dir($target)) @mkdir($target, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], $target . '/' . $name)) { $errors[] = 'Could not save the file. Check folder permissions.'; return null; }
    return $name;
}

function dashboard_url()
{
    return is_admin() ? 'admin.php' : 'dashboard.php';
}

// ============================================================
//  Experience & education entries (LinkedIn-style)
// ============================================================

function employment_types()
{
    return ['Full-time', 'Part-time', 'Internship', 'Freelance', 'Contract', 'Self-employed', 'Apprenticeship', 'Volunteer'];
}

function get_experiences($userId)
{
    return q('SELECT * FROM experiences WHERE user_id = ? ORDER BY is_current DESC, COALESCE(end_date, start_date) DESC, start_date DESC, sort_order', [$userId])->fetchAll();
}

function get_educations($userId)
{
    return q('SELECT * FROM educations WHERE user_id = ? ORDER BY COALESCE(end_year, start_year) DESC, sort_order', [$userId])->fetchAll();
}

function month_label($date)
{
    return $date ? date('M Y', strtotime($date)) : '';
}

function duration_label($start, $end, $current)
{
    if (!$start) return '';
    $s = new DateTime($start);
    $e = $current || !$end ? new DateTime('first day of this month') : new DateTime($end);
    $m = max(1, ($e->format('Y') - $s->format('Y')) * 12 + ($e->format('n') - $s->format('n')) + 1);
    $y = intdiv($m, 12);
    $mo = $m % 12;
    return trim(($y ? $y . ' yr' . ($y > 1 ? 's' : '') : '') . ' ' . ($mo ? $mo . ' mo' . ($mo > 1 ? 's' : '') : ''));
}

function exp_dates($x)
{
    $from = month_label($x['start_date']);
    $to = $x['is_current'] ? 'Present' : month_label($x['end_date']);
    $range = trim($from . ($from || $to ? ' – ' : '') . $to, ' –');
    $dur = duration_label($x['start_date'], $x['end_date'], $x['is_current']);
    return $range . ($dur ? ' · ' . $dur : '');
}

function edu_years($x)
{
    if ($x['start_year'] && $x['end_year']) return $x['start_year'] . ' – ' . $x['end_year'];
    return (string)($x['end_year'] ?: $x['start_year'] ?: '');
}

// Reads exp[..][..] and edu[..][..] from POST and replaces the user's entries. Returns a list of errors.
function save_entries($userId)
{
    $errors = [];
    $exps = [];
    $month = function ($v) { return preg_match('/^\d{4}-\d{2}$/', (string)$v) ? $v . '-01' : null; };
    foreach ((array)($_POST['exp'] ?? []) as $row) {
        if (!is_array($row)) continue;
        $r = array_map(function ($v) { return is_string($v) ? trim($v) : ''; }, $row);
        if (implode('', [$r['title'] ?? '', $r['company'] ?? '', $r['description'] ?? '', $r['start'] ?? '']) === '') continue; // empty card
        $x = [
            'title' => mb_substr($r['title'] ?? '', 0, 150), 'company' => mb_substr($r['company'] ?? '', 0, 150),
            'employment_type' => in_array($r['type'] ?? '', employment_types(), true) ? $r['type'] : null,
            'location' => mb_substr($r['location'] ?? '', 0, 100), 'start_date' => $month($r['start'] ?? ''),
            'is_current' => !empty($row['current']) ? 1 : 0, 'end_date' => $month($r['end'] ?? ''),
            'description' => mb_substr($r['description'] ?? '', 0, 3000),
        ];
        if ($x['is_current']) $x['end_date'] = null;
        if ($x['title'] === '' || $x['company'] === '') { $errors[] = 'Each experience needs a job title and a company name.'; continue; }
        if ($x['start_date'] && $x['end_date'] && $x['end_date'] < $x['start_date']) { $errors[] = 'Experience "' . $x['title'] . '": end date is before the start date.'; continue; }
        $exps[] = $x;
    }
    $edus = [];
    foreach ((array)($_POST['edu'] ?? []) as $row) {
        if (!is_array($row)) continue;
        $r = array_map(function ($v) { return is_string($v) ? trim($v) : ''; }, $row);
        if (implode('', [$r['institution'] ?? '', $r['degree'] ?? '', $r['field'] ?? '']) === '') continue;
        $yr = function ($v) { $v = (int)$v; return ($v >= 1950 && $v <= 2100) ? $v : null; };
        $x = [
            'institution' => mb_substr($r['institution'] ?? '', 0, 150), 'degree' => mb_substr($r['degree'] ?? '', 0, 150),
            'field' => mb_substr($r['field'] ?? '', 0, 150), 'start_year' => $yr($r['start_year'] ?? ''), 'end_year' => $yr($r['end_year'] ?? ''),
            'grade' => mb_substr($r['grade'] ?? '', 0, 50), 'description' => mb_substr($r['description'] ?? '', 0, 2000),
        ];
        if ($x['institution'] === '') { $errors[] = 'Each education entry needs a school / college / university name.'; continue; }
        if ($x['start_year'] && $x['end_year'] && $x['end_year'] < $x['start_year']) { $errors[] = 'Education "' . $x['institution'] . '": end year is before the start year.'; continue; }
        $edus[] = $x;
    }
    if (count($exps) > 30 || count($edus) > 20) $errors[] = 'Too many entries.';
    if ($errors) return $errors;

    q('DELETE FROM experiences WHERE user_id = ?', [$userId]);
    foreach ($exps as $i => $x) {
        q('INSERT INTO experiences (user_id, title, company, employment_type, location, start_date, end_date, is_current, description, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)',
          [$userId, $x['title'], $x['company'], $x['employment_type'], $x['location'] ?: null, $x['start_date'], $x['end_date'], $x['is_current'], $x['description'], $i]);
    }
    q('DELETE FROM educations WHERE user_id = ?', [$userId]);
    foreach ($edus as $i => $x) {
        q('INSERT INTO educations (user_id, institution, degree, field, start_year, end_year, grade, description, sort_order) VALUES (?,?,?,?,?,?,?,?,?)',
          [$userId, $x['institution'], $x['degree'] ?: null, $x['field'] ?: null, $x['start_year'], $x['end_year'], $x['grade'] ?: null, $x['description'], $i]);
    }
    return [];
}

// Who may open a candidate's CV (it contains phone & email)
function can_view_cv($candidateId)
{
    if (uid() === (int)$candidateId || is_admin()) return true;
    return is_employer() && (bool)q('SELECT 1 FROM proposals p JOIN jobs j ON j.id = p.job_id WHERE p.freelancer_id = ? AND j.client_id = ? LIMIT 1', [$candidateId, uid()])->fetch();
}

function cv_templates()
{
    return [
        'modern'   => ['Modern', 'Two-column with a dark sidebar – great for most roles.'],
        'classic'  => ['Classic', 'Single column, serif, ATS-friendly – ideal for corporate jobs.'],
        'creative' => ['Creative', 'Bold gradient header – for design, media & marketing.'],
        'minimal'  => ['Minimal', 'Clean and airy – lets your experience speak.'],
    ];
}




// ============================================================
//  SEO-friendly URLs:  /job/12-junior-accountant  /talent/5-priya-sharma  /company/2-sweet-bakes
// ============================================================
function slugify($text)
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$text) ?: ''), '-'));
    return substr($s, 0, 60);
}
function pretty_url($type, $id, $text = '')
{
    $slug = slugify($text);
    return $type . '/' . (int)$id . ($slug !== '' ? '-' . rtrim($slug, '-') : '');
}
function url_job($job)         { return pretty_url('job', $job['id'], $job['title'] ?? ''); }
function url_profile($id, $n)  { return pretty_url('talent', $id, $n); }
function url_company($c)       { return pretty_url('company', $c['id'], $c['name'] ?? ''); }

// Share buttons
function share_buttons($url, $text)
{
    $u = rawurlencode($url);
    $t = rawurlencode($text);
    return '<div class="share"><span class="share-label">Share</span>'
        . '<a class="sh sh-wa" target="_blank" rel="noopener" href="https://wa.me/?text=' . $t . '%20' . $u . '" title="WhatsApp">WhatsApp</a>'
        . '<a class="sh sh-li" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $u . '" title="LinkedIn">LinkedIn</a>'
        . '<a class="sh sh-x" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' . $t . '&amp;url=' . $u . '" title="X">X</a>'
        . '<a class="sh sh-fb" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '" title="Facebook">Facebook</a>'
        . '<a class="sh sh-tg" target="_blank" rel="noopener" href="https://t.me/share/url?url=' . $u . '&amp;text=' . $t . '" title="Telegram">Telegram</a>'
        . '<button type="button" class="sh sh-copy" data-copy="' . e($url) . '">🔗 Copy link</button>'
        . '</div>';
}

function portfolio_media($it)
{
    if ($it['image']) return '<div class="pf-media"><img src="uploads/portfolio/' . e(rawurlencode($it['image'])) . '" alt="' . e($it['title']) . '" loading="lazy"></div>';
    $host = $it['url'] ? preg_replace('#^www\.#', '', (string)parse_url($it['url'], PHP_URL_HOST)) : '';
    return '<div class="pf-media pf-link"><span>🔗</span><b>' . e($host ?: 'Project') . '</b></div>';
}

function job_alert_fields($job)
{
    $cat = '';
    foreach (categories() as $c) if ((int)$c['id'] === (int)($job['category_id'] ?? 0)) $cat = $c['name'];
    return ['Job title' => $job['title'], 'Category' => $cat, 'Type' => label('job_kind', $job['job_kind']), 'Budget' => budget_label($job),
            'Experience' => label('experience', $job['experience']), 'Location' => label('location_type', $job['location_type']) . ($job['location'] ? ' – ' . $job['location'] : ''),
            'Skills' => $job['skills'], 'Deadline' => $job['deadline'], 'Description' => $job['description']];
}

function company_alert_fields($d)
{
    return ['Company' => $d['name'], 'Industry' => $d['industry'], 'Size' => $d['company_size'] ? label('company_size', $d['company_size']) : '',
            'Website' => $d['website'], 'Email' => $d['email'] . ($d['show_email'] ? ' (public)' : ' (hidden)'), 'Phone' => $d['phone'] . ($d['phone'] ? ($d['show_phone'] ? ' (public)' : ' (hidden)') : ''),
            'Location' => $d['location'], 'Registration / GST' => $d['registration_no'], 'About' => $d['about']];
}


// ============================================================
//  Direct contact (no in-app chat): email, WhatsApp, phone + Google Calendar for interviews
// ============================================================
function wa_number($phone)
{
    $raw = trim((string)$phone);
    $d = preg_replace('/\D/', '', $raw);
    if ($d === '') return '';
    if ($raw[0] !== '+' && strlen($d) === 10) $d = cfg('DEFAULT_COUNTRY_CODE', '91') . $d; // local 10-digit number
    return $d;
}

function contact_buttons($email, $phone, $subject, $text)
{
    $h = '<div class="contact-btns">';
    if ($email) $h .= '<a class="cb cb-mail" href="mailto:' . e($email) . '?subject=' . rawurlencode($subject) . '&amp;body=' . rawurlencode($text) . '">✉ ' . e(t('Email')) . '</a>';
    if ($phone && ($wa = wa_number($phone))) {
        $h .= '<a class="cb cb-wa" href="https://wa.me/' . $wa . '?text=' . rawurlencode($text) . '" target="_blank" rel="noopener">💬 WhatsApp</a>';
        $h .= '<a class="cb cb-call" href="tel:+' . $wa . '">📞 ' . e(t('Call')) . '</a>';
    }
    return $h . '</div>';
}

// Opens Google Calendar with a pre-filled interview (Google adds a Meet link with one click)
function gcal_interview_url($title, $details, $guestEmail)
{
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $title, 'details' => $details, 'add' => $guestEmail,
        'dates' => gmdate('Ymd\THis\Z', strtotime('tomorrow 11:00')) . '/' . gmdate('Ymd\THis\Z', strtotime('tomorrow 11:30')),
    ]);
}

// Shown on job pages: the platform only lists; users deal with each other directly.
function platform_disclaimer()
{
    return '<div class="disclaimer small">ℹ️ ' . e(t(SITE_NAME . ' is only a listing platform. Contact, interviews, contracts and payments happen directly between users – please check details yourself and never pay anyone to get a job.')) . ' <a href="terms.php">' . e(t('Terms')) . '</a></div>';
}

function analytics_measurement_id()
{
    $default = SITE_URL === 'https://talentfreelancer.com' ? 'G-KNL1L0HNCW' : '';
    return setting('ga4_id', $default);
}
