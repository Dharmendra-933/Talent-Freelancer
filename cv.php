<?php
// Generates a print-ready A4 resume from a candidate's profile in one of 4 templates.
// "Download PDF" uses the browser's Save-as-PDF, so it works on any host without extra libraries.
require_once __DIR__ . '/includes/functions.php';
$demo = !empty($_GET['demo']);
if ($demo) {
    // Public sample resume, so visitors can preview the templates before signing up
    $id = 0;
    $u = [
        'name' => 'Aarav Mehta', 'headline' => 'Frontend Developer | React & UI Design', 'email' => 'aarav.sample@example.com',
        'phone' => '+91 90000 00000', 'location' => 'Bengaluru, India', 'linkedin' => 'https://linkedin.com/in/sample-profile', 'website' => null,
        'bio' => 'Frontend developer with 2+ years of experience building fast, accessible web apps. Passionate about clean UI, performance and teamwork.',
        'skills' => 'React, JavaScript, HTML & CSS, Figma, Git, REST APIs', 'languages' => 'English, Hindi', 'availability' => '30days', 'avatar' => null,
    ];
    $exps = [
        ['title' => 'Frontend Developer', 'company' => 'Pixel Labs', 'employment_type' => 'Full-time', 'location' => 'Bengaluru', 'start_date' => '2024-07-01', 'end_date' => null, 'is_current' => 1,
         'description' => "Built a design system used across 4 products\nCut page load time by 40% with code-splitting\nMentored 2 interns"],
        ['title' => 'Web Development Intern', 'company' => 'StartupHub', 'employment_type' => 'Internship', 'location' => 'Remote', 'start_date' => '2023-12-01', 'end_date' => '2024-06-01', 'is_current' => 0,
         'description' => "Developed landing pages in React\nFixed 60+ UI bugs reported by users"],
    ];
    $edus = [
        ['institution' => 'Bangalore Institute of Technology', 'degree' => 'B.E.', 'field' => 'Computer Science', 'start_year' => 2020, 'end_year' => 2024, 'grade' => '8.6 CGPA', 'description' => ''],
    ];
} else {
    require_login();
    $id = (int)($_GET['id'] ?? uid());
    $u = q("SELECT * FROM users WHERE id = ? AND role = 'member' AND account_type = 'seeker'", [$id])->fetch();
    if (!$u || !can_view_cv($id)) {
        http_response_code(404);
        die('Resume not available.');
    }
    $exps = get_experiences($id);
    $edus = get_educations($id);
}
$templates = cv_templates();
$t = $_GET['t'] ?? 'modern';
if (!isset($templates[$t])) $t = 'modern';
$embed = !empty($_GET['embed']);
$autoPrint = !empty($_GET['print']);

$skills = skills_list($u['skills']);
$langs = array_filter(array_map('trim', explode(',', (string)$u['languages'])));
$photo = avatar_url($u);
$initials = '';
foreach (array_slice(preg_split('/\s+/', trim($u['name'])), 0, 2) as $p) $initials .= mb_strtoupper(mb_substr($p, 0, 1));

$bullets = function ($text) {
    $lines = array_values(array_filter(array_map(function ($l) { return trim(ltrim(trim($l), '•-*·')); }, preg_split('/\R/', (string)$text))));
    if (!$lines) return '';
    if (count($lines) === 1) return '<p class="desc">' . e($lines[0]) . '</p>';
    return '<ul class="desc">' . implode('', array_map(function ($l) { return '<li>' . e($l) . '</li>'; }, $lines)) . '</ul>';
};
$contact = array_filter([
    'email' => $u['email'], 'phone' => $u['phone'], 'location' => $u['location'],
    'linkedin' => $u['linkedin'] ? preg_replace('#^https?://(www\.)?#', '', $u['linkedin']) : null,
    'website' => $u['website'] ? preg_replace('#^https?://(www\.)?#', '', $u['website']) : null,
]);
$icons = ['email' => '✉', 'phone' => '☎', 'location' => '⌖', 'linkedin' => 'in', 'website' => '🔗'];

$expHtml = function ($cls = '') use ($exps, $bullets) {
    $h = '';
    foreach ($exps as $x) {
        $h .= '<div class="item ' . $cls . '"><div class="item-head"><div><div class="item-title">' . e($x['title']) . '</div>'
            . '<div class="item-sub">' . e($x['company']) . ($x['employment_type'] ? ' · ' . e($x['employment_type']) : '') . ($x['location'] ? ' · ' . e($x['location']) : '') . '</div></div>'
            . '<div class="item-date">' . e(trim(month_label($x['start_date']) . ' – ' . ($x['is_current'] ? 'Present' : month_label($x['end_date'])), ' –')) . '</div></div>'
            . $bullets($x['description']) . '</div>';
    }
    return $h;
};
$eduHtml = function ($cls = '') use ($edus, $bullets) {
    $h = '';
    foreach ($edus as $x) {
        $h .= '<div class="item ' . $cls . '"><div class="item-head"><div><div class="item-title">' . e(implode(', ', array_filter([$x['degree'], $x['field']])) ?: $x['institution']) . '</div>'
            . '<div class="item-sub">' . e($x['institution']) . ($x['grade'] ? ' · ' . e($x['grade']) : '') . '</div></div>'
            . '<div class="item-date">' . e(edu_years($x)) . '</div></div>' . $bullets($x['description']) . '</div>';
    }
    return $h;
};
$fileName = preg_replace('/[^A-Za-z0-9]+/', '_', $u['name']) . '_Resume';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fileName) ?></title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap">
<style>
  @page { size: A4; margin: 0; }
  * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  html, body { margin: 0; }
  body { background: #e9edf3; font: 10.5pt/1.5 Inter, system-ui, sans-serif; color: #1f2a37; }
  .page { width: 210mm; min-height: 297mm; margin: 24px auto; background: #fff; box-shadow: 0 20px 60px rgba(0, 0, 0, .15); overflow: hidden; position: relative; }
  .embed body, body.embed { background: #fff; }
  body.embed .page { margin: 0; box-shadow: none; }
  h1, h2, h3 { margin: 0; }
  ul.desc { margin: 4px 0 0; padding-left: 16px; }
  ul.desc li { margin: 1px 0; }
  p.desc { margin: 4px 0 0; }
  .item { margin-bottom: 12px; break-inside: avoid; }
  .item-head { display: flex; justify-content: space-between; gap: 12px; }
  .item-title { font-weight: 700; }
  .item-sub { color: #4b5563; }
  .item-date { white-space: nowrap; color: #6b7280; font-size: 9pt; }
  .empty-note { color: #9ca3af; font-style: italic; }

  /* Toolbar (screen only) */
  .toolbar { position: sticky; top: 0; z-index: 10; display: flex; gap: 10px; align-items: center; justify-content: center; flex-wrap: wrap; padding: 12px; background: #0a1630; color: #cbd5e1; font: 600 13px Inter, sans-serif; }
  .toolbar a { color: #cbd5e1; text-decoration: none; padding: 7px 12px; border-radius: 8px; }
  .toolbar a.on { background: rgba(255, 255, 255, .14); color: #fff; }
  .toolbar button { border: 0; cursor: pointer; padding: 10px 18px; border-radius: 10px; font: 700 13px Inter, sans-serif; color: #fff; background: linear-gradient(135deg, #1a73e8, #22c3ee); }
  .toolbar .hint { width: 100%; text-align: center; font-weight: 400; font-size: 12px; color: #94a3b8; }
  @media print { .toolbar { display: none !important; } body { background: #fff; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } }

  /* ---------- MODERN ---------- */
  .t-modern .page { display: grid; grid-template-columns: 74mm 1fr; }
  .t-modern .side { background: #0f1f3a; color: #cbd5e1; padding: 14mm 9mm; min-height: 297mm; }
  .t-modern .photo { width: 34mm; height: 34mm; border-radius: 50%; object-fit: cover; display: block; margin: 0 auto 6mm; border: 3px solid rgba(255, 255, 255, .15); }
  .t-modern .initials { width: 34mm; height: 34mm; border-radius: 50%; margin: 0 auto 6mm; display: flex; align-items: center; justify-content: center; font: 800 26pt Inter, sans-serif; color: #fff; background: linear-gradient(135deg, #1a73e8, #22c3ee); }
  .t-modern .side h3 { color: #fff; font: 700 9pt Inter, sans-serif; letter-spacing: .14em; text-transform: uppercase; margin: 7mm 0 3mm; padding-bottom: 2mm; border-bottom: 1px solid rgba(255, 255, 255, .15); }
  .t-modern .side .c-row { display: flex; gap: 8px; font-size: 9pt; margin-bottom: 2.4mm; word-break: break-word; }
  .t-modern .side .c-ico { width: 16px; flex-shrink: 0; color: #22c3ee; font-weight: 800; text-align: center; }
  .t-modern .skill { display: inline-block; font-size: 8.5pt; padding: 3px 9px; margin: 0 4px 5px 0; border-radius: 99px; background: rgba(34, 195, 238, .15); color: #e0f2fe; }
  .t-modern .main { padding: 14mm 12mm; }
  .t-modern .name { font: 800 24pt/1.1 Inter, sans-serif; color: #0f1f3a; }
  .t-modern .headline { color: #1a73e8; font-weight: 600; margin: 2mm 0 6mm; font-size: 11pt; }
  .t-modern .main h2 { font: 700 10pt Inter, sans-serif; color: #0f1f3a; letter-spacing: .12em; text-transform: uppercase; margin: 7mm 0 3mm; display: flex; align-items: center; gap: 8px; }
  .t-modern .main h2::after { content: ""; flex: 1; height: 2px; background: linear-gradient(90deg, #1a73e8, transparent); }
  .t-modern .item { padding-left: 12px; border-left: 2px solid #dbeafe; }

  /* ---------- CLASSIC ---------- */
  .t-classic body, body.t-classic { font-family: Inter, sans-serif; }
  .t-classic .page { padding: 18mm 20mm; }
  .t-classic header { text-align: center; padding-bottom: 5mm; border-bottom: 2px solid #111; }
  .t-classic .name { font: 700 24pt/1.1 Inter, sans-serif; letter-spacing: .04em; text-transform: uppercase; }
  .t-classic .headline { font-style: italic; color: #374151; margin: 2mm 0 3mm; }
  .t-classic .contact { font-size: 9pt; color: #374151; display: flex; justify-content: center; flex-wrap: wrap; gap: 4px 14px; }
  .t-classic h2 { font: 700 10.5pt Inter, sans-serif; text-transform: uppercase; letter-spacing: .14em; margin: 7mm 0 3mm; padding-bottom: 1.5mm; border-bottom: 1px solid #9ca3af; }
  .t-classic .skills-line { margin: 0; }
  .t-classic .item-title { font-weight: 700; }

  /* ---------- CREATIVE ---------- */
  .t-creative body, body.t-creative { font-family: Inter, sans-serif; }
  .t-creative header { position: relative; padding: 14mm 14mm 12mm; color: #fff; background: linear-gradient(120deg, #7c3aed, #1a73e8 55%, #22c3ee); display: flex; gap: 8mm; align-items: center; overflow: hidden; }
  .t-creative header::after { content: ""; position: absolute; right: -30mm; top: -30mm; width: 90mm; height: 90mm; border-radius: 50%; background: rgba(255, 255, 255, .12); }
  .t-creative .photo, .t-creative .initials { width: 32mm; height: 32mm; border-radius: 22px; object-fit: cover; border: 3px solid rgba(255, 255, 255, .5); flex-shrink: 0; }
  .t-creative .initials { display: flex; align-items: center; justify-content: center; font: 800 24pt Inter, sans-serif; background: rgba(255, 255, 255, .18); }
  .t-creative .name { font: 800 26pt/1.05 Inter, sans-serif; }
  .t-creative .headline { opacity: .92; font-size: 11.5pt; margin-top: 2mm; }
  .t-creative .contact { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 4mm; font-size: 9pt; opacity: .95; }
  .t-creative .body { display: grid; grid-template-columns: 1fr 62mm; gap: 9mm; padding: 10mm 14mm; }
  .t-creative h2 { font: 800 12pt Inter, sans-serif; color: #4c1d95; margin: 0 0 4mm; display: flex; align-items: center; gap: 8px; }
  .t-creative h2::before { content: ""; width: 14px; height: 14px; border-radius: 4px; background: linear-gradient(135deg, #7c3aed, #22c3ee); }
  .t-creative section { margin-bottom: 8mm; }
  .t-creative .aside section { background: #f5f3ff; border-radius: 14px; padding: 5mm; }
  .t-creative .skill { display: inline-block; font-size: 8.5pt; font-weight: 600; padding: 4px 10px; margin: 0 4px 6px 0; border-radius: 99px; background: #fff; color: #5b21b6; border: 1px solid #ddd6fe; }
  .t-creative .item-title { color: #111827; }

  /* ---------- MINIMAL ---------- */
  .t-minimal .page { padding: 20mm 22mm; }
  .t-minimal .name { font: 300 28pt/1.05 Inter, sans-serif; letter-spacing: -.02em; }
  .t-minimal .name b { font-weight: 800; }
  .t-minimal .headline { color: #0d9488; font-weight: 600; margin: 3mm 0 4mm; }
  .t-minimal .contact { display: flex; flex-wrap: wrap; gap: 4px 16px; font-size: 9pt; color: #6b7280; padding-bottom: 7mm; border-bottom: 1px solid #e5e7eb; }
  .t-minimal .row { display: grid; grid-template-columns: 38mm 1fr; gap: 6mm; padding: 6mm 0; border-bottom: 1px solid #f3f4f6; }
  .t-minimal .row h2 { font: 700 8.5pt Inter, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: #0d9488; padding-top: 1mm; }
  .t-minimal .skill { display: inline-block; margin: 0 12px 4px 0; font-size: 9.5pt; }
  .t-minimal .skill::before { content: "— "; color: #0d9488; }
</style>
</head>
<body class="t-<?= e($t) ?><?= $embed ? ' embed' : '' ?>">
<?php if (!$embed): ?>
  <div class="toolbar">
    <a href="<?= $demo || uid() === $id ? 'cv-templates.php' : 'profile.php?id=' . $id ?>">← Back</a>
    <?php foreach ($templates as $k => [$label]): ?><a href="?<?= $demo ? 'demo=1' : 'id=' . $id ?>&t=<?= $k ?>" class="<?= $k === $t ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    <?php if ($demo): ?><a href="register.php?type=seeker" style="background:linear-gradient(135deg,#1a73e8,#22c3ee);color:#fff;font-weight:700">Create my resume – free</a>
    <?php else: ?><button type="button" onclick="window.print()">⬇ Download PDF</button><?php endif; ?>
    <?php if ($demo): ?><div class="hint">This is a <b>sample resume</b>. Create a free profile and your own details fill these templates automatically.</div><?php else: ?>
    <div class="hint">In the print window, choose <b>“Save as PDF”</b> as the destination. Tip: turn on “Background graphics” for full colours.</div><?php endif; ?>
  </div>
<?php endif; ?>

<div class="page">
<?php if ($t === 'modern'): ?>
  <aside class="side">
    <?= $photo ? '<img class="photo" src="' . e($photo) . '" alt="">' : '<div class="initials">' . e($initials) . '</div>' ?>
    <h3>Contact</h3>
    <?php foreach ($contact as $k => $val): ?><div class="c-row"><span class="c-ico"><?= $icons[$k] ?></span><span><?= e($val) ?></span></div><?php endforeach; ?>
    <?php if ($skills): ?><h3>Skills</h3><?php foreach ($skills as $s): ?><span class="skill"><?= e($s) ?></span><?php endforeach; ?><?php endif; ?>
    <?php if ($langs): ?><h3>Languages</h3><?php foreach ($langs as $l): ?><div class="c-row"><span class="c-ico">•</span><?= e($l) ?></div><?php endforeach; ?><?php endif; ?>
    <?php if ($u['availability']): ?><h3>Availability</h3><div class="c-row"><?= e(label('availability', $u['availability'])) ?></div><?php endif; ?>
  </aside>
  <main class="main">
    <div class="name"><?= e($u['name']) ?></div>
    <div class="headline"><?= e($u['headline']) ?></div>
    <?php if ($u['bio']): ?><h2>Profile</h2><p class="desc"><?= nl2br(e($u['bio'])) ?></p><?php endif; ?>
    <h2>Experience</h2><?= $expHtml() ?: '<p class="empty-note">Add experience to your profile.</p>' ?>
    <h2>Education</h2><?= $eduHtml() ?: '<p class="empty-note">Add education to your profile.</p>' ?>
  </main>

<?php elseif ($t === 'classic'): ?>
  <header>
    <div class="name"><?= e($u['name']) ?></div>
    <?php if ($u['headline']): ?><div class="headline"><?= e($u['headline']) ?></div><?php endif; ?>
    <div class="contact"><?php foreach ($contact as $val): ?><span><?= e($val) ?></span><?php endforeach; ?></div>
  </header>
  <?php if ($u['bio']): ?><h2>Professional Summary</h2><p class="desc"><?= nl2br(e($u['bio'])) ?></p><?php endif; ?>
  <?php if ($exps): ?><h2>Experience</h2><?= $expHtml() ?><?php endif; ?>
  <?php if ($edus): ?><h2>Education</h2><?= $eduHtml() ?><?php endif; ?>
  <?php if ($skills): ?><h2>Skills</h2><p class="skills-line"><?= e(implode(' • ', $skills)) ?></p><?php endif; ?>
  <?php if ($langs): ?><h2>Languages</h2><p class="skills-line"><?= e(implode(' • ', $langs)) ?></p><?php endif; ?>

<?php elseif ($t === 'creative'): ?>
  <header>
    <?= $photo ? '<img class="photo" src="' . e($photo) . '" alt="">' : '<div class="initials">' . e($initials) . '</div>' ?>
    <div>
      <div class="name"><?= e($u['name']) ?></div>
      <?php if ($u['headline']): ?><div class="headline"><?= e($u['headline']) ?></div><?php endif; ?>
      <div class="contact"><?php foreach ($contact as $k => $val): ?><span><?= $icons[$k] ?> <?= e($val) ?></span><?php endforeach; ?></div>
    </div>
  </header>
  <div class="body">
    <div>
      <?php if ($u['bio']): ?><section><h2>About me</h2><p class="desc"><?= nl2br(e($u['bio'])) ?></p></section><?php endif; ?>
      <section><h2>Experience</h2><?= $expHtml() ?: '<p class="empty-note">Add experience to your profile.</p>' ?></section>
      <section><h2>Education</h2><?= $eduHtml() ?: '<p class="empty-note">Add education to your profile.</p>' ?></section>
    </div>
    <div class="aside">
      <?php if ($skills): ?><section><h2>Skills</h2><?php foreach ($skills as $s): ?><span class="skill"><?= e($s) ?></span><?php endforeach; ?></section><?php endif; ?>
      <?php if ($langs): ?><section><h2>Languages</h2><?php foreach ($langs as $l): ?><span class="skill"><?= e($l) ?></span><?php endforeach; ?></section><?php endif; ?>
      <?php if ($u['availability']): ?><section><h2>Available</h2><?= e(label('availability', $u['availability'])) ?></section><?php endif; ?>
    </div>
  </div>

<?php else: /* minimal */ ?>
  <?php $parts = preg_split('/\s+/', trim($u['name']), 2); ?>
  <div class="name"><?= e($parts[0]) ?> <b><?= e($parts[1] ?? '') ?></b></div>
  <?php if ($u['headline']): ?><div class="headline"><?= e($u['headline']) ?></div><?php endif; ?>
  <div class="contact"><?php foreach ($contact as $val): ?><span><?= e($val) ?></span><?php endforeach; ?></div>
  <?php if ($u['bio']): ?><div class="row"><h2>About</h2><p class="desc" style="margin:0"><?= nl2br(e($u['bio'])) ?></p></div><?php endif; ?>
  <?php if ($exps): ?><div class="row"><h2>Experience</h2><div><?= $expHtml() ?></div></div><?php endif; ?>
  <?php if ($edus): ?><div class="row"><h2>Education</h2><div><?= $eduHtml() ?></div></div><?php endif; ?>
  <?php if ($skills): ?><div class="row"><h2>Skills</h2><div><?php foreach ($skills as $s): ?><span class="skill"><?= e($s) ?></span><?php endforeach; ?></div></div><?php endif; ?>
  <?php if ($langs): ?><div class="row"><h2>Languages</h2><div><?= e(implode(', ', $langs)) ?></div></div><?php endif; ?>
<?php endif; ?>
</div>
<?php if ($autoPrint && !$embed && !$demo): ?><script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script><?php endif; ?>
</body>
</html>
