<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

if (is_post() && input('form') === 'run_cron') {
    verify_csrf();
    require_once __DIR__ . '/includes/alerts.php';
    $n = run_job_alerts();
    log_activity('cron', "Job alerts run manually: $n emails sent");
    flash('success', "Job alerts processed – $n email" . ($n === 1 ? '' : 's') . ' sent.');
    redirect('admin.php?tab=settings');
}
// Emails: send a test email to the logged-in admin
if (is_post() && input('form') === 'test_email') {
    verify_csrf();
    $me = current_user();
    if (send_email($me['email'], 'Test email – ' . SITE_NAME, email_layout('Test email', '<p>If you can read this, email sending works.</p>'))) {
        flash('success', 'Test email sent to ' . $me['email'] . '. Check the inbox (and spam folder).');
    } else {
        $err = q('SELECT error FROM email_log ORDER BY id DESC LIMIT 1')->fetchColumn();
        flash('error', 'Test email failed: ' . ($err ?: 'unknown error') . ' – fix the SMTP settings on the server.');
    }
    redirect('admin.php?tab=emails');
}
// Emails: resend the verification link to every member who has not verified yet
if (is_post() && input('form') === 'resend_verify_all') {
    verify_csrf();
    @set_time_limit(600);
    $users = q("SELECT id, name, email FROM users WHERE role = 'member' AND is_banned = 0 AND email_verified_at IS NULL ORDER BY id")->fetchAll();
    $sent = 0;
    $failed = 0;
    foreach ($users as $u) {
        if (send_verification_email($u)) {
            $sent++;
        } else {
            $failed++;
            // Stop at once if the very first email fails: the SMTP setup is broken, not the address.
            if ($sent === 0) {
                $err = q('SELECT error FROM email_log ORDER BY id DESC LIMIT 1')->fetchColumn();
                flash('error', 'Stopped: the first email failed (' . ($err ?: 'unknown error') . '). Fix the SMTP settings and try again.');
                redirect('admin.php?tab=emails');
            }
        }
    }
    log_activity('emails_bulk', "Verification email resent to unverified members: $sent sent, $failed failed");
    flash($failed ? 'info' : 'success', "Verification email sent to $sent member" . ($sent === 1 ? '' : 's') . ($failed ? ", $failed failed (see list below)." : '.'));
    redirect('admin.php?tab=emails');
}
// Settings save
if (is_post() && input('form') === 'settings') {
    verify_csrf();
    foreach (['approve_companies', 'approve_jobs', 'approve_profiles', 'require_email_verification', 'email_notifications', 'admin_email_alerts'] as $k) {
        q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, input($k) === '1' ? '1' : '0']);
    }
    log_activity('settings_changed', 'Approval settings updated');
    flash('success', 'Settings saved.');
    redirect('admin.php?tab=settings');
}

$tab = input('tab', 'overview');
if ($tab==='facebook') {
    require_once __DIR__.'/includes/banner/social.php';
    $fbRow=tf_fb_admin();
} elseif (in_array($tab,['instagram','linkedin'],true)) {
    require_once __DIR__.'/includes/banner/networks.php';
    $networkRow=tf_network_admin($tab);
}
$search = input('q');
$like = '%' . $search . '%';
$filter = input('status');
$page = max(1, (int)input('page', '1'));
$per = 25;
$off = ($page - 1) * $per;

$n = q("SELECT
    (SELECT COUNT(*) FROM users WHERE role='member' AND account_type='seeker') seekers,
    (SELECT COUNT(*) FROM users WHERE role='member' AND account_type='employer') employers,
    (SELECT COUNT(*) FROM companies WHERE status='approved') companies,
    (SELECT COUNT(*) FROM companies WHERE status='pending') p_companies,
    (SELECT COUNT(*) FROM jobs WHERE status='pending') p_jobs,
    (SELECT COUNT(*) FROM users WHERE profile_status='pending') p_profiles,
    (SELECT COUNT(*) FROM jobs WHERE status='open') live_jobs,
    (SELECT COUNT(*) FROM jobs) all_jobs,
    (SELECT COUNT(*) FROM proposals) applications,
    (SELECT COUNT(*) FROM proposals WHERE status='accepted') hires,
    (SELECT COUNT(*) FROM reports) reports,
    (SELECT COUNT(*) FROM contact_messages) contacts,
    (SELECT COUNT(*) FROM users WHERE is_banned=1) banned")->fetch();
$pendingAll = $n['p_companies'] + $n['p_jobs'] + $n['p_profiles'];

$menu = [
    'overview'     => ['📊', 'Overview', 0],
    'facebook'     => ['f', 'Facebook', 0],
    'instagram'    => ['IG', 'Instagram', 0],
    'linkedin'     => ['in', 'LinkedIn', 0],
    'approvals'    => ['✅', 'Approvals', $pendingAll],
    'companies'    => ['🏢', 'Companies', $n['p_companies']],
    'seekers'      => ['🎓', 'Job seekers', $n['p_profiles']],
    'employers'    => ['👔', 'Employers', 0],
    'jobs'         => ['📝', 'Jobs & projects', $n['p_jobs']],
    'applications' => ['📩', 'Applications', 0],
    'reports'      => ['🚩', 'Reports', $n['reports']],
    'contacts'     => ['✉️', 'Contact messages', $n['contacts']],
    'activity'     => ['🕒', 'Activity log', 0],
    'emails'       => ['📧', 'Emails', 0],
    'settings'     => ['⚙️', 'Settings', 0],
];
if (!isset($menu[$tab])) $tab = 'overview';

function act_btn($type, $id, $action, $label, $class = 'btn-outline', $confirm = '', $back = '')
{
    $b = $back ?: ('admin.php?' . http_build_query(array_diff_key($_GET, ['x' => 1])));
    return '<form method="post" action="admin-action.php" class="inline">' . csrf_field()
        . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . (int)$id . '">'
        . '<input type="hidden" name="back" value="' . e($b) . '">'
        . '<button name="action" value="' . e($action) . '" class="btn btn-sm ' . e($class) . '"' . ($confirm ? ' onclick="return confirm(\'' . e($confirm) . '\')"' : '') . '>' . $label . '</button></form>';
}

// Bulk bar for an approval list: "Select all" + count + approve / reject selected.
// Items join the form through bulk_check(), which uses the form="" attribute.
function bulk_bar($formId, $type, $noun)
{
    $back = 'admin.php?' . http_build_query($_GET);
    $scope = $formId === 'company-page' ? ' on this page' : '';
    return '<form method="post" action="admin-action.php" id="' . e($formId) . '" class="bulk-bar" data-noun="' . e($noun) . '">' . csrf_field()
        . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="back" value="' . e($back) . '">'
        . '<label><input type="checkbox" class="queue-check" data-bulk-all> Select all pending' . $scope . '</label>'
        . '<span aria-live="polite" data-bulk-count>0 selected</span>'
        . '<button name="action" value="approve" class="btn btn-sm" disabled>Approve selected</button>'
        . '<button name="action" value="reject" class="btn btn-sm btn-outline" disabled>Reject selected</button></form>';
}

function bulk_check($formId, $id, $label)
{
    return '<input type="checkbox" name="ids[]" value="' . (int)$id . '" form="' . e($formId) . '" class="queue-check" aria-label="Select ' . e($label) . '">';
}

function reject_form($type, $id)
{
    $b = 'admin.php?' . http_build_query($_GET);
    return '<details class="reject-box"><summary class="btn btn-sm btn-ghost">✖ Reject</summary>'
        . '<form method="post" action="admin-action.php">' . csrf_field()
        . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . (int)$id . '"><input type="hidden" name="back" value="' . e($b) . '">'
        . '<input type="text" name="note" maxlength="500" placeholder="Reason shown to the user" required>'
        . '<button name="action" value="reject" class="btn btn-sm btn-danger">Reject</button></form></details>';
}

function status_filter($opts, $current, $tab)
{
    $h = '<div class="pill-filter"><a href="?tab=' . e($tab) . '" class="' . ($current === '' ? 'on' : '') . '">All</a>';
    foreach ($opts as $k => $v) $h .= '<a href="?tab=' . e($tab) . '&status=' . e($k) . '" class="' . ($current === $k ? 'on' : '') . '">' . e($v) . '</a>';
    return $h . '</div>';
}

$pageTitle = 'Admin – ' . $menu[$tab][1];
include __DIR__ . '/includes/header.php';
?>
<div class="admin-layout">
  <aside class="admin-side">
    <div class="admin-side-head"><span>Admin Panel</span><small><?= e(current_user()['name']) ?></small></div>
    <?php foreach ($menu as $k => [$icon, $label, $count]): ?>
      <a href="?tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><span><?= $icon ?></span><?= e($label) ?><?php if ($count): ?><em><?= (int)$count ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </aside>

  <div class="admin-main">
  <?php if ($tab === 'facebook'): ?>
    <?php require __DIR__.'/includes/banner/facebook-panel.php'; ?>
  <?php elseif (in_array($tab,['instagram','linkedin'],true)): ?>
    <?php require __DIR__.'/includes/banner/network-panel.php'; ?>
  <?php elseif ($tab === 'overview'):
    $recent = q('SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 12')->fetchAll();
    $days = [];
    foreach (q("SELECT DATE(created_at) d, COUNT(*) c FROM users WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)")->fetchAll() as $r) $days[$r['d']] = (int)$r['c'];
    $jobDays = [];
    foreach (q("SELECT DATE(created_at) d, COUNT(*) c FROM jobs WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)")->fetchAll() as $r) $jobDays[$r['d']] = (int)$r['c'];
    $max = max(1, max(array_merge([0], $days, $jobDays)));
  ?>
    <h1>Dashboard overview</h1>
    <?php if ($pendingAll): ?>
      <a href="?tab=approvals" class="pending-banner">⏳ <strong><?= $pendingAll ?> item<?= $pendingAll > 1 ? 's' : '' ?> waiting for your approval</strong> – <?= (int)$n['p_companies'] ?> companies · <?= (int)$n['p_jobs'] ?> jobs · <?= (int)$n['p_profiles'] ?> profiles <span>Review now →</span></a>
    <?php endif; ?>
    <div class="kpi-grid">
      <div class="kpi"><span>Job seekers</span><strong><?= (int)$n['seekers'] ?></strong></div>
      <div class="kpi"><span>Employers</span><strong><?= (int)$n['employers'] ?></strong><small><?= (int)$n['companies'] ?> approved companies</small></div>
      <div class="kpi"><span>Live jobs</span><strong><?= (int)$n['live_jobs'] ?></strong><small><?= (int)$n['all_jobs'] ?> total posted</small></div>
      <div class="kpi"><span>Applications</span><strong><?= (int)$n['applications'] ?></strong><small><?= (int)$n['hires'] ?> hires</small></div>
      <div class="kpi kpi-warn"><span>Pending approvals</span><strong><?= $pendingAll ?></strong></div>
      <div class="kpi"><span>Open reports</span><strong><?= (int)$n['reports'] ?></strong><small><?= (int)$n['banned'] ?> suspended users</small></div>
    </div>
    <div class="grid-2 admin-grid">
      <div class="card">
        <h3>Last 14 days</h3>
        <div class="mini-chart" role="img" aria-label="New sign-ups and jobs per day over the last 14 days">
          <?php for ($i = 13; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i day")); $a = $days[$d] ?? 0; $b = $jobDays[$d] ?? 0; ?>
            <div class="mc-col" title="<?= e(date('d M', strtotime($d))) ?>: <?= $a ?> sign-ups, <?= $b ?> jobs">
              <div class="mc-bars"><span class="mc-a" style="height:<?= round($a / $max * 100) ?>%"></span><span class="mc-b" style="height:<?= round($b / $max * 100) ?>%"></span></div>
              <small><?= e(date('d', strtotime($d))) ?></small>
            </div>
          <?php endfor; ?>
        </div>
        <p class="small muted"><span class="legend legend-a"></span> Sign-ups &nbsp; <span class="legend legend-b"></span> Jobs posted</p>
      </div>
      <div class="card">
        <h3>Recent activity <a href="?tab=activity" class="small">View all →</a></h3>
        <ul class="activity">
          <?php foreach ($recent as $r): ?>
            <li><span class="act-tag act-<?= e(explode('_', $r['action'])[0]) ?>"><?= e(str_replace('_', ' ', $r['action'])) ?></span>
              <?= $r['link'] ? '<a href="' . e($r['link']) . '">' . e($r['details']) . '</a>' : e($r['details']) ?>
              <small class="muted"><?= e(time_ago($r['created_at'])) ?></small></li>
          <?php endforeach; ?>
          <?php if (!$recent): ?><li class="muted">No activity yet.</li><?php endif; ?>
        </ul>
      </div>
    </div>

  <?php elseif ($tab === 'approvals'):
    $pc = q("SELECT c.*, u.name owner, u.email owner_email FROM companies c JOIN users u ON u.id = c.user_id WHERE c.status='pending' ORDER BY c.created_at")->fetchAll();
    $pj = q("SELECT j.*, co.name company_name, cat.name cat_name FROM jobs j LEFT JOIN companies co ON co.id = j.company_id LEFT JOIN categories cat ON cat.id = j.category_id WHERE j.status='pending' ORDER BY j.created_at")->fetchAll();
    $pp = q("SELECT * FROM users WHERE profile_status='pending' ORDER BY created_at")->fetchAll();
  ?>
    <h1>Approval queue</h1>
    <p class="muted">Nothing appears on the public website until you approve it. Users are notified automatically.</p>

    <div class="card">
      <div class="card-head"><h2>🏢 Companies (<?= count($pc) ?>)</h2>
        <?php if ($pc): ?><?= bulk_bar('bulk-companies', 'company', 'companies') ?><?php endif; ?>
      </div>
      <?php if (!$pc): ?><p class="muted">No companies waiting. 🎉</p><?php endif; ?>
      <?php foreach ($pc as $c): ?>
        <div class="queue-item">
          <?= bulk_check('bulk-companies', $c['id'], $c['name']) ?>
          <?= company_logo_html($c, 48) ?>
          <div class="grow">
            <strong><?= e($c['name']) ?></strong> <span class="muted small">· <?= e($c['industry'] ?: '—') ?> · <?= e($c['location'] ?: '—') ?></span>
            <div class="small muted">Owner: <?= e($c['owner']) ?> &lt;<?= e($c['owner_email']) ?>&gt;<?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?><?= $c['registration_no'] ? ' · Reg: ' . e($c['registration_no']) : '' ?><?= $c['website'] ? ' · <a href="' . e($c['website']) . '" target="_blank" rel="noopener">website</a>' : '' ?></div>
            <?php if ($c['about']): ?><p class="small"><?= e(mb_strimwidth($c['about'], 0, 240, '…')) ?></p><?php endif; ?>
          </div>
          <div class="queue-actions">
            <?= act_btn('company', $c['id'], 'approve', '✔ Approve', '') ?>
            <a class="btn btn-sm btn-outline" href="company-edit.php?id=<?= (int)$c['id'] ?>">✎ Edit</a>
            <?= reject_form('company', $c['id']) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-head"><h2>📝 Jobs &amp; projects (<?= count($pj) ?>)</h2>
        <?php if ($pj): ?><?= bulk_bar('bulk-jobs', 'job', 'jobs') ?><?php endif; ?>
      </div>
      <?php if (!$pj): ?><p class="muted">No jobs waiting. 🎉</p><?php endif; ?>
      <?php foreach ($pj as $j): ?>
        <div class="queue-item">
          <?= bulk_check('bulk-jobs', $j['id'], $j['title']) ?>
          <div class="grow">
            <a href="job.php?id=<?= (int)$j['id'] ?>"><strong><?= e($j['title']) ?></strong></a>
            <div class="small muted"><?= e($j['company_name'] ?: '—') ?> · <?= e(label('job_kind', $j['job_kind'])) ?> · <?= e(budget_label($j)) ?> · <?= e($j['cat_name'] ?: 'Other') ?> · submitted <?= e(time_ago($j['created_at'])) ?></div>
            <p class="small"><?= e(mb_strimwidth($j['description'], 0, 240, '…')) ?></p>
          </div>
          <div class="queue-actions">
            <?= act_btn('job', $j['id'], 'approve', '✔ Approve', '') ?>
            <a class="btn btn-sm btn-outline" href="post-job.php?id=<?= (int)$j['id'] ?>">✎ Edit</a>
            <?= reject_form('job', $j['id']) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-head"><h2>🎓 Candidate profiles (<?= count($pp) ?>)</h2>
        <?php if ($pp): ?><?= bulk_bar('bulk-profiles', 'profile', 'profiles') ?><?php endif; ?>
      </div>
      <?php if (!$pp): ?><p class="muted">No profiles waiting. 🎉</p><?php endif; ?>
      <?php foreach ($pp as $u): ?>
        <div class="queue-item">
          <?= bulk_check('bulk-profiles', $u['id'], $u['name']) ?>
          <?= avatar_html($u, 48) ?>
          <div class="grow">
            <a href="profile.php?id=<?= (int)$u['id'] ?>"><strong><?= e($u['name']) ?></strong></a> <span class="muted small">· <?= e($u['headline'] ?: 'No headline') ?></span>
            <div class="small muted"><?= e($u['email']) ?> · <?= e($u['location'] ?: '—') ?> · Skills: <?= e($u['skills'] ?: '—') ?><?= $u['resume'] ? ' · <a href="resume.php?id=' . (int)$u['id'] . '" target="_blank">resume</a>' : '' ?></div>
            <?php if ($u['bio']): ?><p class="small"><?= e(mb_strimwidth($u['bio'], 0, 240, '…')) ?></p><?php endif; ?>
          </div>
          <div class="queue-actions">
            <?= act_btn('profile', $u['id'], 'approve', '✔ Approve', '') ?>
            <a class="btn btn-sm btn-outline" href="admin-user.php?id=<?= (int)$u['id'] ?>">✎ Edit</a>
            <?= reject_form('profile', $u['id']) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'companies'):
    $w = ['(c.name LIKE ? OR c.email LIKE ? OR u.email LIKE ?)']; $p = [$like, $like, $like];
    if (isset(labels()['company'][$filter])) { $w[] = 'c.status = ?'; $p[] = $filter; }
    $total = (int)q('SELECT COUNT(*) FROM companies c JOIN users u ON u.id=c.user_id WHERE ' . implode(' AND ', $w), $p)->fetchColumn();
    $page = min($page, max(1, (int)ceil($total / $per)));
    $off = ($page - 1) * $per;
    $deleting = $filter === 'rejected';
    $reviewSql = $deleting && q("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='company_reviews'")->fetchColumn()
        ? 'EXISTS(SELECT 1 FROM company_reviews cr WHERE cr.company_id=c.id)' : '0';
    $rows = q('SELECT c.*, u.name owner, u.email owner_email, u.is_banned, ' . $reviewSql . ' has_reviews, (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id) jobs
               FROM companies c JOIN users u ON u.id = c.user_id WHERE ' . implode(' AND ', $w) . " ORDER BY FIELD(c.status,'pending','rejected','approved'), c.id DESC LIMIT $per OFFSET $off", $p)->fetchAll();
  ?>
    <h1>Companies</h1>
    <?= status_filter(labels()['company'], $filter, 'companies') ?>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="companies"><input type="hidden" name="status" value="<?= e($filter) ?>"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search company or email"><button class="btn">Search</button></form>
    <?php if ($deleting && $rows): ?>
      <form class="bulk-bar" method="post" action="admin-action.php" id="delete-companies">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="company">
        <input type="hidden" name="back" value="<?= e('admin.php?' . http_build_query($_GET)) ?>">
        <input type="hidden" name="confirmed" value="">
        <label><input type="checkbox" class="queue-check" data-bulk-all> Select all eligible on this page</label>
        <span aria-live="polite" data-bulk-count>0 selected</span>
        <button name="action" value="delete_rejected" class="btn btn-sm btn-outline" disabled>Delete selected</button>
        <small style="flex-basis:100%">Only rejected companies without jobs or reviews can be deleted. Employer accounts stay active unless already suspended.</small>
      </form>
    <?php elseif (in_array('pending', array_column($rows, 'status'), true)): ?>
      <?= bulk_bar('company-page', 'company', 'companies') ?>
    <?php endif; ?>
    <div class="card table-wrap"><table class="table">
      <tr><th>Pick</th><th>Company</th><th>Owner</th><th>Jobs</th><th>Status</th><th>Contact visible</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <?php if ($deleting && $r['status'] === 'rejected'): ?>
              <?= $r['jobs'] || $r['has_reviews'] ? '<small>Protected</small>' : bulk_check('delete-companies', $r['id'], $r['name']) ?>
            <?php elseif ($r['status'] === 'pending'): ?>
              <?= bulk_check('company-page', $r['id'], $r['name']) ?>
            <?php endif; ?>
          </td>
          <td><a href="company.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['name']) ?></strong></a><div class="small muted"><?= e($r['industry'] ?: '') ?> <?= e($r['location'] ?: '') ?></div></td>
          <td><?= e($r['owner']) ?><div class="small muted"><?= e($r['owner_email']) ?></div><?= $r['is_banned'] ? '<span class="badge">suspended</span>' : '' ?></td>
          <td><?= (int)$r['jobs'] ?></td>
          <td><span class="status status-c-<?= e($r['status']) ?>"><?= e(label('company', $r['status'])) ?></span></td>
          <td class="small"><?= $r['show_email'] ? 'Email ✔' : 'Email ✖' ?> · <?= $r['show_phone'] ? 'Phone ✔' : 'Phone ✖' ?></td>
          <td class="row-actions">
            <?php if ($r['status'] !== 'approved'): ?><?= act_btn('company', $r['id'], 'approve', '✔', '') ?><?php endif; ?>
            <a class="btn btn-sm btn-outline" href="company-edit.php?id=<?= (int)$r['id'] ?>">✎</a>
            <?php if ($r['status'] !== 'rejected'): ?><?= reject_form('company', $r['id']) ?><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">No companies found.</td></tr><?php endif; ?>
    </table></div>
    <?= pagination($page, $total, $per) ?>


  <?php elseif ($tab === 'seekers' || $tab === 'employers'):
    $isSeekers = $tab === 'seekers';
    $w = ["u.role = 'member'", 'u.account_type = ?', '(u.name LIKE ? OR u.email LIKE ? OR u.skills LIKE ?)']; $p = [$isSeekers ? 'seeker' : 'employer', $like, $like, $like];
    if ($isSeekers && isset(labels()['profile'][$filter])) { $w[] = 'u.profile_status = ?'; $p[] = $filter; }
    if ($filter === 'suspended') { $w[] = 'u.is_banned = 1'; }
    $rows = q('SELECT u.*, (SELECT COUNT(*) FROM proposals p WHERE p.freelancer_id = u.id) apps, (SELECT name FROM companies c WHERE c.user_id = u.id) company
               FROM users u WHERE ' . implode(' AND ', $w) . " ORDER BY u.id DESC LIMIT $per OFFSET $off", $p)->fetchAll();
  ?>
    <h1><?= $isSeekers ? 'Job seekers / students' : 'Employers' ?></h1>
    <?= status_filter($isSeekers ? labels()['profile'] + ['suspended' => 'Suspended'] : ['suspended' => 'Suspended'], $filter, $tab) ?>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="hidden" name="status" value="<?= e($filter) ?>"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, email<?= $isSeekers ? ', skill' : '' ?>"><button class="btn">Search</button></form>
    <div class="card table-wrap"><table class="table">
      <tr><th>Name</th><th>Email / phone</th><th><?= $isSeekers ? 'Profile' : 'Company' ?></th><?php if ($isSeekers): ?><th>Applications</th><?php endif; ?><th>Joined</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><div class="cell-user"><?= avatar_html($r, 32) ?><a href="profile.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></div><?= $r['is_banned'] ? '<span class="badge">suspended</span>' : '' ?></td>
          <td class="small"><?= e($r['email']) ?><br><span class="muted"><?= e($r['phone'] ?: '') ?></span></td>
          <td><?php if ($isSeekers): ?><span class="status status-pr-<?= e($r['profile_status']) ?>"><?= e(label('profile', $r['profile_status'])) ?></span><?php else: ?><?= e($r['company'] ?: '—') ?><?php endif; ?></td>
          <?php if ($isSeekers): ?><td><?= (int)$r['apps'] ?></td><?php endif; ?>
          <td class="nowrap small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
          <td class="row-actions">
            <?php if ($isSeekers): ?>
              <?php if ($r['profile_status'] !== 'approved'): ?><?= act_btn('profile', $r['id'], 'approve', '✔', '') ?><?php endif; ?>
              <a class="btn btn-sm btn-outline" href="admin-user.php?id=<?= (int)$r['id'] ?>">✎</a>
            <?php endif; ?>
            <?= $r['is_banned'] ? act_btn('user', $r['id'], 'unban', 'Restore') : act_btn('user', $r['id'], 'ban', 'Suspend', 'btn-ghost', 'Suspend this user? They will not be able to log in.') ?>
            <?= act_btn('user', $r['id'], 'delete', '🗑', 'btn-danger', 'Delete this user and ALL their data permanently?') ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted">No users found.</td></tr><?php endif; ?>
    </table></div>

  <?php elseif ($tab === 'jobs'):
    $w = ['(j.title LIKE ? OR co.name LIKE ?)']; $p = [$like, $like];
    if (isset(labels()['status'][$filter])) { $w[] = 'j.status = ?'; $p[] = $filter; }
    $rows = q('SELECT j.*, co.name company_name, (SELECT COUNT(*) FROM proposals pr WHERE pr.job_id = j.id) apps
               FROM jobs j LEFT JOIN companies co ON co.id = j.company_id WHERE ' . implode(' AND ', $w) . " ORDER BY FIELD(j.status,'pending') DESC, j.id DESC LIMIT $per OFFSET $off", $p)->fetchAll();
  ?>
    <h1>Jobs &amp; projects</h1>
    <?= status_filter(labels()['status'], $filter, 'jobs') ?>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="jobs"><input type="hidden" name="status" value="<?= e($filter) ?>"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search job title or company"><button class="btn">Search</button></form>
    <div class="card table-wrap"><table class="table">
      <tr><th>Job</th><th>Company</th><th>Applications</th><th>Status</th><th>Posted</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><a href="job.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['title']) ?></strong></a><div class="small muted"><?= e(label('job_kind', $r['job_kind'])) ?> · <?= e(budget_label($r)) ?> · <?= (int)$r['views'] ?> views</div></td>
          <td><?= e($r['company_name'] ?: '—') ?></td>
          <td><?= (int)$r['apps'] ?></td>
          <td><span class="status status-<?= e($r['status']) ?>"><?= e(label('status', $r['status'])) ?></span></td>
          <td class="nowrap small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
          <td class="row-actions">
            <?php if (in_array($r['status'], ['pending', 'rejected'], true)): ?><?= act_btn('job', $r['id'], 'approve', '✔', '') ?><?php endif; ?>
            <a class="btn btn-sm btn-outline" href="post-job.php?id=<?= (int)$r['id'] ?>">✎</a>
            <?php if ($r['status'] !== 'rejected'): ?><?= reject_form('job', $r['id']) ?><?php endif; ?>
            <?= act_btn('job', $r['id'], 'delete', '🗑', 'btn-danger', 'Delete this job and its applications?') ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted">No jobs found.</td></tr><?php endif; ?>
    </table></div>

  <?php elseif ($tab === 'applications'):
    $w = ['(u.name LIKE ? OR j.title LIKE ? OR co.name LIKE ?)']; $p = [$like, $like, $like];
    if (isset(labels()['proposal'][$filter])) { $w[] = 'pr.status = ?'; $p[] = $filter; }
    $rows = q('SELECT pr.*, u.name seeker, j.title, j.id job_id, co.name company_name FROM proposals pr
               JOIN users u ON u.id = pr.freelancer_id JOIN jobs j ON j.id = pr.job_id LEFT JOIN companies co ON co.id = j.company_id
               WHERE ' . implode(' AND ', $w) . " ORDER BY pr.id DESC LIMIT $per OFFSET $off", $p)->fetchAll();
  ?>
    <h1>Applications</h1>
    <?= status_filter(labels()['proposal'], $filter, 'applications') ?>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="applications"><input type="hidden" name="status" value="<?= e($filter) ?>"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search candidate, job or company"><button class="btn">Search</button></form>
    <div class="card table-wrap"><table class="table">
      <tr><th>Candidate</th><th>Job</th><th>Company</th><th>Bid</th><th>Status</th><th>Date</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr><td><a href="profile.php?id=<?= (int)$r['freelancer_id'] ?>"><?= e($r['seeker']) ?></a></td>
          <td><a href="job.php?id=<?= (int)$r['job_id'] ?>#proposals"><?= e($r['title']) ?></a></td><td><?= e($r['company_name'] ?: '—') ?></td>
          <td><?= $r['bid_amount'] !== null ? money($r['bid_amount']) : '—' ?></td>
          <td><span class="status status-p-<?= e($r['status']) ?>"><?= e(label('proposal', $r['status'])) ?></span></td>
          <td class="nowrap small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted">No applications yet.</td></tr><?php endif; ?>
    </table></div>

  <?php elseif ($tab === 'reports'):
    $rows = q('SELECT r.*, u.name reporter FROM reports r JOIN users u ON u.id = r.reporter_id ORDER BY r.id DESC LIMIT 200')->fetchAll(); ?>
    <h1>Reports</h1>
    <div class="card table-wrap"><table class="table">
      <tr><th>Date</th><th>Reporter</th><th>About</th><th>Reason</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr><td class="nowrap small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= e($r['reporter']) ?></td>
          <td><?= $r['job_id'] ? '<a href="job.php?id=' . (int)$r['job_id'] . '">Job #' . (int)$r['job_id'] . '</a>' : '<a href="profile.php?id=' . (int)$r['user_id'] . '">User #' . (int)$r['user_id'] . '</a>' ?></td>
          <td><?= e($r['reason']) ?></td><td><?= act_btn('report', $r['id'], 'resolve', 'Resolve') ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="muted">No open reports. 🎉</td></tr><?php endif; ?>
    </table></div>

  <?php elseif ($tab === 'contacts'):
    $rows = q('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200')->fetchAll(); ?>
    <h1>Contact messages</h1>
    <?php foreach ($rows as $r): ?>
      <div class="card">
        <strong><?= e($r['subject']) ?></strong> — <?= e($r['name']) ?> &lt;<a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a>&gt; <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
        <p><?= nl2br(e($r['message'])) ?></p>
        <?= act_btn('contact', $r['id'], 'delete', 'Delete', 'btn-ghost') ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><div class="empty">No contact messages.</div><?php endif; ?>

  <?php elseif ($tab === 'activity'):
    $total = (int)q('SELECT COUNT(*) FROM activity_log a LEFT JOIN users u ON u.id = a.user_id WHERE a.details LIKE ? OR a.action LIKE ? OR u.name LIKE ?', [$like, $like, $like])->fetchColumn();
    $rows = q("SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id WHERE a.details LIKE ? OR a.action LIKE ? OR u.name LIKE ? ORDER BY a.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), [$like, $like, $like])->fetchAll(); ?>
    <h1>Activity log</h1>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="activity"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search activity, user or action"><button class="btn">Search</button></form>
    <div class="card table-wrap"><table class="table">
      <tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr><td class="nowrap small"><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['name'] ?: '—') ?></td>
          <td><span class="act-tag act-<?= e(explode('_', $r['action'])[0]) ?>"><?= e(str_replace('_', ' ', $r['action'])) ?></span></td>
          <td><?= $r['link'] ? '<a href="' . e($r['link']) . '">' . e($r['details']) . '</a>' : e($r['details']) ?></td><td class="small muted"><?= e($r['ip']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?= pagination($page, $total, 50) ?>

  <?php elseif ($tab === 'emails'):
    $rows = q("SELECT id, to_email, subject, status, error, created_at FROM email_log WHERE to_email LIKE ? OR subject LIKE ? ORDER BY id DESC LIMIT 100", [$like, $like])->fetchAll();
    $view = (int)input('view') ? q('SELECT * FROM email_log WHERE id = ?', [(int)input('view')])->fetch() : null; ?>
    <h1>Emails</h1>
    <p class="muted">Mode: <strong><?= e(cfg('MAIL_MODE', 'mail')) ?></strong><?= cfg('MAIL_MODE') === 'log' ? ' – emails are recorded here but not sent (local mode).' : '' ?><?= cfg('MAIL_MODE') === 'smtp' && !cfg('SMTP_USER') ? ' – ⚠ SMTP login is empty in config.php.' : '' ?></p>
    <?php $unverified = (int)q("SELECT COUNT(*) FROM users WHERE role = 'member' AND is_banned = 0 AND email_verified_at IS NULL")->fetchColumn(); ?>
    <div class="card">
      <form method="post" style="display:inline-block;margin:0 10px 8px 0"><?= csrf_field() ?><input type="hidden" name="form" value="test_email">
        <button class="btn">Send me a test email</button></form>
      <?php if ($unverified): ?>
      <form method="post" style="display:inline-block;margin:0 0 8px" onsubmit="return confirm('Send the verification email to <?= $unverified ?> unverified member(s)?')"><?= csrf_field() ?><input type="hidden" name="form" value="resend_verify_all">
        <button class="btn btn-primary">Resend verification email to all unverified (<?= $unverified ?>)</button></form>
      <?php else: ?><span class="muted small">All members have verified their email.</span><?php endif; ?>
      <p class="small muted" style="margin:4px 0 0">Send a test email first. Only when it arrives, resend to everyone.</p>
    </div>
    <?php if ($view): ?><div class="card"><p><strong><?= e($view['subject']) ?></strong> → <?= e($view['to_email']) ?></p><iframe srcdoc="<?= e($view['body']) ?>" style="width:100%;height:460px;border:1px solid var(--line);border-radius:12px"></iframe></div><?php endif; ?>
    <form class="filter-bar card" method="get"><input type="hidden" name="tab" value="emails"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search recipient or subject"><button class="btn">Search</button></form>
    <div class="card table-wrap"><table class="table">
      <tr><th>When</th><th>To</th><th>Subject</th><th>Status</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr><td class="nowrap small"><?= e(date('d M H:i', strtotime($r['created_at']))) ?></td><td class="small"><?= e($r['to_email']) ?></td>
          <td><a href="?tab=emails&amp;view=<?= (int)$r['id'] ?>"><?= e($r['subject']) ?></a><?= $r['error'] ? '<div class="small text-red">' . e($r['error']) . '</div>' : '' ?></td>
          <td><span class="status <?= $r['status'] === 'failed' ? 'status-rejected' : 'status-open' ?>"><?= e($r['status']) ?></span></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="4" class="muted">No emails yet.</td></tr><?php endif; ?>
    </table></div>

  <?php elseif ($tab === 'settings'): ?>
    <h1>Settings</h1>
    <form method="post" class="card form settings-form">
      <?= csrf_field() ?><input type="hidden" name="form" value="settings">
      <h3>Approval workflow</h3>
      <p class="small muted">When switched on, new items stay hidden from the public website until an admin approves them.</p>
      <?php foreach (['approve_companies' => ['Approve new companies', 'Employers can post jobs only after their company is approved.'],
                      'approve_jobs' => ['Approve jobs & projects', 'New and edited jobs go live only after approval.'],
                      'approve_profiles' => ['Approve candidate profiles', 'Candidate profiles appear in Find Talent only after approval.'],
                      'require_email_verification' => ['Require email verification', 'Users must click the link in their welcome email before applying, posting jobs or listing gigs.'],
                      'email_notifications' => ['Send email notifications', 'Email users about approvals, applications, shortlisting and hiring.'],
                      'admin_email_alerts' => ['Email me every update', 'Send an email for every form filled and every update on the site (sign-ups, logins, jobs, applications, approvals, backups…) to ' . cfg('ADMIN_NOTIFY_EMAIL', '(set ADMIN_NOTIFY_EMAIL in config.php)') . '. Passwords and private messages are never included.']] as $k => [$t, $d]): ?>
        <label class="switch switch-row"><input type="checkbox" name="<?= $k ?>" value="1" <?= setting($k, '1') === '1' ? 'checked' : '' ?>><span class="slider"></span>
          <span><strong><?= e($t) ?></strong><br><small class="muted"><?= e($d) ?></small></span></label>
      <?php endforeach; ?>
      <button class="btn" type="submit">Save settings</button>
    </form>
    <div class="card">
      <h3>Scheduled tasks</h3>
      <p class="small muted">Job alert emails and clean-up run daily via cron (see DEPLOY.md). You can also run them now.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="form" value="run_cron"><button class="btn btn-outline">▶ Send job alerts now</button></form>
    </div>
    <div class="card">
      <h3>Plans &amp; pricing</h3>
      <p>Everything on <?= e(SITE_NAME) ?> is free: unlimited job posts, unlimited applications and free profile views for everyone. There are no paid plans to configure.</p>
    </div>
  <?php endif; ?>
  </div>
</div>
<?php if (in_array($tab, ['companies','approvals'], true)): ?>
<style>
.bulk-bar,.bulk-bar label{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.bulk-bar{padding:12px 16px;margin:10px 0;border:1px solid #d6e4fa;background:#f2f7ff;border-radius:14px;font-size:14px}
.bulk-bar label{cursor:pointer;font-weight:650}
.bulk-bar [data-bulk-count]{color:#345789;margin-right:auto}
.bulk-bar button:disabled{opacity:.48;cursor:not-allowed;box-shadow:none}
.bulk-bar button[value=delete_rejected]{background:#b42335;color:white;border-color:#b42335}
.bulk-bar button[value=reject]{color:#ac2031;border-color:#efbcc3;background:white}
input.queue-check{width:18px;height:18px;cursor:pointer;accent-color:#1265db;flex-shrink:0}
.table tr:has(.queue-check:checked),.queue-item:has(.queue-check:checked){background:#eff6ff}
.card-head:has(.bulk-bar){flex-wrap:wrap}
</style>
<script>
document.querySelectorAll('form.bulk-bar').forEach(form => {
  const all = form.querySelector('[data-bulk-all]');
  const items = Array.from(form.elements).filter(el => el.name === 'ids[]');
  const buttons = form.querySelectorAll('button');
  function update() {
    const n = items.filter(el => el.checked).length;
    all.disabled = !items.length;
    all.checked = n > 0 && n === items.length;
    all.indeterminate = n > 0 && n < items.length;
    form.querySelector('[data-bulk-count]').textContent = n + ' of ' + items.length + ' selected';
    buttons.forEach(el => el.disabled = !n);
    return n;
  }
  all.addEventListener('change', () => {
    items.forEach(el => el.checked = all.checked);
    update();
  });
  items.forEach(el => el.addEventListener('change', update));
  form.addEventListener('submit', event => {
    const n = update();
    if (form.id === 'delete-companies') {
      const ok = n && confirm('Permanently delete ' + n + ' rejected company record(s)? Employer accounts will be kept. This cannot be undone.');
      form.elements.confirmed.value = ok ? 'yes' : '';
      if (!ok) event.preventDefault();
      return;
    }
    const verb = event.submitter?.value === 'approve' ? 'Approve' : 'Reject';
    if (!n || !event.submitter || !confirm(verb + ' selected ' + form.dataset.noun + ' (' + n + ')? Owners will be notified.')) event.preventDefault();
  });
  window.addEventListener('pageshow', update);
  update();
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
