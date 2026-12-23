<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/job-seo.php';
$id = (int)($_GET['id'] ?? $_POST['job_id'] ?? 0);
$job = q('SELECT j.*, c.name cat_name, u.name client_name, u.avatar client_avatar, u.created_at client_since, u.location client_location, u.is_banned client_banned,
                 co.id co_id, co.email company_email, co.phone company_phone, co.show_email, co.show_phone, co.name company_name, co.logo company_logo, co.industry company_industry, co.location company_location, co.created_at company_since, co.website company_website
          FROM jobs j JOIN users u ON u.id = j.client_id LEFT JOIN companies co ON co.id = j.company_id
          LEFT JOIN categories c ON c.id = j.category_id WHERE j.id = ?', [$id])->fetch();
$isOwnerEarly = $job && (int)$job['client_id'] === uid();
$notPublic = $job && in_array($job['status'], ['pending', 'rejected'], true);

if (!$job || ($job['client_banned'] && !is_admin()) || ($notPublic && !$isOwnerEarly && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Job not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="empty">This job no longer exists. <a href="jobs.php">Browse other jobs</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$accepting = $job['status'] === 'open' && !$job['client_banned']
    && (!$job['deadline'] || $job['deadline'] >= gmdate('Y-m-d'));
$noIndex = !$accepting;
$me = current_user();
$isOwner = $me && (int)$me['id'] === (int)$job['client_id'];
$errors = [];

// ----- Apply -----
if (is_post() && input('action') === 'apply') {
    require_login();
    verify_csrf();
    if (!is_seeker()) { flash('error', 'Only job seeker accounts can apply for jobs.'); redirect('job.php?id=' . $id); }
    require_verified('job.php?id=' . $id);
    $cover = mb_substr(input('cover_letter'), 0, 8000);
    $bid = input('bid_amount') === '' ? null : max(0, (float)input('bid_amount'));
    $days = input('delivery_days') === '' ? null : max(1, min(3650, (int)input('delivery_days')));
    if (!is_seeker()) $errors[] = 'Only job seeker accounts can apply for jobs.';
    if (!$accepting) $errors[] = 'This job is no longer accepting applications.';
    if (mb_strlen($cover) < 30) $errors[] = 'Please write a cover letter of at least 30 characters.';
    if (!$errors && q('SELECT id FROM proposals WHERE job_id = ? AND freelancer_id = ?', [$id, uid()])->fetch()) $errors[] = 'You have already applied to this job.';
    // When the apply form is not shown (wrong account type, already applied, job closed) show the reason as a message
    if ($errors && (!is_seeker() || !$accepting || q('SELECT 1 FROM proposals WHERE job_id = ? AND freelancer_id = ?', [$id, uid()])->fetch())) {
        foreach ($errors as $er) flash('error', $er);
        redirect('job.php?id=' . $id);
    }
    if (!$errors) {
        q('INSERT INTO proposals (job_id, freelancer_id, cover_letter, bid_amount, delivery_days) VALUES (?,?,?,?,?)', [$id, uid(), $cover, $bid, $days]);
        notify($job['client_id'], '📩 ' . current_user()['name'] . ' applied for "' . $job['title'] . '"', 'job.php?id=' . $id . '#proposals');
        log_activity('applied', current_user()['name'] . ' applied for: ' . $job['title'], 'job.php?id=' . $id, null,
            ['Job' => $job['title'], 'Company' => $job['company_name'], 'Bid' => $bid !== null ? money($bid) : '', 'Delivery (days)' => $days, 'Cover letter' => $cover]);
        flash('success', 'Application sent! The client has been notified.');
        redirect('job.php?id=' . $id);
    }
}

// Count a view once per session
if (!$isOwner && empty($_SESSION['viewed'][$id])) {
    $_SESSION['viewed'][$id] = 1;
    q('UPDATE jobs SET views = views + 1 WHERE id = ?', [$id]);
}

$myProposal = $me ? q('SELECT * FROM proposals WHERE job_id = ? AND freelancer_id = ?', [$id, uid()])->fetch() : null;
$proposalCount = (int)q('SELECT COUNT(*) FROM proposals WHERE job_id = ?', [$id])->fetchColumn();
$saved = $me ? (bool)q('SELECT 1 FROM saved_jobs WHERE user_id = ? AND job_id = ?', [uid(), $id])->fetch() : false;
$clientRating = user_rating($job['client_id']);
$clientJobs = (int)q('SELECT COUNT(*) FROM jobs WHERE client_id = ?', [$job['client_id']])->fetchColumn();

$proposals = [];
if ($isOwner || is_admin()) {
    $proposals = q("SELECT p.*, u.name, u.avatar, u.headline, u.hourly_rate, u.location, u.email cand_email, u.phone cand_phone,
                      (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.reviewee_id = u.id) avg_rating
                    FROM proposals p JOIN users u ON u.id = p.freelancer_id
                    WHERE p.job_id = ? AND p.status <> 'withdrawn'
                    ORDER BY FIELD(p.status,'accepted','shortlisted','pending','rejected'), p.created_at", [$id])->fetchAll();
}

// Review options once the job is completed
$reviewTargets = [];
if ($me && $job['status'] === 'completed') {
    if ($isOwner) {
        $targets = q("SELECT u.id, u.name FROM proposals p JOIN users u ON u.id = p.freelancer_id WHERE p.job_id = ? AND p.status = 'accepted'", [$id])->fetchAll();
    } elseif ($myProposal && $myProposal['status'] === 'accepted') {
        $targets = [['id' => $job['client_id'], 'name' => $job['client_name']]];
    } else {
        $targets = [];
    }
    foreach ($targets as $t) {
        if (!q('SELECT 1 FROM reviews WHERE job_id = ? AND reviewer_id = ? AND reviewee_id = ?', [$id, uid(), $t['id']])->fetch()) {
            $reviewTargets[] = $t;
        }
    }
}

$loc = trim((string)$job['location']);
$city = trim(explode(',', $loc)[0]);
$place = $job['location_type'] === 'remote' ? 'Remote' : $city;
$pageTitle = $job['title'] . ($place ? ' - '.$place : '') . ($job['company_name'] ? ' | '.$job['company_name'] : '');
$pageDesc = mb_strimwidth(preg_replace('/\s+/u', ' ', $job['description']), 0, 155, '...');
$canonical = url_job($job);
$headExtra = job_breadcrumbs($job['title'], $canonical);

if ($accepting) {
    [$parts,$country] = job_address_parts($loc);
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'JobPosting',
        'title' => $job['title'],
        'description' => nl2br(e($job['description'])) . ($job['skills'] ? '<p>Skills: ' . e($job['skills']) . '</p>' : ''),
        'identifier' => ['@type' => 'PropertyValue', 'name' => SITE_NAME, 'value' => (string)$job['id']],
        'datePosted' => date('Y-m-d', strtotime($job['created_at'])),
        'employmentType' => ['freelance' => 'CONTRACTOR', 'fulltime' => 'FULL_TIME', 'parttime' => 'PART_TIME', 'contract' => 'CONTRACTOR'][$job['job_kind']] ?? 'OTHER',
        'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $job['company_name'] ?: $job['client_name'],
            'sameAs' => $job['company_website'] ?: null, 'logo' => $job['company_logo'] ? SITE_URL . '/uploads/logos/' . $job['company_logo'] : null]),
        'url' => SITE_URL . '/' . url_job($job),
    ];
    if ($job['deadline']) $ld['validThrough'] = $job['deadline'].'T23:59:59Z';
    if ($job['location_type'] === 'remote') {
        $ld['jobLocationType'] = 'TELECOMMUTE';
        $ld['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => $country];
    } else {
        $ld['jobLocation'] = ['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $parts[0] ?? null,
            'addressRegion' => count($parts) > 2 || !$country ? $parts[1] : null, 'addressCountry' => $country])];
    }
    $unit = $job['budget_type'] === 'hourly' ? 'HOUR' : (in_array($job['job_kind'], ['fulltime', 'parttime'], true) ? 'MONTH' : null);
    $salary = salary_from_description($job['description']);
    if (!$job['budget_min'] && !$job['budget_max'] && $salary) {
        $ld['baseSalary'] = $salary;
    } elseif ($unit && ($job['budget_min'] || $job['budget_max'])) {
        $ld['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => 'USD', 'value' => array_filter(['@type' => 'QuantitativeValue',
            'minValue' => $job['budget_min'] ? (float)$job['budget_min'] : null, 'maxValue' => $job['budget_max'] ? (float)$job['budget_max'] : null, 'unitText' => $unit])];
    }
    if ($country && ($job['location_type'] === 'remote' || count($parts) > 1)) $headExtra .= '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <nav class="container" aria-label="Breadcrumb"><a href="./">Home</a> / <a href="jobs.php">Jobs</a> / <?= e($job['title']) ?></nav>
  <div class="container m-only m-job-links"><a href="jobs.php">&larr; <?= e(t('All jobs')) ?></a><?php if ($accepting && !$isOwner && !$myProposal && (!$me || is_seeker())): ?><a class="btn btn-sm" href="<?= e(url_job($job)) ?>#apply"><?= e(t('Apply now')) ?></a><?php endif; ?></div>
  <div class="container job-layout">
    <div>
      <?php if ($notPublic): ?>
        <div class="profile-status-bar status-box-<?= e($job['status']) ?>">
          <strong><?= $job['status'] === 'pending' ? '⏳ Waiting for admin approval' : '❌ Not approved' ?></strong>
          <span><?= $job['status'] === 'pending' ? 'This job is not visible on the website yet. It will go live once our team approves it.' : 'Please edit the job and save to re-submit.' . ($job['status_note'] ? ' Reviewer note: “' . e($job['status_note']) . '”' : '') ?></span>
        </div>
      <?php endif; ?>
      <?php if (is_admin()): ?>
        <form method="post" action="admin-action.php" class="card admin-bar">
          <?= csrf_field() ?><input type="hidden" name="type" value="job"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="job.php?id=<?= $id ?>">
          <strong>Admin:</strong>
          <?php if ($job['status'] !== 'open'): ?><button name="action" value="approve" class="btn btn-sm">✔ Approve &amp; publish</button><?php endif; ?>
          <input type="text" name="note" placeholder="Reason (for rejection)" maxlength="500">
          <button name="action" value="reject" class="btn btn-sm btn-danger">✖ Reject</button>
          <a class="btn btn-sm btn-outline" href="post-job.php?id=<?= $id ?>">✎ Edit</a>
        </form>
      <?php endif; ?>
      <div class="card">
        <div class="job-card-top">
          <span class="tag tag-<?= e($job['job_kind']) ?>"><?= e(label('job_kind', $job['job_kind'])) ?></span>
          <span class="status status-<?= e($job['status']) ?>"><?= e(label('status', $job['status'])) ?></span>
        </div>
        <h1><?= e($job['title']) ?></h1>
        <p class="muted small">Posted <?= e(time_ago($job['created_at'])) ?> in <a href="jobs.php?category=<?= (int)$job['category_id'] ?>"><?= e($job['cat_name'] ?? 'Other') ?></a> · <?= (int)$job['views'] ?> views · <?= $proposalCount ?> proposals</p>
        <?php [$mobileLabel,$mobileValue,$mobileUnit]=mobile_pay($job); ?>
        <div class="job-facts">
          <div class="m-only m-fact"><span><?= e(t($mobileLabel)) ?></span><strong><?= e($mobileValue) ?></strong><small><?= e($mobileUnit?'per '.$mobileUnit:label('budget_type',$job['budget_type'])) ?></small></div>
          <div class="desktop-fact"><span><?= e(t('Budget')) ?></span><strong><?= e(budget_label($job)) ?></strong><small><?= e(label('budget_type', $job['budget_type'])) ?></small></div>
          <div><span><?= e(t('Experience')) ?></span><strong><?= e(label('experience', $job['experience'])) ?></strong></div>
          <div><span><?= e(t('Location')) ?></span><strong><?= e(label('location_type', $job['location_type'])) ?></strong><?php if ($job['location']): ?><small><?= e($job['location']) ?></small><?php endif; ?></div>
          <?php if ($job['deadline']): ?><div><span>Apply by</span><strong><?= e(date('d M Y', strtotime($job['deadline']))) ?></strong></div><?php endif; ?>
        </div>
        <div class="prose"><?= nl2br(e($job['description'])) ?></div>
        <?php if ($skills = skills_list($job['skills'])): ?>
          <h3><?= e(t('Skills required')) ?></h3>
          <div class="chips"><?php foreach ($skills as $s): ?><a class="chip" href="jobs.php?q=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
      </div>

      <?php foreach ($reviewTargets as $t): ?>
        <form method="post" action="review.php" class="card form">
          <?= csrf_field() ?>
          <input type="hidden" name="job_id" value="<?= $id ?>"><input type="hidden" name="reviewee_id" value="<?= (int)$t['id'] ?>">
          <h3>Leave a review for <?= e($t['name']) ?></h3>
          <div class="rating-input">
            <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="r<?= $t['id'] . $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="r<?= $t['id'] . $i ?>">★</label><?php endfor; ?>
          </div>
          <textarea name="comment" rows="3" maxlength="2000" placeholder="How was it working together?"></textarea>
          <button class="btn" type="submit">Submit review</button>
        </form>
      <?php endforeach; ?>

      <?php if ($isOwner || is_admin()): ?>
        <div class="card" id="proposals">
          <h2>Proposals (<?= count($proposals) ?>)</h2>
          <?php if (!$proposals): ?><p class="muted">No applications yet. Share your job link to get more applicants.</p><?php endif; ?>
          <?php foreach ($proposals as $p): ?>
            <div class="proposal">
              <div class="proposal-head">
                <?= avatar_html($p, 48) ?>
                <div class="grow">
                  <a href="profile.php?id=<?= (int)$p['freelancer_id'] ?>"><strong><?= e($p['name']) ?></strong></a>
                  <?php if ($p['avg_rating']): ?><?= stars($p['avg_rating']) ?><?php endif; ?>
                  <div class="muted small"><?= e($p['headline']) ?><?= $p['location'] ? ' · ' . e($p['location']) : '' ?></div>
                </div>
                <span class="status status-p-<?= e($p['status']) ?>"><?= e(label('proposal', $p['status'])) ?></span>
              </div>
              <p class="small"><strong>Bid:</strong> <?= $p['bid_amount'] !== null ? money($p['bid_amount']) : '—' ?> &nbsp; <strong>Delivery:</strong> <?= $p['delivery_days'] ? (int)$p['delivery_days'] . ' days' : '—' ?> &nbsp; <span class="muted"><?= e(time_ago($p['created_at'])) ?></span></p>
              <div class="prose small"><?= nl2br(e($p['cover_letter'])) ?></div>
              <?php if ($isOwner): ?><?= contact_buttons($p['cand_email'], $p['cand_phone'], 'Your application for ' . $job['title'], 'Hi ' . explode(' ', $p['name'])[0] . ', thank you for applying for "' . $job['title'] . '" on ' . SITE_NAME . '. ') ?><?php endif; ?>
              <div class="actions">
                <a class="btn btn-sm btn-outline" href="profile.php?id=<?= (int)$p['freelancer_id'] ?>">Profile</a>
                <a class="btn btn-sm btn-outline" href="cv.php?id=<?= (int)$p['freelancer_id'] ?>" target="_blank">📄 CV</a>
                <?php if ($isOwner && !in_array($p['status'], ['rejected', 'withdrawn'], true)): ?>
                  <a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="<?= e(gcal_interview_url('Interview: ' . $job['title'] . ' – ' . $p['name'], 'Interview for "' . $job['title'] . '" (' . SITE_NAME . ')' . "\n" . SITE_URL . '/' . url_profile($p['freelancer_id'], $p['name']), $p['cand_email'])) ?>">📅 <?= e(t('Schedule on Google Calendar')) ?></a>
                <?php endif; ?>
                <?php if ($isOwner && in_array($p['status'], ['pending', 'shortlisted'], true) && in_array($job['status'], ['open', 'in_progress'], true)): ?>
                  <form method="post" action="proposal-action.php"><?= csrf_field() ?><input type="hidden" name="proposal_id" value="<?= (int)$p['id'] ?>">
                    <?php if ($p['status'] === 'pending'): ?><button name="action" value="shortlist" class="btn btn-sm btn-outline">Shortlist</button><?php endif; ?>
                    <button name="action" value="accept" class="btn btn-sm" onclick="return confirm('Hire <?= e(addslashes($p['name'])) ?> for this job?')">Hire</button>
                    <button name="action" value="reject" class="btn btn-sm btn-ghost">Decline</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <aside>
      <?php if ($isOwner || is_admin()): ?>
        <div class="card">
          <h3>Manage job</h3>
          <?php if ($isOwner && $accepting && is_employer()): ?>
            <a class="btn btn-block" href="banners.php?job=<?= (int)$id ?>">Private job alert banner</a>
          <?php endif; ?>
          <a class="btn btn-block btn-outline" href="post-job.php?id=<?= $id ?>">Edit job</a>
          <form method="post" action="proposal-action.php" class="stack"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= $id ?>">
 <?php if ($job['status'] === 'open'): ?><button name="action" value="close" class="btn btn-block btn-ghost">Close applications</button><?php endif; ?>
            <?php if (in_array($job['status'], ['closed'], true)): ?><button name="action" value="reopen" class="btn btn-block btn-ghost">Reopen job</button><?php endif; ?>
            <?php if (in_array($job['status'], ['open', 'in_progress'], true)): ?><button name="action" value="complete" class="btn btn-block" onclick="return confirm('Mark this job as completed? Both sides can then leave reviews.')">Mark as completed</button><?php endif; ?>
            <button name="action" value="delete" class="btn btn-block btn-danger" onclick="return confirm('Delete this job and all its proposals?')">Delete job</button>
          </form>
        </div>
      <?php elseif ($myProposal): ?>
        <div class="card">
          <h3>Your application</h3>
          <p>Status: <span class="status status-p-<?= e($myProposal['status']) ?>"><?= e(label('proposal', $myProposal['status'])) ?></span></p>
          <p class="small muted">Sent <?= e(time_ago($myProposal['created_at'])) ?><?= $myProposal['bid_amount'] !== null ? ' · Bid ' . money($myProposal['bid_amount']) : '' ?></p>
          <?php $ce = $job['show_email'] ? $job['company_email'] : ''; $cp = $job['show_phone'] ? $job['company_phone'] : ''; ?>
          <?php if ($ce || $cp): ?><?= contact_buttons($ce, $cp, 'My application for ' . $job['title'], 'Hello, I applied for "' . $job['title'] . '" on ' . SITE_NAME . '. ') ?>
          <?php else: ?><p class="small muted"><?= e(t('The employer will contact you directly by email or phone if you are shortlisted.')) ?></p><?php endif; ?>
          <?php if (in_array($myProposal['status'], ['pending', 'shortlisted'], true)): ?>
            <form method="post" action="proposal-action.php" class="stack" onsubmit="return confirm('Withdraw your application?')"><?= csrf_field() ?>
              <input type="hidden" name="proposal_id" value="<?= (int)$myProposal['id'] ?>"><button name="action" value="withdraw" class="btn btn-block btn-ghost">Withdraw</button></form>
          <?php endif; ?>
        </div>
      <?php elseif ($accepting): ?>
        <div class="card" id="apply">
          <h3><?= e(t('Apply for this job')) ?></h3>
          <?php if (!$me): ?>
            <p class="small muted">Free to apply – no credits or connects needed.</p>
            <a class="btn btn-block" href="login.php?next=<?= urlencode('/job.php?id=' . $id . '#apply') ?>"><?= e(t('Log in to apply')) ?></a>
            <a class="btn btn-block btn-outline" href="register.php?type=seeker"><?= e(t('Create free profile')) ?></a>
          <?php elseif (!is_seeker()): ?>
            <p class="small muted">Applications are open to job seeker accounts.</p>
          <?php else: ?>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" class="form">
              <?= csrf_field() ?><input type="hidden" name="action" value="apply"><input type="hidden" name="job_id" value="<?= $id ?>">
              <label>Cover letter<textarea name="cover_letter" rows="7" required maxlength="8000" placeholder="Why are you a great fit? Mention similar work you've done."><?= e(input('cover_letter')) ?></textarea></label>
              <div class="grid-2">
                <label>Your bid (USD<?= $job['budget_type'] === 'hourly' ? '/hr' : '' ?>)<input type="number" name="bid_amount" min="0" step="0.01" value="<?= e(input('bid_amount')) ?>"></label>
                <label>Delivery (days)<input type="number" name="delivery_days" min="1" max="3650" value="<?= e(input('delivery_days')) ?>"></label>
              </div>
              <button class="btn btn-block" type="submit"><?= e(t('Send application')) ?></button>
              <p class="small muted center">100% free. You keep all your earnings.</p>
            </form>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="card"><p class="muted">This job is no longer accepting applications.</p><a href="jobs.php" class="btn btn-block btn-outline">Find similar jobs</a></div>
      <?php endif; ?>

      <div class="card">
        <h3><?= e(t('About the company')) ?></h3>
        <div class="proposal-head">
          <?= company_logo_html(['name' => $job['company_name'] ?: $job['client_name'], 'logo' => $job['company_logo']], 44) ?>
          <div><a href="<?= $job['co_id'] ? e(url_company(['id'=>$job['co_id'], 'name'=>$job['company_name']])) : 'profile.php?id=' . (int)$job['client_id'] ?>"><strong><?= e($job['company_name'] ?: $job['client_name']) ?></strong></a> <span class="verified small">✔</span>
            <?php if ($clientRating['cnt']): ?><br><?= stars($clientRating['avg_rating']) ?> <span class="small muted">(<?= (int)$clientRating['cnt'] ?>)</span><?php endif; ?></div>
        </div>
        <ul class="facts">
          <?php if ($job['company_industry']): ?><li><span>Industry</span><strong><?= e($job['company_industry']) ?></strong></li><?php endif; ?>
          <?php if ($job['company_location'] ?: $job['client_location']): ?><li><span><?= e(t('Location')) ?></span><strong><?= e($job['company_location'] ?: $job['client_location']) ?></strong></li><?php endif; ?>
          <li><span><?= e(t('Jobs posted')) ?></span><strong><?= $clientJobs ?></strong></li>
          <li><span>Member since</span><strong><?= e(date('M Y', strtotime($job['client_since']))) ?></strong></li>
        </ul>
      </div>

      <?php if ($me && !$isOwner && !$notPublic && !is_admin()): ?>
        <div class="card">
          <form method="post" action="saved.php"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= $id ?>">
            <button class="btn btn-block btn-ghost" type="submit"><?= $saved ? '★ Saved – remove' : '☆ Save job' ?></button></form>
          <details class="report">
            <summary class="small muted">Report this job</summary>
            <form method="post" action="report.php"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= $id ?>">
              <textarea name="reason" rows="2" required maxlength="500" placeholder="Scam, asks for payment, spam…"></textarea>
              <button class="btn btn-sm btn-outline" type="submit">Send report</button></form>
          </details>
        </div>
      <?php endif; ?>
      <?php if ($job['status'] === 'open'): ?><div class="card"><?= share_buttons(SITE_URL . '/' . url_job($job), $job['title'] . ' – apply free on ' . SITE_NAME) ?></div><?php endif; ?>
      <?= platform_disclaimer() ?>
      <div class="card safety-note small">
        <strong>Stay safe:</strong> Never pay to get a job. Talent Freelancer will never ask for fees. <a href="safety.php"><?= e(t('Safety tips')) ?></a>
      </div>
    </aside>
  </div>
</section>
<?php if ($accepting): ?>
<section class="container section" style="display:grid;gap:18px">
  <?php related_openings('j.id <> ? AND j.category_id = ?', [$id, $job['category_id']]); ?>
  <?php require_once __DIR__.'/includes/guides.php';
  $matches = [];
  foreach (career_guides() as $guideSlug=>$article) {
      if (mb_stripos($job['title'], $article['keyword']) !== false) $matches[$guideSlug] = $article['title'];
  } ?>
  <?php if ($matches): ?>
    <section class="card" style="margin:0">
      <h2>Prepare for this role</h2>
      <?php foreach (array_slice($matches,0,3,true) as $guideSlug=>$guideTitle): ?>
        <p><a href="guides.php?article=<?= e($guideSlug) ?>"><?= e($guideTitle) ?></a></p>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  <a href="guides.php">Career guides and interview preparation</a>
</section>
<?php endif; include __DIR__ . '/includes/footer.php'; ?>
