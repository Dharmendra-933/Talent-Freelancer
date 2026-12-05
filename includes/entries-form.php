<?php
/* LinkedIn-style repeatable Experience & Education editor.
   Expects $entriesUserId. Re-fills from POST after a validation error. */
$fromPost = is_post() && (isset($_POST['exp']) || isset($_POST['edu']));
if ($fromPost) {
    $expRows = array_values(array_filter((array)($_POST['exp'] ?? []), 'is_array'));
    $eduRows = array_values(array_filter((array)($_POST['edu'] ?? []), 'is_array'));
} else {
    $expRows = array_map(function ($x) {
        return ['title' => $x['title'], 'company' => $x['company'], 'type' => $x['employment_type'], 'location' => $x['location'],
                'start' => $x['start_date'] ? substr($x['start_date'], 0, 7) : '', 'end' => $x['end_date'] ? substr($x['end_date'], 0, 7) : '',
                'current' => $x['is_current'], 'description' => $x['description']];
    }, get_experiences($entriesUserId));
    $eduRows = array_map(function ($x) {
        return ['institution' => $x['institution'], 'degree' => $x['degree'], 'field' => $x['field'], 'start_year' => $x['start_year'],
                'end_year' => $x['end_year'], 'grade' => $x['grade'], 'description' => $x['description']];
    }, get_educations($entriesUserId));
}
$v = function ($row, $k) { return e($row[$k] ?? ''); };
$openCards = isset($entriesOpen) ? (bool)$entriesOpen : $fromPost;

$expCard = function ($i, $r, $open) use ($v) { ob_start(); ?>
  <div class="entry<?= $open ? ' editing' : '' ?>" data-entry data-kind="exp">
    <div class="entry-view">
      <span class="entry-logo">💼</span>
      <div class="grow">
        <b data-sum="title"><?= $v($r, 'title') ?: 'New experience' ?></b>
        <div data-sum="sub" class="small"><?= $v($r, 'company') ?><?= !empty($r['type']) ? ' · ' . $v($r, 'type') : '' ?></div>
        <small data-sum="dates" class="muted"><?= e(trim(($r['start'] ?? '') . ' – ' . (!empty($r['current']) ? 'Present' : ($r['end'] ?? '')), ' –')) ?></small>
      </div>
      <button type="button" class="icon-btn" data-edit title="Edit">✎</button>
      <button type="button" class="icon-btn icon-danger" data-remove title="Delete">🗑</button>
    </div>
    <div class="entry-edit">
      <div class="grid-2">
        <label>Job title *<input type="text" name="exp[<?= $i ?>][title]" value="<?= $v($r, 'title') ?>" maxlength="150" placeholder="e.g. Sales Intern" data-in="title"></label>
        <label>Company / organisation *<input type="text" name="exp[<?= $i ?>][company]" value="<?= $v($r, 'company') ?>" maxlength="150" placeholder="e.g. ABC Pvt Ltd" data-in="company"></label>
      </div>
      <div class="grid-2">
        <label>Employment type
          <select name="exp[<?= $i ?>][type]" data-in="type"><option value="">Select…</option>
            <?php foreach (employment_types() as $t): ?><option <?= ($r['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
          </select></label>
        <label>Location<input type="text" name="exp[<?= $i ?>][location]" value="<?= $v($r, 'location') ?>" maxlength="100" placeholder="City or Remote"></label>
      </div>
      <div class="grid-3">
        <label>Start month<input type="month" name="exp[<?= $i ?>][start]" value="<?= $v($r, 'start') ?>" data-in="start"></label>
        <label>End month<input type="month" name="exp[<?= $i ?>][end]" value="<?= $v($r, 'end') ?>" data-in="end" <?= !empty($r['current']) ? 'disabled' : '' ?>></label>
        <label class="check check-pad"><input type="checkbox" name="exp[<?= $i ?>][current]" value="1" data-in="current" <?= !empty($r['current']) ? 'checked' : '' ?>> I currently work here</label>
      </div>
      <label>What did you do? <small class="muted">(achievements, responsibilities – one per line)</small>
        <textarea name="exp[<?= $i ?>][description]" rows="3" maxlength="3000" placeholder="• Handled 50+ customer calls daily&#10;• Prepared weekly sales reports in Excel"><?= $v($r, 'description') ?></textarea></label>
      <div class="entry-actions"><button type="button" class="btn btn-sm" data-done>✔ Done</button><button type="button" class="btn btn-sm btn-ghost" data-remove>Delete</button></div>
    </div>
  </div>
<?php return ob_get_clean(); };

$eduCard = function ($i, $r, $open) use ($v) { ob_start(); ?>
  <div class="entry<?= $open ? ' editing' : '' ?>" data-entry data-kind="edu">
    <div class="entry-view">
      <span class="entry-logo">🎓</span>
      <div class="grow">
        <b data-sum="institution"><?= $v($r, 'institution') ?: 'New education' ?></b>
        <div data-sum="sub" class="small"><?= $v($r, 'degree') ?><?= !empty($r['field']) ? ', ' . $v($r, 'field') : '' ?></div>
        <small data-sum="years" class="muted"><?= e(trim(($r['start_year'] ?? '') . ' – ' . ($r['end_year'] ?? ''), ' –')) ?></small>
      </div>
      <button type="button" class="icon-btn" data-edit title="Edit">✎</button>
      <button type="button" class="icon-btn icon-danger" data-remove title="Delete">🗑</button>
    </div>
    <div class="entry-edit">
      <label>School / college / university *<input type="text" name="edu[<?= $i ?>][institution]" value="<?= $v($r, 'institution') ?>" maxlength="150" placeholder="e.g. Delhi University" data-in="institution"></label>
      <div class="grid-2">
        <label>Degree / course<input type="text" name="edu[<?= $i ?>][degree]" value="<?= $v($r, 'degree') ?>" maxlength="150" placeholder="e.g. B.Com, 12th, Diploma" data-in="degree"></label>
        <label>Field of study<input type="text" name="edu[<?= $i ?>][field]" value="<?= $v($r, 'field') ?>" maxlength="150" placeholder="e.g. Accounting, Computer Science" data-in="field"></label>
      </div>
      <div class="grid-3">
        <label>Start year<input type="number" name="edu[<?= $i ?>][start_year]" value="<?= $v($r, 'start_year') ?>" min="1950" max="2100" placeholder="2022" data-in="start_year"></label>
        <label>End year (or expected)<input type="number" name="edu[<?= $i ?>][end_year]" value="<?= $v($r, 'end_year') ?>" min="1950" max="2100" placeholder="2026" data-in="end_year"></label>
        <label>Grade / CGPA / %<input type="text" name="edu[<?= $i ?>][grade]" value="<?= $v($r, 'grade') ?>" maxlength="50" placeholder="8.2 CGPA"></label>
      </div>
      <label>Activities &amp; achievements<textarea name="edu[<?= $i ?>][description]" rows="2" maxlength="2000" placeholder="Projects, awards, societies…"><?= $v($r, 'description') ?></textarea></label>
      <div class="entry-actions"><button type="button" class="btn btn-sm" data-done>✔ Done</button><button type="button" class="btn btn-sm btn-ghost" data-remove>Delete</button></div>
    </div>
  </div>
<?php return ob_get_clean(); };
?>
<div class="card entries-card" data-repeater="exp">
  <div class="card-head">
    <h3 class="form-section-plain">💼 Experience <small class="muted">jobs, internships, freelance &amp; projects</small></h3>
    <button type="button" class="btn btn-sm add-btn" data-add>＋ Add experience</button>
  </div>
  <div class="entries" data-list>
    <?php foreach ($expRows as $i => $r) echo $expCard('x' . $i, $r, $openCards); ?>
  </div>
  <p class="entries-empty muted small" data-empty <?= $expRows ? 'hidden' : '' ?>>No experience added yet. Freshers can add internships, college projects or volunteer work.</p>
  <template data-template><?= $expCard('__i__', [], true) ?></template>
</div>

<div class="card entries-card" data-repeater="edu">
  <div class="card-head">
    <h3 class="form-section-plain">🎓 Education</h3>
    <button type="button" class="btn btn-sm add-btn" data-add>＋ Add education</button>
  </div>
  <div class="entries" data-list>
    <?php foreach ($eduRows as $i => $r) echo $eduCard('x' . $i, $r, $openCards); ?>
  </div>
  <p class="entries-empty muted small" data-empty <?= $eduRows ? 'hidden' : '' ?>>No education added yet.</p>
  <template data-template><?= $eduCard('__i__', [], true) ?></template>
</div>
