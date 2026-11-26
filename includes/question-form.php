<?php
/**
 * Shared question form + validation for add/edit.
 */

function questionSubjects(): array
{
    return db()->query('SELECT id, code, name FROM subjects ORDER BY code')->fetchAll();
}

/** Returns [errors, data]. */
function validateQuestionForm(): array
{
    $data = [
        'subject_id'     => (int) ($_POST['subject_id'] ?? 0),
        'question_text'  => input('question_text'),
        'option_a'       => input('option_a'),
        'option_b'       => input('option_b'),
        'option_c'       => input('option_c'),
        'option_d'       => input('option_d'),
        'correct_answer' => input('correct_answer'),
        'difficulty'     => input('difficulty'),
    ];
    $errors = [];
    $s = db()->prepare('SELECT COUNT(*) FROM subjects WHERE id = ?');
    $s->execute([$data['subject_id']]);
    if (!$s->fetchColumn()) $errors['subject_id'] = 'Choose a subject.';
    if (mb_strlen($data['question_text']) < 10) $errors['question_text'] = 'Question text must be at least 10 characters.';
    foreach (['a', 'b', 'c', 'd'] as $l) {
        $v = $data['option_' . $l];
        if ($v === '') $errors['option_' . $l] = 'Option ' . strtoupper($l) . ' is required.';
        elseif (mb_strlen($v) > 500) $errors['option_' . $l] = 'Keep options under 500 characters.';
    }
    if (!in_array($data['correct_answer'], ['A', 'B', 'C', 'D'], true)) $errors['correct_answer'] = 'Choose the correct answer.';
    if (!in_array($data['difficulty'], ['easy', 'medium', 'hard'], true)) $errors['difficulty'] = 'Choose a difficulty.';
    return [$errors, $data];
}

function renderQuestionForm(array $data, array $errors, bool $isEdit): void
{
    $subjects = questionSubjects();
    $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
    $cls = fn($k) => isset($errors[$k]) ? ' has-error' : '';
    ?>
    <form method="post" class="card form-card" novalidate>
      <?= csrfField() ?>
      <?php if ($errors): ?>
        <div class="alert alert-error"><?= icon('info', 16) ?><span>Please fix the highlighted fields.</span></div>
      <?php endif; ?>
      <div class="form-grid">
        <div class="field span-2">
          <label for="subject_id">Subject</label>
          <select class="select<?= $cls('subject_id') ?>" id="subject_id" name="subject_id" required>
            <option value="">Select a subject</option>
            <?php foreach ($subjects as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= (int) $data['subject_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['code'] . ' — ' . $s['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('subject_id') ?>
        </div>
        <div class="field span-2">
          <label for="question_text">Question</label>
          <textarea class="textarea<?= $cls('question_text') ?>" id="question_text" name="question_text" minlength="10" required placeholder="Type the question as candidates will see it"><?= e($data['question_text']) ?></textarea>
          <?= $err('question_text') ?: '<span class="hint">At least 10 characters.</span>' ?>
        </div>
        <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
          <div class="field">
            <label for="option_<?= $l ?>">Option <?= strtoupper($l) ?></label>
            <div class="input-prefix"><span><?= strtoupper($l) ?></span><input class="input<?= $cls('option_' . $l) ?>" id="option_<?= $l ?>" name="option_<?= $l ?>" value="<?= e($data['option_' . $l]) ?>" maxlength="500" required></div>
            <?= $err('option_' . $l) ?>
          </div>
        <?php endforeach; ?>
        <div class="field">
          <label for="correct_answer">Correct answer</label>
          <select class="select<?= $cls('correct_answer') ?>" id="correct_answer" name="correct_answer" required>
            <option value="">Select</option>
            <?php foreach (['A', 'B', 'C', 'D'] as $l): ?>
              <option value="<?= $l ?>" <?= $data['correct_answer'] === $l ? 'selected' : '' ?>>Option <?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('correct_answer') ?>
        </div>
        <div class="field">
          <label for="difficulty">Difficulty</label>
          <select class="select<?= $cls('difficulty') ?>" id="difficulty" name="difficulty" required>
            <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= $data['difficulty'] === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('difficulty') ?>
        </div>
      </div>
      <div class="form-actions">
        <a class="btn btn-secondary spacer" href="<?= e(url('examiner/questions.php')) ?>">Cancel</a>
        <?php if ($isEdit): ?>
          <button type="submit" class="btn btn-primary">Save changes</button>
        <?php else: ?>
          <button type="submit" name="next" value="another" class="btn btn-secondary">Save and add another</button>
          <button type="submit" name="next" value="list" class="btn btn-primary">Save question</button>
        <?php endif; ?>
      </div>
    </form>
    <?php
}

function difficultyPill(string $d): string
{
    $cls = ['easy' => 'pill-success', 'medium' => 'pill-warning', 'hard' => 'pill-danger'][$d] ?? 'pill-neutral';
    return '<span class="pill ' . $cls . '">' . e(ucfirst($d)) . '</span>';
}
