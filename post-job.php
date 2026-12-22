<?php
require_once __DIR__ . '/includes/functions.php';

if (!current_user()) {
    flash('info', 'Register your company (free) or log in as an employer to post jobs.');
    redirect('register.php?type=employer');
}

$editId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$job = [
    'title' => '', 'description' => '', 'skills' => '', 'category_id' => '', 'job_kind' => 'freelance',
    'budget_type' => 'fixed', 'budget_min' => '', 'budget_max' => '', 'experience' => 'intermediate',
    'location_type' => 'remote', 'location' => '', 'deadline' => '', 'status' => 'pending',
];

if ($editId) {
    $existing = q('SELECT * FROM jobs WHERE id = ?', [$editId])->fetch();
    if (!$existing || ((int)$existing['client_id'] !== uid() && !is_admin())) {
        http_response_code(403);
        die('You cannot edit this job.');
    }
    $job = $existing;
} else {
    $company = require_employer();
    require_verified();
    if (!$company || $company['status'] !== 'approved') {
        flash('info', 'Your company must be approved by our team before you can publish jobs. This usually takes less than a day.');
        redirect('dashboard.php');
    }
}
$adminEdit = is_admin();

$errors = [];
if (is_post()) {
    verify_csrf();
    $L = labels();
    $job = array_merge($job, [
        'title'         => mb_substr(input('title'), 0, 200),
        'description'   => mb_substr(input('description'), 0, 20000),
        'skills'        => clean_skills(input('skills')),
        'category_id'   => (int)input('category_id') ?: null,
        'job_kind'      => isset($L['job_kind'][input('job_kind')]) ? input('job_kind') : 'freelance',
        'budget_type'   => isset($L['budget_type'][input('budget_type')]) ? input('budget_type') : 'fixed',
        'budget_min'    => input('budget_min') === '' ? null : max(0, (float)input('budget_min')),
        'budget_max'    => input('budget_max') === '' ? null : max(0, (float)input('budget_max')),
        'experience'    => isset($L['experience'][input('experience')]) ? input('experience') : 'intermediate',
        'location_type' => isset($L['location_type'][input('location_type')]) ? input('location_type') : 'remote',
        'location'      => mb_substr(input('location'), 0, 100),
        'deadline'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', input('deadline')) ? input('deadline') : null,
    ]);
    if (mb_strlen($job['title']) < 8) $errors[] = 'Title should be at least 8 characters.';
    if (mb_strlen($job['description']) < 40) $errors[] = 'Please describe the job in at least 40 characters.';
    if ($job['budget_min'] !== null && $job['budget_max'] !== null && $job['budget_min'] > $job['budget_max']) $errors[] = 'Minimum budget cannot be higher than maximum.';

    if (!$errors) {
        $needsApproval = setting('approve_jobs', '1') === '1';
        $vals = [$job['title'], $job['description'], $job['skills'], $job['category_id'], $job['job_kind'], $job['budget_type'],
                 $job['budget_min'], $job['budget_max'], $job['experience'], $job['location_type'], $job['location'], $job['deadline']];
        if ($editId) {
            // Admin edits keep the status. Employer edits of a live/rejected job go back for approval.
            $newStatus = $job['status'];
            if (!$adminEdit && $needsApproval && in_array($job['status'], ['open', 'rejected', 'pending'], true)) $newStatus = 'pending';
            $vals[] = $newStatus;
            $vals[] = $editId;
            q('UPDATE jobs SET title=?, description=?, skills=?, category_id=?, job_kind=?, budget_type=?, budget_min=?, budget_max=?,
                 experience=?, location_type=?, location=?, deadline=?, status=?, status_note=NULL WHERE id=?', $vals);
            log_activity($adminEdit ? 'admin_edit_job' : 'job_edited', ($adminEdit ? 'Admin edited job: ' : 'Job edited: ') . $job['title'], 'job.php?id=' . $editId, null, job_alert_fields($job));
            if ($newStatus === 'pending' && !$adminEdit) {
                notify_admins('📝 Edited job awaiting approval: ' . $job['title'], 'admin.php?tab=approvals');
                flash('success', 'Job updated and sent for approval. It will go live again once approved.');
            } else {
                flash('success', 'Job updated.');
            }
        } else {
            $status = $needsApproval ? 'pending' : 'open';
            array_unshift($vals, uid(), my_company()['id']);
            $vals[] = $status;
            q('INSERT INTO jobs (client_id, company_id, title, description, skills, category_id, job_kind, budget_type, budget_min, budget_max,
                 experience, location_type, location, deadline, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $vals);
            $editId = (int)db()->lastInsertId();
            log_activity('job_posted', my_company()['name'] . ' posted: ' . $job['title'], 'job.php?id=' . $editId, null, ['Company' => my_company()['name']] + job_alert_fields($job));
            if ($needsApproval) {
                notify_admins('📝 New job awaiting approval: ' . $job['title'], 'admin.php?tab=approvals');
                flash('success', 'Job submitted! Our team will review it and it will appear on the website once approved.');
            } else {
                flash('success', 'Your job is live!');
            }
        }
        redirect('job.php?id=' . $editId);
    }
}

$pageTitle = $editId ? 'Edit job' : 'Post a job for free';
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <h1><?= $editId ? ($adminEdit ? 'Edit job (admin)' : 'Edit job') : 'Post a job or project' ?></h1>
    <p class="muted">Free and unlimited. Every new or edited job is reviewed by our team before it appears on the website.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="card form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$editId ?>">
      <label>Job title *<input type="text" name="title" value="<?= e($job['title']) ?>" required maxlength="200" placeholder="e.g. Junior Accountant / Build a WordPress website"></label>
      <div class="grid-2">
        <label>Category
          <select name="category_id"><option value="">Select…</option>
            <?php foreach (categories() as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$job['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select></label>
        <label>Type<select name="job_kind"><?= select_options('job_kind', $job['job_kind']) ?></select></label>
      </div>
      <label>Description *
        <textarea name="description" rows="9" required maxlength="20000" placeholder="Responsibilities, requirements, deliverables, timeline, benefits…"><?= e($job['description']) ?></textarea></label>
      <label>Required skills (comma separated)<input type="text" name="skills" value="<?= e($job['skills']) ?>" placeholder="Tally, Excel, GST"></label>
      <div class="grid-3">
        <label>Pay type<select name="budget_type"><?= select_options('budget_type', $job['budget_type']) ?></select></label>
        <label>Min budget / salary (USD)<input type="number" name="budget_min" min="0" step="0.01" value="<?= e($job['budget_min']) ?>"></label>
        <label>Max budget / salary (USD)<input type="number" name="budget_max" min="0" step="0.01" value="<?= e($job['budget_max']) ?>"></label>
      </div>
      <div class="grid-3">
        <label>Experience level<select name="experience"><?= select_options('experience', $job['experience']) ?></select></label>
        <label>Work location<select name="location_type"><?= select_options('location_type', $job['location_type']) ?></select></label>
        <label>City / country<input type="text" name="location" placeholder="City, state, country or remote hiring country" value="<?= e($job['location']) ?>" maxlength="100"></label>
      </div>
      <label>Application deadline (optional)<input type="date" name="deadline" value="<?= e($job['deadline']) ?>"></label>
      <button class="btn btn-lg" type="submit"><?= $editId ? 'Save changes' : 'Submit for approval' ?></button>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
