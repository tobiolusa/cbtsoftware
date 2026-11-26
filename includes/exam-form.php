<?php
/**
 * Shared examination form + validation for create/edit.
 */

function subjectsWithCounts(): array
{
    return db()->query(
        'SELECT s.id, s.code, s.name, COUNT(q.id) AS q_count
           FROM subjects s LEFT JOIN questions q ON q.subject_id = s.id
          GROUP BY s.id ORDER BY s.code'
    )->fetchAll();
}

/** Returns [errors, data]. */
function validateExamForm(): array
{
    $data = [
        'title'            => input('title'),
        'subject_id'       => (int) ($_POST['subject_id'] ?? 0),
        'num_questions'    => (int) ($_POST['num_questions'] ?? 0),
        'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 0),
        'start_datetime'   => input('start_datetime'),
        'end_datetime'     => input('end_datetime'),
        'status'           => input('status') ?: 'active',
    ];
    $errors = [];
    if ($data['title'] === '' || mb_strlen($data['title']) > 200) $errors['title'] = 'Title is required (max 200 characters).';

    $s = db()->prepare('SELECT COUNT(*) FROM questions WHERE subject_id = ?');
    $s->execute([$data['subject_id']]);
    $available = (int) $s->fetchColumn();
    $exists = db()->prepare('SELECT COUNT(*) FROM subjects WHERE id = ?');
    $exists->execute([$data['subject_id']]);
    if (!$exists->fetchColumn()) $errors['subject_id'] = 'Choose a subject.';

    if ($data['num_questions'] < 1) $errors['num_questions'] = 'Enter at least 1 question.';
    elseif (!isset($errors['subject_id']) && $data['num_questions'] > $available) {
        $errors['num_questions'] = "Only $available question" . ($available === 1 ? '' : 's') . ' available for this subject.';
    }
    if ($data['duration_minutes'] < 1 || $data['duration_minutes'] > 600) $errors['duration_minutes'] = 'Duration must be between 1 and 600 minutes.';

    $start = DateTime::createFromFormat('Y-m-d\TH:i', $data['start_datetime']);
    $end = DateTime::createFromFormat('Y-m-d\TH:i', $data['end_datetime']);
    if (!$start) $errors['start_datetime'] = 'Enter a valid start date and time.';
    if (!$end) $errors['end_datetime'] = 'Enter a valid end date and time.';
    if ($start && $end && $end <= $start) $errors['end_datetime'] = 'End must be after the start.';

    if (!in_array($data['status'], ['active', 'inactive'], true)) $data['status'] = 'active';

    $data['start_sql'] = $start ? $start->format('Y-m-d H:i:00') : null;
    $data['end_sql'] = $end ? $end->format('Y-m-d H:i:00') : null;
    return [$errors, $data];
}

function toLocalInput(?string $sql): string
{
    return $sql ? date('Y-m-d\TH:i', strtotime($sql)) : '';
}

function renderExamForm(array $data, array $errors, bool $isEdit, bool $hasAttempts = false): void
{
    $subjects = subjectsWithCounts();
    $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
    $cls = fn($k) => isset($errors[$k]) ? ' has-error' : '';
    ?>
    <form method="post" class="card form-card" novalidate>
      <?= csrfField() ?>
      <?php if ($hasAttempts): ?>
        <div class="alert alert-warning"><?= icon('info', 16) ?><span>Candidates have already attempted this exam. Subject and question count are locked so results stay comparable.</span></div>
      <?php endif; ?>
      <div class="form-grid">
        <div class="field span-2">
          <label for="title">Title</label>
          <input class="input<?= $cls('title') ?>" id="title" name="title" value="<?= e($data['title']) ?>" maxlength="200" placeholder="e.g. CSC201 Mid-Semester Test" required>
          <?= $err('title') ?>
        </div>
        <div class="field span-2">
          <label for="exam-subject">Subject</label>
          <select class="select<?= $cls('subject_id') ?>" id="exam-subject" name="subject_id" <?= $hasAttempts ? 'disabled' : '' ?> required>
            <option value="" data-count="0">Select a subject</option>
            <?php foreach ($subjects as $s): ?>
              <option value="<?= (int) $s['id'] ?>" data-count="<?= (int) $s['q_count'] ?>" <?= (int) $data['subject_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['code'] . ' — ' . $s['name']) ?> (<?= (int) $s['q_count'] ?> questions)</option>
            <?php endforeach; ?>
          </select>
          <?php if ($hasAttempts): ?><input type="hidden" name="subject_id" value="<?= (int) $data['subject_id'] ?>"><?php endif; ?>
          <?= $err('subject_id') ?>
        </div>
        <div class="field">
          <label for="num_questions">Number of questions</label>
          <input class="input<?= $cls('num_questions') ?>" id="num_questions" type="number" min="1" name="num_questions" value="<?= e($data['num_questions'] ?: '') ?>" <?= $hasAttempts ? 'readonly' : '' ?> required>
          <?= $err('num_questions') ?><span class="hint" id="num-hint"></span>
        </div>
        <div class="field">
          <label for="duration_minutes">Duration (minutes)</label>
          <input class="input<?= $cls('duration_minutes') ?>" id="duration_minutes" type="number" min="1" max="600" name="duration_minutes" value="<?= e($data['duration_minutes'] ?: '') ?>" required>
          <?= $err('duration_minutes') ?>
        </div>
        <div class="field">
          <label for="start_datetime">Opens</label>
          <input class="input<?= $cls('start_datetime') ?>" id="start_datetime" type="datetime-local" name="start_datetime" value="<?= e($data['start_datetime']) ?>" required>
          <?= $err('start_datetime') ?>
        </div>
        <div class="field">
          <label for="end_datetime">Closes</label>
          <input class="input<?= $cls('end_datetime') ?>" id="end_datetime" type="datetime-local" name="end_datetime" value="<?= e($data['end_datetime']) ?>" required>
          <?= $err('end_datetime') ?>
        </div>
        <?php if ($isEdit): ?>
        <div class="field">
          <label for="status">Status</label>
          <select class="select" id="status" name="status">
            <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
          <span class="hint">Inactive exams are hidden from candidates.</span>
        </div>
        <?php endif; ?>
      </div>
      <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url('examiner/exams.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create examination' ?></button>
      </div>
    </form>
    <?php
}

/** Status pill based on dates + active flag. */
function examStatusPill(array $x): string
{
    if ($x['status'] !== 'active') return '<span class="pill pill-neutral">Inactive</span>';
    $now = time();
    if ($now < strtotime($x['start_datetime'])) return '<span class="pill pill-info">Scheduled</span>';
    if ($now > strtotime($x['end_datetime'])) return '<span class="pill pill-neutral">Closed</span>';
    return '<span class="pill pill-success">' . icon('check', 12) . 'Open</span>';
}
