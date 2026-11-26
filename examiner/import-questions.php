<?php
/**
 * Bulk question upload (CSV): upload → preview with validation → confirm import.
 * Nothing is written to the database until the examiner confirms the preview.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/question-form.php';
require_once __DIR__ . '/../includes/question-import.php';
requireRole(['examiner', 'admin']);

$subjects = questionSubjects();
$error = '';
$preview = null;
$defaultSubject = (int) ($_POST['subject_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? 'preview';

    if ($action === 'cancel') {
        unset($_SESSION['question_import']);
        redirect('examiner/import-questions.php');
    }

    if ($action === 'import') {
        $pending = $_SESSION['question_import'] ?? null;
        if (!$pending || !hash_equals($pending['token'], (string) ($_POST['import_token'] ?? ''))) {
            flash('error', 'That upload has expired. Please upload the file again.');
            redirect('examiner/import-questions.php');
        }
        // Re-validate: the bank or subjects may have changed since the preview.
        $rows = validateImportRows($pending['rows'], $pending['subject_id']);
        $n = insertImportRows($rows, getCurrentUser()['id']);
        unset($_SESSION['question_import']);
        $skipped = count($rows) - $n;
        flash($n ? 'success' : 'error', $n
            ? "Imported $n question" . ($n === 1 ? '' : 's') . ($skipped ? " ($skipped skipped)" : '') . '.'
            : 'No questions were imported.');
        redirect('examiner/questions.php');
    }

    // Preview: read either the uploaded file or the pasted text.
    $csv = '';
    $file = $_FILES['csv_file'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'The upload failed. Check the file is under 2 MB and try again.';
        } elseif ($file['size'] > IMPORT_MAX_BYTES) {
            $error = 'The file is larger than 2 MB.';
        } elseif (in_array($ext, ['xlsx', 'xls'], true)) {
            $error = 'Excel files cannot be read directly. In Excel choose File → Save As → "CSV UTF-8 (Comma delimited)" and upload that.';
        } elseif (!in_array($ext, ['csv', 'txt'], true)) {
            $error = 'Upload a .csv file.';
        } else {
            $csv = (string) file_get_contents($file['tmp_name']);
        }
    } elseif (trim($_POST['csv_text'] ?? '') !== '') {
        $csv = (string) $_POST['csv_text'];
        if (strlen($csv) > IMPORT_MAX_BYTES) $error = 'The pasted text is larger than 2 MB.';
    } else {
        $error = 'Choose a CSV file or paste your questions.';
    }

    if (!$error) {
        [$rows, $parseError] = parseQuestionCsv($csv);
        if ($parseError) {
            $error = $parseError;
        } else {
            $rows = validateImportRows($rows, $defaultSubject);
            $token = bin2hex(random_bytes(16));
            // Keep only the raw fields; they are re-validated on import.
            $_SESSION['question_import'] = [
                'token' => $token,
                'subject_id' => $defaultSubject,
                'rows' => array_map(fn($r) => array_intersect_key($r, array_flip(['line', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'difficulty', 'subject_code'])), $rows),
            ];
            $preview = ['rows' => $rows, 'token' => $token];
        }
    }
}

$subjectCodes = array_column($subjects, 'code', 'id');
$truncate = fn(string $t, int $n = 70) => mb_strlen($t) > $n ? mb_substr($t, 0, $n) . '…' : $t;

$pageTitle = 'Bulk upload';
$pageSubtitle = 'Add many questions at once from a CSV file or spreadsheet.';
$activeNav = 'import';
$pageActions = '<a class="btn btn-secondary" href="' . e(url('examiner/import-template.php')) . '">' . icon('download') . 'Download template</a>';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($preview):
    $rows = $preview['rows'];
    $counts = array_count_values(array_column($rows, 'status')) + ['valid' => 0, 'invalid' => 0, 'duplicate' => 0];
?>
  <div class="stats">
    <div class="stat"><div class="stat-label">Rows in file</div><div class="stat-value"><?= count($rows) ?></div></div>
    <div class="stat"><div class="stat-label"><?= icon('check') ?>Ready to import</div><div class="stat-value" style="color:var(--success)"><?= $counts['valid'] ?></div></div>
    <div class="stat"><div class="stat-label"><?= icon('x') ?>Errors</div><div class="stat-value" style="color:var(--danger)"><?= $counts['invalid'] ?></div><div class="stat-meta">Fix in the file and re-upload</div></div>
    <div class="stat"><div class="stat-label"><?= icon('info') ?>Duplicates</div><div class="stat-value" style="color:var(--warning)"><?= $counts['duplicate'] ?></div><div class="stat-meta">Will be skipped</div></div>
  </div>

  <form method="post" class="import-bar">
    <?= csrfField() ?>
    <input type="hidden" name="import_token" value="<?= e($preview['token']) ?>">
    <span><?= $counts['valid']
        ? '<strong>' . $counts['valid'] . ' question' . ($counts['valid'] === 1 ? '' : 's') . '</strong> will be added to the bank.' . ($counts['invalid'] + $counts['duplicate'] ? ' Rows with errors or duplicates are skipped.' : '')
        : '<strong>No rows can be imported.</strong> Fix the errors below and upload again.' ?></span>
    <button type="submit" name="action" value="cancel" class="btn btn-secondary">Start over</button>
    <button type="submit" name="action" value="import" class="btn btn-primary" <?= $counts['valid'] ? '' : 'disabled' ?>><?= icon('check') ?>Import <?= $counts['valid'] ?> question<?= $counts['valid'] === 1 ? '' : 's' ?></button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th class="sn">Line</th><th>Question</th><th>Subject</th><th>Answer</th><th>Difficulty</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="import-<?= $r['status'] ?>">
          <td class="sn"><?= (int) $r['line'] ?></td>
          <td style="max-width:420px">
            <span class="strong" style="color:var(--text);font-weight:600" title="<?= e($r['question']) ?>"><?= e($truncate($r['question']) ?: '—') ?></span>
            <?php if ($r['errors']): ?><ul class="row-errors"><?php foreach ($r['errors'] as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
          </td>
          <td><?= $r['subject_id'] && isset($subjectCodes[$r['subject_id']]) ? '<span class="pill pill-neutral pill-mono">' . e($subjectCodes[$r['subject_id']]) . '</span>' : '<span class="muted">—</span>' ?></td>
          <td><?= in_array($r['correct_answer'], ['A', 'B', 'C', 'D'], true) ? '<span class="pill pill-info">' . e($r['correct_answer']) . '</span>' : '<span class="muted">—</span>' ?></td>
          <td><?= in_array($r['difficulty'], ['easy', 'medium', 'hard'], true) ? difficultyPill($r['difficulty']) : '<span class="muted">' . e($r['difficulty']) . '</span>' ?></td>
          <td>
            <?php if ($r['status'] === 'valid'): ?><span class="pill pill-success"><?= icon('check', 12) ?>Ready</span>
            <?php elseif ($r['status'] === 'duplicate'): ?><span class="pill pill-warning">Duplicate</span>
            <?php else: ?><span class="pill pill-danger"><?= icon('x', 12) ?>Error</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else: ?>
  <?php if ($error): ?><div class="alert alert-error"><?= icon('info', 16) ?><span><?= e($error) ?></span></div><?php endif; ?>

  <div class="import-layout">
    <form method="post" enctype="multipart/form-data" class="card" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="preview">
      <div class="field" style="margin-bottom:18px">
        <label for="subject_id">Default subject</label>
        <select class="select" id="subject_id" name="subject_id">
          <option value="0">None: every row has a subject_code</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $defaultSubject === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['code'] . ' — ' . $s['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="hint">Used for rows that leave <code>subject_code</code> blank.</span>
      </div>

      <label class="dropzone" id="dropzone">
        <input type="file" name="csv_file" id="csv_file" accept=".csv,.txt,text/csv">
        <span class="dz-icon"><?= icon('upload', 22) ?></span>
        <strong id="dz-title">Choose a CSV file or drag it here</strong>
        <span class="muted small" id="dz-sub">Up to <?= IMPORT_MAX_ROWS ?> questions · 2 MB max</span>
      </label>

      <details class="paste-box" <?= trim($_POST['csv_text'] ?? '') !== '' ? 'open' : '' ?>>
        <summary>Or paste rows instead (e.g. copied from Excel or Google Sheets)</summary>
        <textarea class="textarea" name="csv_text" rows="8" placeholder="question,option_a,option_b,option_c,option_d,correct_answer,difficulty,subject_code"><?= e($_POST['csv_text'] ?? '') ?></textarea>
      </details>

      <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url('examiner/questions.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Preview questions <?= icon('arrow') ?></button>
      </div>
    </form>

    <aside class="card card-flat import-help">
      <div class="card-title">File format</div>
      <p class="muted small">The first row must be a header with these columns, in any order:</p>
      <table class="spec-table">
        <tr><td><code>question</code></td><td>The question text (at least 10 characters)</td></tr>
        <tr><td><code>option_a</code> … <code>option_d</code></td><td>The four options</td></tr>
        <tr><td><code>correct_answer</code></td><td>A, B, C or D</td></tr>
        <tr><td><code>difficulty</code></td><td>easy, medium or hard <span class="muted">(optional, defaults to medium)</span></td></tr>
        <tr><td><code>subject_code</code></td><td>e.g. <?= e(implode(', ', array_slice(array_column($subjects, 'code'), 0, 3))) ?> <span class="muted">(optional with a default subject)</span></td></tr>
      </table>
      <p class="muted small" style="margin-top:12px">From Excel: <em>File → Save As → CSV UTF-8</em>. From Google Sheets: <em>File → Download → CSV</em>. Duplicate questions are detected and skipped.</p>
      <a class="btn btn-secondary btn-block" style="margin-top:14px" href="<?= e(url('examiner/import-template.php')) ?>"><?= icon('download') ?>Download template</a>
    </aside>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
