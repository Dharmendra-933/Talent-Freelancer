<?php
// Build a candidate profile automatically from a resume PDF or a LinkedIn "Save to PDF" export.
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/resume-parser.php';
$me = require_login();
if (!is_seeker()) {
    flash('info', 'Profile import is available for job seeker accounts.');
    redirect('dashboard.php');
}
$step = 'upload';
$errors = [];
$p = null;

if (is_post() && input('action') === 'parse') {
    verify_csrf();
    $lines = json_decode($_POST['lines_json'] ?? '', true);
    if (!is_array($lines) || !$lines) {
        $txt = (string)($_POST['resume_text'] ?? '');
        $lines = array_map(function ($l) { return ['t' => $l, 's' => 10]; }, preg_split('/\R/', mb_substr($txt, 0, 60000)));
    }
    $lines = array_slice($lines, 0, 3000);
    $textLen = strlen(implode('', array_map(function ($l) { return is_array($l) ? (string)($l['t'] ?? '') : ''; }, $lines)));
    if ($textLen < 40) {
        $errors[] = 'We could not read any text. If your PDF is a scanned image, please paste the text of your resume instead.';
    } else {
        $p = parse_resume(array_filter($lines, 'is_array'));
        $step = 'review';
        // Optionally keep the uploaded PDF as the candidate's resume file
        if (input('attach_resume') === '1' && !empty($_FILES['resume_pdf']['name']) && $_FILES['resume_pdf']['error'] === UPLOAD_ERR_OK
            && $_FILES['resume_pdf']['size'] <= 5 * 1024 * 1024 && file_get_contents($_FILES['resume_pdf']['tmp_name'], false, null, 0, 5) === '%PDF-') {
            $dir = __DIR__ . '/uploads/resumes';
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $name = $me['id'] . '_' . bin2hex(random_bytes(12)) . '.pdf';
            if (move_uploaded_file($_FILES['resume_pdf']['tmp_name'], "$dir/$name")) {
                if ($me['resume']) @unlink("$dir/" . basename($me['resume']));
                q('UPDATE users SET resume = ? WHERE id = ?', [$name, $me['id']]);
            }
        }
        // Feed the parsed entries to the shared Experience/Education editor
        $_POST['exp'] = [];
        foreach ($p['exp'] as $i => $x) $_POST['exp']['x' . $i] = $x;
        $_POST['edu'] = [];
        foreach ($p['edu'] as $i => $x) $_POST['edu']['x' . $i] = $x;
    }
}

if (is_post() && input('action') === 'save') {
    verify_csrf();
    $step = 'review';
    $d = [
        'name' => input('name'), 'headline' => mb_substr(input('headline'), 0, 150), 'location' => mb_substr(input('location'), 0, 100),
        'phone' => mb_substr(input('phone'), 0, 30), 'bio' => mb_substr(input('bio'), 0, 5000), 'skills' => clean_skills(input('skills')),
        'languages' => mb_substr(input('languages'), 0, 255), 'linkedin' => input('linkedin'), 'website' => input('website'),
    ];
    if (mb_strlen($d['name']) < 2) $errors[] = 'Name is required.';
    foreach (['linkedin' => 'LinkedIn', 'website' => 'Website'] as $k => $lbl) {
        if ($d[$k] !== '' && !preg_match('#^https?://#i', $d[$k])) $d[$k] = 'https://' . ltrim($d[$k], '/');
        if ($d[$k] !== '' && !filter_var($d[$k], FILTER_VALIDATE_URL)) $errors[] = "$lbl link is not valid.";
    }
    if (!$errors) $errors = save_entries($me['id']);
    if (!$errors) {
        $status = setting('approve_profiles', '1') === '1' ? 'pending' : 'approved';
        q('UPDATE users SET name=?, headline=?, location=?, phone=?, bio=?, skills=?, languages=?, linkedin=?, website=?, profile_status=?, profile_note=NULL WHERE id=?', [
            $d['name'], $d['headline'], $d['location'] ?: null, $d['phone'] ?: null, $d['bio'], $d['skills'], $d['languages'],
            $d['linkedin'] ?: null, $d['website'] ?: null, $status, $me['id'],
        ]);
        log_activity('profile_imported', $d['name'] . ' built their profile from a resume', 'profile.php?id=' . $me['id'], null,
            ['Name' => $d['name'], 'Headline' => $d['headline'], 'Location' => $d['location'], 'Skills' => $d['skills'], 'Summary' => $d['bio']]);
        if ($status === 'pending' && $me['profile_status'] !== 'pending') notify_admins('👤 Candidate profile awaiting review: ' . $d['name'], 'admin.php?tab=approvals');
        flash('success', 'Your profile has been created from your resume! Add a photo and check the details below.' . ($status === 'pending' ? ' It is now with our team for review.' : ''));
        redirect('profile-edit.php');
    }
    $p = array_merge($d, ['skills' => skills_list($d['skills']), 'languages' => array_filter(array_map('trim', explode(',', $d['languages'])))]);
}

$pageTitle = 'Create profile from resume';
include __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Smart import', 'title' => $step === 'upload' ? 'Create your profile from your resume' : 'Review your imported profile',
         'sub' => $step === 'upload' ? 'Upload your resume or LinkedIn PDF – we fill in your experience, education and skills automatically.' : 'We filled this in from your resume. Check everything, fix anything we got wrong, then save.'];
include __DIR__ . '/includes/page-hero.php';
?>
<section class="section">
  <div class="container narrow">
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

    <?php if ($step === 'upload'): ?>
      <form method="post" enctype="multipart/form-data" id="import-form" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="parse">
        <input type="hidden" name="lines_json" id="lines_json">
        <div class="card import-card">
          <label class="dropzone" id="dropzone">
            <input type="file" name="resume_pdf" id="resume_pdf" accept="application/pdf">
            <span class="dz-ico">📄</span>
            <strong id="dz-title">Drop your resume PDF here, or click to choose</strong>
            <small class="muted" id="dz-sub">Works with LinkedIn “Save to PDF” and most resume PDFs · max 5 MB</small>
          </label>
          <label class="check"><input type="checkbox" name="attach_resume" value="1" checked> Also attach this PDF to my profile as my resume</label>
          <div class="import-status" id="import-status" hidden></div>
          <button class="btn btn-lg btn-block" type="submit" id="import-btn" disabled>✨ Read my resume</button>
        </div>

        <div class="grid-2 import-help">
          <div class="card">
            <h3><span class="li-badge">in</span> Import from LinkedIn</h3>
            <ol class="small">
              <li>Open your LinkedIn profile on a computer.</li>
              <li>Click <b>More</b> (or <b>Resources</b>) under your name.</li>
              <li>Choose <b>Save to PDF</b>.</li>
              <li>Upload that PDF here.</li>
            </ol>
          </div>
          <div class="card">
            <h3>📝 Or paste your resume text</h3>
            <textarea name="resume_text" id="resume_text" rows="6" maxlength="60000" placeholder="Paste the full text of your resume here (useful for Word files or scanned PDFs)…"></textarea>
          </div>
        </div>
        <p class="small muted center">Your file is read in your browser. You review everything before it is saved.</p>
      </form>
      <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
      <script>
      (function () {
        var form = document.getElementById('import-form'), file = document.getElementById('resume_pdf'), btn = document.getElementById('import-btn');
        var status = document.getElementById('import-status'), dz = document.getElementById('dropzone'), paste = document.getElementById('resume_text');
        var ready = false;
        function setStatus(msg, cls) { status.hidden = false; status.className = 'import-status ' + (cls || ''); status.textContent = msg; }
        function refreshBtn() { btn.disabled = !(ready || paste.value.trim().length > 40); }
        paste.addEventListener('input', function () { document.getElementById('lines_json').value = ''; refreshBtn(); });
        ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('over'); }); });
        dz.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) { file.files = e.dataTransfer.files; file.dispatchEvent(new Event('change')); } });

        file.addEventListener('change', function () {
          var f = file.files[0];
          ready = false; refreshBtn();
          if (!f) return;
          document.getElementById('dz-title').textContent = f.name;
          if (f.type !== 'application/pdf' && !/\.pdf$/i.test(f.name)) { setStatus('Please choose a PDF file.', 'err'); return; }
          if (f.size > 5 * 1024 * 1024) { setStatus('File is larger than 5 MB.', 'err'); return; }
          if (!window.pdfjsLib) { setStatus('Could not load the PDF reader. Please paste your resume text instead.', 'err'); return; }
          pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
          setStatus('Reading your resume…');
          f.arrayBuffer().then(function (buf) { return pdfjsLib.getDocument({ data: buf }).promise; }).then(function (pdf) {
            var pages = [];
            var chain = Promise.resolve();
            for (var n = 1; n <= Math.min(pdf.numPages, 10); n++) (function (n) {
              chain = chain.then(function () { return pdf.getPage(n); }).then(function (page) {
                var vw = page.getViewport({ scale: 1 }).width;
                return page.getTextContent().then(function (tc) { pages.push({ w: vw, items: tc.items }); });
              });
            })(n);
            return chain.then(function () { return pages; });
          }).then(function (pages) {
            var allText = pages.map(function (p) { return p.items.map(function (i) { return i.str; }).join(' '); }).join(' ');
            var twoCol = /Top Skills/i.test(allText) && /linkedin\.com\/in\//i.test(allText.replace(/\s+/g, ''));
            var left = [], right = [];
            pages.forEach(function (p) {
              var rows = [];
              p.items.forEach(function (it) {
                if (!it.str || !it.str.trim()) return;
                var t = it.transform, x = t[4], y = t[5], size = Math.round(Math.hypot(t[2], t[3]) || it.height || 10);
                var col = twoCol && x < p.w * 0.33 ? 'L' : 'R';
                var row = null;
                for (var i = 0; i < rows.length; i++) if (rows[i].col === col && Math.abs(rows[i].y - y) < Math.max(2.5, size * 0.35)) { row = rows[i]; break; }
                if (!row) { row = { col: col, y: y, parts: [], s: 0 }; rows.push(row); }
                row.parts.push({ x: x, w: it.width || 0, str: it.str }); row.s = Math.max(row.s, size);
              });
              rows.sort(function (a, b) { return b.y - a.y; });
              rows.forEach(function (r) {
                r.parts.sort(function (a, b) { return a.x - b.x; });
                var text = '', prev = null;
                r.parts.forEach(function (q) { if (prev && q.x - (prev.x + prev.w) > r.s * 0.22 && !/\s$/.test(text) && !/^\s/.test(q.str)) text += ' '; text += q.str; prev = q; });
                text = text.replace(/\s+/g, ' ').trim();
                (r.col === 'L' ? left : right).push({ t: text, s: r.s });
              });
            });
            var lines = twoCol ? left.concat([{ t: '§COL§', s: 0 }], right) : right;
            if (lines.reduce(function (n, l) { return n + l.t.length; }, 0) < 40) {
              setStatus('This PDF has no readable text (it may be a scanned image). Please paste your resume text below.', 'err');
              return;
            }
            document.getElementById('lines_json').value = JSON.stringify(lines);
            ready = true; refreshBtn();
            setStatus('✔ Resume read successfully' + (twoCol ? ' (LinkedIn format detected)' : '') + '. Click “Read my resume” to continue.', 'ok');
          }).catch(function () { setStatus('Sorry, we could not read this PDF. Please paste your resume text instead.', 'err'); });
        });
        form.addEventListener('submit', function () { btn.disabled = true; btn.textContent = 'Creating your profile…'; });
      })();
      </script>

    <?php else: ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="alert alert-info">✨ Imported from your resume. Please check every field – automatic reading isn't always perfect. Saving replaces your current experience and education.</div>
        <div class="card">
          <h3 class="form-section">👤 Basic information</h3>
          <div class="grid-2">
            <label>Full name *<input type="text" name="name" value="<?= e($p['name'] ?: $me['name']) ?>" required maxlength="100"></label>
            <label>Phone<input type="text" name="phone" value="<?= e($p['phone'] ?: $me['phone']) ?>" maxlength="30"></label>
          </div>
          <label>Headline<input type="text" name="headline" value="<?= e($p['headline']) ?>" maxlength="150"></label>
          <div class="grid-3">
            <label>Location<input type="text" name="location" value="<?= e($p['location']) ?>" maxlength="100"></label>
            <label>LinkedIn<input type="text" name="linkedin" value="<?= e($p['linkedin']) ?>"></label>
            <label>Website<input type="text" name="website" value="<?= e($p['website']) ?>"></label>
          </div>
          <label>Summary<textarea name="bio" rows="4" maxlength="5000"><?= e($p['bio']) ?></textarea></label>
          <div class="grid-2">
            <label>Skills <small class="muted">(comma separated)</small><input type="text" name="skills" value="<?= e(implode(', ', (array)$p['skills'])) ?>"></label>
            <label>Languages<input type="text" name="languages" value="<?= e(implode(', ', (array)$p['languages'])) ?>"></label>
          </div>
        </div>
        <?php $entriesUserId = $me['id']; $entriesOpen = false; include __DIR__ . '/includes/entries-form.php'; ?>
        <div class="actions"><button class="btn btn-lg" type="submit">✔ Save my profile</button><a href="resume-import.php" class="btn btn-ghost">Start over</a></div>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
