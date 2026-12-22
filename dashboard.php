<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
if (is_admin()) redirect('admin.php');

$notes = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 6', [uid()])->fetchAll();

// ======================= EMPLOYER =======================
if (is_employer()) {
    $company = my_company();
    $jobs = q("SELECT j.*,
                 (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id AND p.status <> 'withdrawn') apps,
                 (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id AND p.status = 'pending') new_apps
               FROM jobs j WHERE j.client_id = ?
               ORDER BY FIELD(j.status,'rejected','pending','open','in_progress','closed','completed'), j.created_at DESC", [uid()])->fetchAll();
    $count = function ($st) use ($jobs) { return count(array_filter($jobs, function ($j) use ($st) { return in_array($j['status'], (array)$st, true); })); };
    $applicants = q("SELECT p.*, u.name, u.avatar, u.headline, u.resume, j.title FROM proposals p
                     JOIN jobs j ON j.id = p.job_id JOIN users u ON u.id = p.freelancer_id
                     WHERE j.client_id = ? AND p.status <> 'withdrawn' ORDER BY p.created_at DESC LIMIT 8", [uid()])->fetchAll();
    $totalApps = array_sum(array_column($jobs, 'apps'));
    $newApps = array_sum(array_column($jobs, 'new_apps'));
    $hires = (int)q("SELECT COUNT(*) FROM proposals p JOIN jobs j ON j.id = p.job_id WHERE j.client_id = ? AND p.status = 'accepted'", [uid()])->fetchColumn();
    $approved = $company && $company['status'] === 'approved';
    // Analytics: funnel per job
    $funnel = q("SELECT j.id, j.title, j.status, j.views,
                    COUNT(p.id) apps,
                    SUM(p.status IN ('shortlisted','accepted')) shortlisted,
                    SUM(p.status = 'accepted') hired
                 FROM jobs j LEFT JOIN proposals p ON p.job_id = j.id AND p.status <> 'withdrawn'
                 WHERE j.client_id = ? AND j.status NOT IN ('pending','rejected') GROUP BY j.id ORDER BY j.created_at DESC LIMIT 12", [uid()])->fetchAll();
    $totViews = array_sum(array_column($funnel, 'views'));
    $totApps = array_sum(array_column($funnel, 'apps'));
    $conv = $totViews ? round($totApps / $totViews * 100, 1) : 0;

    $pageTitle = 'Employer dashboard';
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="dash-hero">
      <div class="container dash-hero-inner">
        <?= company_logo_html($company ?: ['name' => $me['name']], 64) ?>
        <div class="grow">
          <span class="dash-role">Employer dashboard</span>
          <h1><?= e($company['name'] ?? $me['name']) ?></h1>
          <span class="status status-c-<?= e($company['status'] ?? 'pending') ?>"><?= e(label('company', $company['status'] ?? 'pending')) ?></span>
        </div>
        <div class="actions">
          <?php if ($approved): ?><a href="post-job.php" class="btn">＋ Post a job</a><?php endif; ?>
          <a href="company-edit.php" class="btn btn-glass">Company profile</a>
        </div>
      </div>
    </section>
    <section class="section section-tight">
      <div class="container">
        <?php if (!$approved): ?>
          <div class="profile-status-bar status-box-<?= e($company['status'] ?? 'pending') ?>">
            <?php if (($company['status'] ?? '') === 'rejected'): ?>
              <strong>Your company was not approved.</strong><span><?= $company['status_note'] ? 'Reason: “' . e($company['status_note']) . '”. ' : '' ?>Please <a href="company-edit.php">update your company profile</a> and save to re-submit.</span>
            <?php else: ?>
              <strong>⏳ Company verification in progress</strong><span>Complete your <a href="company-edit.php">company profile</a> (logo, about, website) to speed up approval. You can post jobs as soon as you're approved.</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="kpi-grid">
          <div class="kpi"><span>Live jobs</span><strong><?= $count('open') ?></strong></div>
          <div class="kpi kpi-warn"><span>Awaiting approval</span><strong><?= $count('pending') ?></strong><small><?= $count('rejected') ?> rejected</small></div>
          <div class="kpi"><span>Applications</span><strong><?= $totalApps ?></strong><small><?= $newApps ?> new</small></div>
          <div class="kpi"><span>Hired</span><strong><?= $hires ?></strong></div>
        </div>

        <?php if ($funnel): ?>
        <div class="card analytics">
          <div class="card-head"><h2>📊 Hiring analytics</h2><span class="muted small">Company page views: <strong><?= (int)($company['views'] ?? 0) ?></strong></span></div>
          <div class="an-kpis">
            <div><b><?= number_format($totViews) ?></b><span>Job views</span></div>
            <div><b><?= number_format($totApps) ?></b><span>Applications</span></div>
            <div><b><?= $conv ?>%</b><span>View → apply</span></div>
            <div><b><?= $totApps ? round($hires / $totApps * 100) : 0 ?>%</b><span>Apply → hire</span></div>
          </div>
          <div class="table-wrap"><table class="table an-table">
            <tr><th>Job</th><th>Views</th><th>Applicants</th><th>Shortlisted</th><th>Hired</th><th>Funnel</th></tr>
            <?php foreach ($funnel as $f): $max = max(1, (int)$f['views'], (int)$f['apps']); ?>
              <tr><td><a href="job.php?id=<?= (int)$f['id'] ?>#proposals"><?= e(mb_strimwidth($f['title'], 0, 40, '…')) ?></a></td>
                <td><?= (int)$f['views'] ?></td><td><?= (int)$f['apps'] ?></td><td><?= (int)$f['shortlisted'] ?></td><td><?= (int)$f['hired'] ?></td>
                <td class="an-bars"><i style="width:<?= round($f['views'] / $max * 100) ?>%" title="Views"></i><i style="width:<?= round($f['apps'] / $max * 100) ?>%" title="Applicants"></i><i style="width:<?= round($f['hired'] / $max * 100) ?>%" title="Hired"></i></td></tr>
            <?php endforeach; ?>
          </table></div>
          <p class="small muted"><span class="legend legend-a"></span> Views &nbsp; <span class="legend legend-b"></span> Applicants &nbsp; <span class="legend legend-c"></span> Hired</p>
        </div>
        <?php endif; ?>


        <div class="dash-grid-2">
          <div class="card">
            <div class="card-head"><h2>My jobs &amp; projects</h2><?php if ($approved): ?><a href="post-job.php" class="btn btn-sm">＋ New job</a><?php endif; ?></div>
            <?php if (!$jobs): ?><div class="empty"><?= $approved ? 'No jobs yet. <a href="post-job.php">Post your first job – it\'s free and unlimited.</a>' : 'You can post jobs once your company is approved.' ?></div><?php endif; ?>
            <div class="table-wrap"><table class="table">
              <?php foreach ($jobs as $j): ?>
                <tr>
                  <td><a href="job.php?id=<?= (int)$j['id'] ?>"><strong><?= e($j['title']) ?></strong></a>
                    <div class="small muted"><?= e(label('job_kind', $j['job_kind'])) ?> · <?= (int)$j['views'] ?> views · <?= e(time_ago($j['created_at'])) ?></div>
                    <?php if ($j['status'] === 'rejected' && $j['status_note']): ?><div class="small text-red">Reason: <?= e($j['status_note']) ?></div><?php endif; ?></td>
                  <td><span class="status status-<?= e($j['status']) ?>"><?= e(label('status', $j['status'])) ?></span></td>
                  <td class="nowrap"><a href="job.php?id=<?= (int)$j['id'] ?>#proposals"><?= (int)$j['apps'] ?> applicant<?= $j['apps'] == 1 ? '' : 's' ?></a><?php if ($j['new_apps']): ?> <span class="badge"><?= (int)$j['new_apps'] ?> new</span><?php endif; ?></td>
                  <td><a class="btn btn-sm btn-ghost" href="post-job.php?id=<?= (int)$j['id'] ?>">Edit</a></td>
                </tr>
              <?php endforeach; ?>
            </table></div>
          </div>
          <div>
            <div class="card">
              <h3>Latest applicants</h3>
              <?php if (!$applicants): ?><p class="muted small">Applicants will appear here.</p><?php endif; ?>
              <?php foreach ($applicants as $a): ?>
                <div class="mini-row">
                  <?= avatar_html($a, 36) ?>
                  <div class="grow"><a href="profile.php?id=<?= (int)$a['freelancer_id'] ?>"><strong><?= e($a['name']) ?></strong></a>
                    <div class="small muted"><?= e(mb_strimwidth($a['title'], 0, 40, '…')) ?> · <?= e(time_ago($a['created_at'])) ?></div></div>
                  <span class="status status-p-<?= e($a['status']) ?>"><?= e(label('proposal', $a['status'])) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <?php include __DIR__ . '/includes/dash-notes.php'; ?>
          </div>
        </div>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// ======================= JOB SEEKER =======================
$apps = q('SELECT p.*, j.title, j.status job_status, j.client_id, co.name company_name, co.id company_id
           FROM proposals p JOIN jobs j ON j.id = p.job_id LEFT JOIN companies co ON co.id = j.company_id
           WHERE p.freelancer_id = ? ORDER BY p.created_at DESC', [uid()])->fetchAll();
$st = array_count_values(array_column($apps, 'status'));
$saved = (int)q('SELECT COUNT(*) FROM saved_jobs WHERE user_id = ?', [uid()])->fetchColumn();
$me['experience'] = (int)q('SELECT COUNT(*) FROM experiences WHERE user_id = ?', [uid()])->fetchColumn();
$me['education'] = (int)q('SELECT COUNT(*) FROM educations WHERE user_id = ?', [uid()])->fetchColumn();
$fields = ['avatar', 'headline', 'bio', 'skills', 'experience', 'education', 'location', 'resume'];
$done = 0; foreach ($fields as $f) if (!empty($me[$f])) $done++;
$pct = (int)round($done / count($fields) * 100);

$recommended = [];
if ($skills = skills_list($me['skills'])) {
    $conds = []; $params = [];
    foreach (array_slice($skills, 0, 6) as $s) { $conds[] = '(j.skills LIKE ? OR j.title LIKE ?)'; $params[] = "%$s%"; $params[] = "%$s%"; }
    $params[] = uid();
    $recommended = q("SELECT j.*, c.name cat_name, co.name company_name, co.logo company_logo, (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
                      FROM jobs j JOIN users u ON u.id = j.client_id LEFT JOIN companies co ON co.id = j.company_id LEFT JOIN categories c ON c.id = j.category_id
                      WHERE j.status='open' AND u.is_banned = 0 AND (" . implode(' OR ', $conds) . ")
                      AND j.id NOT IN (SELECT job_id FROM proposals WHERE freelancer_id = ?)
                      ORDER BY j.created_at DESC LIMIT 4", $params)->fetchAll();
}
if (!$recommended) {
    $recommended = q("SELECT j.*, c.name cat_name, co.name company_name, co.logo company_logo, (SELECT COUNT(*) FROM proposals p WHERE p.job_id = j.id) proposals
                      FROM jobs j LEFT JOIN companies co ON co.id = j.company_id LEFT JOIN categories c ON c.id = j.category_id
                      WHERE j.status='open' ORDER BY j.created_at DESC LIMIT 4")->fetchAll();
}

$pageTitle = 'My dashboard';
include __DIR__ . '/includes/header.php';
?>
<section class="dash-hero">
  <div class="container dash-hero-inner">
    <?= avatar_html($me, 64) ?>
    <div class="grow">
      <span class="dash-role">Job seeker dashboard</span>
      <h1>Hi, <?= e(explode(' ', $me['name'])[0]) ?> 👋</h1>
      <span class="status status-pr-<?= e($me['profile_status']) ?>">Profile: <?= e(label('profile', $me['profile_status'])) ?></span>
    </div>
    <div class="actions">
      <a href="banners.php" class="btn btn-glass">Welcome banner</a>
      <a href="jobs.php" class="btn">Find jobs</a>
      <a href="profile-edit.php" class="btn btn-glass">Edit profile</a>
    </div>
  </div>
</section>
<section class="section section-tight">
  <div class="container">
    <?php require_once __DIR__.'/includes/banner/render.php'; if (banner_ready()): ?>
    <a class="card" style="display:flex;gap:20px;align-items:center;flex-wrap:wrap" href="banners.php">
      <img width="112" height="112" style="border-radius:12px" src="banners.php?thumbnail=1" alt="Private welcome banner">
      <div class="grow"><h3>Your welcome banner</h3><p class="muted">Personalize a private design and download it. Nothing is posted automatically.</p></div>
      <span class="btn btn-outline">View banner</span>
    </a>
    <?php endif; ?>
    <div class="card profile-builder-cta">
      <div class="grow">
        <h3>Your profile is <?= $pct ?>% complete</h3>
        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
        <p class="small muted">
          <?php if ($me['profile_status'] === 'draft'): ?>Complete your profile and submit it – after our team approves it, employers can find you in Find Talent.
          <?php elseif ($me['profile_status'] === 'pending'): ?>⏳ Your profile is under review. You can apply for jobs meanwhile.
          <?php elseif ($me['profile_status'] === 'approved'): ?>✔ Your profile is approved and visible to employers.
          <?php else: ?>✏️ Your profile needs changes<?= $me['profile_note'] ? ': “' . e($me['profile_note']) . '”' : '' ?>. Update and save to re-submit.<?php endif; ?>
        </p>
        <div class="chips">
          <?php foreach (['avatar' => 'Photo', 'headline' => 'Headline', 'bio' => 'Summary', 'skills' => 'Skills', 'experience' => 'Experience', 'education' => 'Education', 'location' => 'Location', 'resume' => 'Resume'] as $k => $l): ?>
            <span class="chip <?= !empty($me[$k]) ? 'chip-done' : 'chip-todo' ?>"><?= !empty($me[$k]) ? '✔' : '＋' ?> <?= e($l) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="stack-btns"><a href="profile-edit.php" class="btn btn-lg"><?= $pct < 100 ? 'Complete profile' : 'Update profile' ?></a><a href="cv-templates.php" class="btn btn-outline">📄 Download resume PDF</a></div>
    </div>

    <?php if ($pct < 60): ?>
      <a href="resume-import.php" class="import-cta">
        <span class="import-cta-ico">✨</span>
        <span class="grow"><strong>Fill your profile in 1 minute</strong><br><small>Upload your resume or LinkedIn PDF – we add your experience, education and skills automatically.</small></span>
        <span class="btn btn-sm">Import now →</span>
      </a>
    <?php endif; ?>
    <div class="kpi-grid">
      <div class="kpi"><span>Applications</span><strong><?= count($apps) ?></strong></div>
      <div class="kpi"><span>Shortlisted</span><strong><?= (int)($st['shortlisted'] ?? 0) ?></strong></div>
      <div class="kpi"><span>Hired</span><strong><?= (int)($st['accepted'] ?? 0) ?></strong></div>
      <div class="kpi"><span>Saved jobs</span><strong><a href="saved.php"><?= $saved ?></a></strong></div>
      <div class="kpi"><span>Profile views</span><strong><?= (int)$me['profile_views'] ?></strong><small>by employers &amp; visitors</small></div>
    </div>

    <div class="dash-grid-2">
      <div class="card">
        <h2>My applications</h2>
        <?php if (!$apps): ?><div class="empty">No applications yet. <a href="jobs.php">Browse jobs</a> and apply for free.</div><?php endif; ?>
        <div class="table-wrap"><table class="table">
          <?php foreach ($apps as $p): ?>
            <tr>
              <td><a href="job.php?id=<?= (int)$p['job_id'] ?>"><strong><?= e($p['title']) ?></strong></a>
                <div class="small muted"><?= $p['company_id'] ? '<a href="company.php?id=' . (int)$p['company_id'] . '">' . e($p['company_name']) . '</a>' : '' ?> · applied <?= e(time_ago($p['created_at'])) ?></div></td>
              <td><span class="status status-p-<?= e($p['status']) ?>"><?= e(label('proposal', $p['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </table></div>
      </div>
      <div>
        <?php include __DIR__ . '/includes/dash-notes.php'; ?>
      </div>
    </div>

    <?php if ($recommended): ?>
      <h2><?= $skills ? 'Recommended for your skills' : 'Latest jobs' ?></h2>
      <div class="job-grid"><?php foreach ($recommended as $job) include __DIR__ . '/includes/job-card.php'; ?></div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
