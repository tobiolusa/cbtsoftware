<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/question-form.php';
requireRole(['examiner', 'admin']);

$pdo = db();
$subjects = questionSubjects();
$subjectId = (int) ($_GET['subject'] ?? 0);
$difficulty = input('difficulty', 'GET');
if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) $difficulty = '';
$mine = isset($_GET['mine']) && $_GET['mine'] === '1';

$where = [];
$params = [];
if ($subjectId) { $where[] = 'q.subject_id = ?'; $params[] = $subjectId; }
if ($difficulty) { $where[] = 'q.difficulty = ?'; $params[] = $difficulty; }
if ($mine) { $where[] = 'q.created_by = ?'; $params[] = getCurrentUser()['id']; }

$stmt = $pdo->prepare(
    'SELECT q.id, q.question_text, q.difficulty, q.correct_answer, s.code, u.full_name AS author
       FROM questions q
       JOIN subjects s ON s.id = q.subject_id
       LEFT JOIN users u ON u.id = q.created_by
     ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
      ORDER BY s.code, q.id'
);
$stmt->execute($params);
$questions = $stmt->fetchAll();

$truncate = fn(string $t) => mb_strlen($t) > 80 ? mb_substr($t, 0, 80) . '…' : $t;

$pageTitle = 'Question bank';
$pageSubtitle = 'Multiple-choice questions used to build examinations.';
$activeNav = 'questions';
$pageActions = '<a class="btn btn-secondary" href="' . e(url('examiner/import-questions.php')) . '">' . icon('upload') . 'Bulk upload</a>'
    . '<a class="btn btn-primary" href="' . e(url('examiner/add-question.php')) . '">' . icon('plus') . 'Add new question</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form method="get">
    <label class="chip-select">Subject
      <select name="subject" data-autosubmit>
        <option value="">All</option>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= (int) $s['id'] ?>" <?= $subjectId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['code']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="chip-select">Difficulty
      <select name="difficulty" data-autosubmit>
        <option value="">All</option>
        <?php foreach (['easy', 'medium', 'hard'] as $d): ?>
          <option value="<?= $d ?>" <?= $difficulty === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="chip-select">Author
      <select name="mine" data-autosubmit>
        <option value="">Everyone</option>
        <option value="1" <?= $mine ? 'selected' : '' ?>>Only mine</option>
      </select>
    </label>
    <?php if ($subjectId || $difficulty || $mine): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('examiner/questions.php')) ?>">Clear filters</a><?php endif; ?>
    <noscript><button class="btn btn-secondary btn-sm">Apply</button></noscript>
  </form>
  <span class="count"><?= count($questions) ?> question<?= count($questions) === 1 ? '' : 's' ?></span>
</div>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th class="sn">S/N</th><th>Question</th><th>Subject</th><th>Difficulty</th><th>Answer</th><th class="num">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($questions as $i => $q): ?>
      <tr>
        <td class="sn"><?= $i + 1 ?></td>
        <td class="strong" title="<?= e($q['question_text']) ?>" style="max-width:460px"><?= e($truncate($q['question_text'])) ?></td>
        <td><span class="pill pill-neutral pill-mono"><?= e($q['code']) ?></span></td>
        <td><?= difficultyPill($q['difficulty']) ?></td>
        <td><span class="pill pill-info"><?= e($q['correct_answer']) ?></span></td>
        <td>
          <div class="row-actions">
            <a href="<?= e(url('examiner/edit-question.php?id=' . $q['id'])) ?>">Edit</a>
            <form method="post" action="<?= e(url('examiner/delete-question.php')) ?>" data-confirm="Delete this question? It will be removed from the question bank permanently." data-confirm-title="Delete question" data-confirm-ok="Delete" data-confirm-danger="1">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
              <button type="submit" class="link-btn danger">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$questions): ?>
    <div class="empty"><?= icon('list', 28) ?><strong>No questions match</strong>Change the filters or <a href="<?= e(url('examiner/add-question.php')) ?>">add a question</a>.</div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
