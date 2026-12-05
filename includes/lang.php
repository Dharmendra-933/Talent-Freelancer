<?php
// Language: English (default) or Hindi. Switch with ?lang=hi / ?lang=en (remembered in a cookie).
function current_lang()
{
    static $lang = null;
    if ($lang !== null) return $lang;
    $want = $_GET['lang'] ?? null;
    if (in_array($want, ['en', 'hi'], true)) {
        setcookie('tf_lang', $want, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        $_COOKIE['tf_lang'] = $want;
        if (!empty($_SESSION['uid'])) q('UPDATE users SET lang = ? WHERE id = ?', [$want, $_SESSION['uid']]);
    }
    $lang = in_array($_COOKIE['tf_lang'] ?? '', ['en', 'hi'], true) ? $_COOKIE['tf_lang'] : 'en';
    return $lang;
}

function t($en)
{
    static $hi = null;
    if (current_lang() !== 'hi') return $en;
    if ($hi === null) $hi = require __DIR__ . '/lang-hi.php';
    return $hi[$en] ?? $en;
}

function lang_switch_url($to)
{
    $q = $_GET;
    $q['lang'] = $to;
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($q);
}
