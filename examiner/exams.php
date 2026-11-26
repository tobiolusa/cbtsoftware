<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam-form.php';
requireRole(['examiner', 'admin']);

$pdo = db();

// Activate / deactivate (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE examinations SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
    $s = $pdo->prepare('SELECT title, status FROM examinations WHERE id = ?');
    $s->execute([$id]);
    if ($row = $s->fetch()) {
        flash('success', '"' . $row['title'] . '" is now ' . $row['status'] . '.');
    }
    redirect('examiner/exams.php');
}

$exams = $pdo->query(
    'SELECT e.*, s.code, s.name AS subject_name, u.full_name AS author,
            (SELECT COUNT(*) FROM exam_attempts a WHERE a.exam_id = e.id AND a.is_submitted = 1) AS submissions
       FROM examinations e
       JOIN subjects s ON s.id = e.subject_id
       LEFT JOIN users u ON u.id = e.created_by
      ORDER BY e.start_datetime DESC'
)->fetchAll();

$pageTitle = 'Examinations';
$pageSubtitle = 'Timed examinations and their availability windows.';
$activeNav = 'exams';
$pageActions = '<a class="btn btn-primary" href="' . e(url('examiner/create-exam.php')) . '">' . icon('plus') . 'Create exam</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Title</th><th>Subject</th><th class="num">Questions</th><th class="num">Duration</th><th>Start</th><th>End</th><th>Status</th><th class="num">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($exams as $x): ?>
      <tr>
        <td class="strong"><?= e($x['title']) ?><div class="muted small" style="font-weight:400">By <?= e($x['author'] ?? '—') ?> · <?= (int) $x['submissions'] ?> submission<?= $x['submissions'] == 1 ? '' : 's' ?></div></td>
        <td><span class="pill pill-neutral pill-mono" title="<?= e($x['subject_name']) ?>"><?= e($x['code']) ?></span></td>
        <td class="num"><?= (int) $x['num_questions'] ?></td>
        <td class="num nowrap"><?= (int) $x['duration_minutes'] ?> min</td>
        <td class="nowrap"><?= e(fmtDate($x['start_datetime'])) ?></td>
        <td class="nowrap"><?= e(fmtDate($x['end_datetime'])) ?></td>
        <td><?= examStatusPill($x) ?></td>
        <td>
          <div class="row-actions">
            <a href="<?= e(url('examiner/edit-exam.php?id=' . $x['id'])) ?>">Edit</a>
            <a href="<?= e(url('examiner/exam-results.php?id=' . $x['id'])) ?>">Results</a>
            <form method="post" data-confirm="<?= e(($x['status'] === 'active' ? 'Deactivate' : 'Activate') . ' "' . $x['title'] . '"?' . ($x['status'] === 'active' ? ' Candidates will no longer see it.' : '')) ?>" data-confirm-ok="<?= $x['status'] === 'active' ? 'Deactivate' : 'Activate' ?>" data-confirm-danger="<?= $x['status'] === 'active' ? '1' : '0' ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
              <button type="submit" class="link-btn<?= $x['status'] === 'active' ? ' danger' : '' ?>"><?= $x['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$exams): ?>
    <div class="empty"><?= icon('clipboard', 28) ?><strong>No examinations yet</strong><a href="<?= e(url('examiner/create-exam.php')) ?>">Create the first one</a>.</div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
