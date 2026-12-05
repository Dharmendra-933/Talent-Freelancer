<?php
require_once __DIR__ . '/includes/functions.php';
$me = current_user();
$own = is_seeker(); // job seekers see their own resume; everyone else sees a sample
$q = $own ? '' : 'demo=1&amp;';

if ($own) {
    $expCount = (int)q('SELECT COUNT(*) FROM experiences WHERE user_id = ?', [uid()])->fetchColumn();
    $eduCount = (int)q('SELECT COUNT(*) FROM educations WHERE user_id = ?', [uid()])->fetchColumn();
}

$pageTitle = 'Free Resume Builder – 4 professional templates';
$pageDesc = 'Create a professional resume for free. Fill in your profile once and download it as a PDF in Modern, Classic, Creative or Minimal format.';
include __DIR__ . '/includes/header.php';
$hero = $own
    ? ['eyebrow' => 'Resume builder', 'title' => 'Turn your profile into a resume', 'sub' => 'Pick a format and download it as a PDF. It updates automatically whenever you edit your profile.']
    : ['eyebrow' => 'Free resume builder', 'title' => 'Create a professional resume in minutes', 'sub' => 'Fill in your profile once – experience, education, skills – and download a polished PDF resume in 4 formats. 100% free.'];
include __DIR__ . '/includes/page-hero.php';
?>
<section class="section">
  <div class="container">
    <?php if ($own): ?>
      <?php if (!$expCount || !$eduCount || !$me['bio'] || !$me['skills']): ?>
        <div class="profile-status-bar status-box-pending">
          <strong>Tip: complete your profile for a stronger resume</strong>
          <span>Missing: <?= e(implode(', ', array_filter([!$me['bio'] ? 'summary' : null, !$me['skills'] ? 'skills' : null, !$expCount ? 'experience' : null, !$eduCount ? 'education' : null]))) ?>. <a href="profile-edit.php">Edit profile →</a></span>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="rb-steps">
        <div><span>1</span><b>Create a free profile</b><small>Sign up as a job seeker</small></div>
        <div><span>2</span><b>Add your details</b><small>Experience, education &amp; skills</small></div>
        <div><span>3</span><b>Pick a template</b><small>Modern, Classic, Creative or Minimal</small></div>
        <div><span>4</span><b>Download PDF</b><small>Ready to send to employers</small></div>
      </div>
      <?php if (is_employer() || is_admin()): ?>
        <p class="muted center">You're viewing sample resumes. The resume builder is for job seeker accounts.</p>
      <?php endif; ?>
    <?php endif; ?>

    <div class="cv-grid">
      <?php foreach (cv_templates() as $k => [$label, $desc]): ?>
        <div class="cv-card">
          <a class="cv-thumb" href="cv.php?<?= $q ?>t=<?= $k ?>" target="_blank" aria-label="Preview <?= e($label) ?>">
            <?php if (!$own): ?><span class="cv-sample">Sample</span><?php endif; ?>
            <iframe src="cv.php?<?= $q ?>t=<?= $k ?>&amp;embed=1" loading="lazy" tabindex="-1" title="<?= e($label) ?> preview"></iframe>
          </a>
          <div class="cv-card-body">
            <h3><?= e($label) ?></h3>
            <p><?= e($desc) ?></p>
            <?php if ($own): ?>
              <a class="btn btn-block" href="cv.php?t=<?= $k ?>&amp;print=1" target="_blank">⬇ Download PDF</a>
              <a class="btn btn-block btn-ghost" href="cv.php?t=<?= $k ?>" target="_blank">Preview</a>
            <?php else: ?>
              <?php if (!$me): ?><a class="btn btn-block" href="register.php?type=seeker">Use this template – free</a><?php endif; ?>
              <a class="btn btn-block btn-ghost" href="cv.php?demo=1&amp;t=<?= $k ?>" target="_blank">Preview sample</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$me): ?>
      <div class="x-cta rb-cta">
        <div class="x-cta-glow" aria-hidden="true"></div>
        <h2>Your resume, ready in minutes.</h2>
        <p>Already have an account? <a href="login.php?next=<?= urlencode('/cv-templates.php') ?>" style="color:#7dd3fc">Log in</a> to build yours.</p>
        <div class="x-cta-btns"><a href="register.php?type=seeker" class="x-btn x-btn-white">🎓 Create free profile</a></div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
