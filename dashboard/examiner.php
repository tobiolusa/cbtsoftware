<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('examiner');

$pdo = db();
$uid = getCurrentUser()['id'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE created_by = ?');
$stmt->execute([$uid]);
$myQuestions = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM examinations WHERE created_by = ?');
$stmt->execute([$uid]);
$myExams = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM examinations WHERE created_by = ? AND status = 'active' AND NOW() BETWEEN start_datetime AND end_datetime");
$stmt->execute([$uid]);
$activeExams = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT e.id, e.title, e.start_datetime, e.end_datetime, e.status, s.code,
            COUNT(a.id) AS submissions, AVG(a.percentage) AS avg_pct
       FROM examinations e
       JOIN subjects s ON s.id = e.subject_id
       LEFT JOIN exam_attempts a ON a.exam_id = e.id AND a.is_submitted = 1
      WHERE e.created_by = ?
      GROUP BY e.id
      ORDER BY e.end_datetime DESC LIMIT 6"
);
$stmt->execute([$uid]);
$exams = $stmt->fetchAll();

$user = getCurrentUser();
$pageTitle = 'Dashboard';
$pageHeading = 'Welcome, ' . $user['full_name'];
$pageSubtitle = 'Manage your question bank and examinations.';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat">
    <div class="stat-label"><?= icon('list') ?>My questions</div>
    <div class="stat-value"><?= $myQuestions ?></div>
    <div class="stat-meta">Authored by you</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('clipboard') ?>My examinations</div>
    <div class="stat-value"><?= $myExams ?></div>
    <div class="stat-meta">Created by you</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('play') ?>Active examinations</div>
    <div class="stat-value stat-accent"><?= $activeExams ?></div>
    <div class="stat-meta">Open to candidates now</div>
  </div>
</div>

<section class="section">
  <div class="section-head"><h2>Quick links</h2></div>
  <div class="quick-links">
    <a class="quick-link" href="<?= e(url('examiner/add-question.php')) ?>"><span class="ql-icon"><?= icon('plus', 18) ?></span><span><strong>Add question</strong><span class="small">Grow the question bank</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
    <a class="quick-link" href="<?= e(url('examiner/create-exam.php')) ?>"><span class="ql-icon"><?= icon('clipboard', 18) ?></span><span><strong>Create exam</strong><span class="small">Schedule a timed examination</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
    <a class="quick-link" href="<?= e(url('examiner/exams.php')) ?>"><span class="ql-icon"><?= icon('chart', 18) ?></span><span><strong>View results</strong><span class="small">Scores and pass rates per exam</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <h2>My examinations</h2>
    <a href="<?= e(url('examiner/exams.php')) ?>" class="btn btn-secondary btn-sm">View all</a>
  </div>
  <?php if (!$exams): ?>
    <div class="card card-flat empty"><?= icon('clipboard', 28) ?><strong>No examinations yet</strong><a href="<?= e(url('examiner/create-exam.php')) ?>">Create your first exam</a></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Subject</th><th>Window</th><th class="num">Submissions</th><th class="num">Average</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($exams as $x): ?>
        <tr>
          <td class="strong"><?= e($x['title']) ?></td>
          <td><span class="pill pill-neutral pill-mono"><?= e($x['code']) ?></span></td>
          <td class="nowrap"><?= e(fmtDate($x['start_datetime'], 'j M')) ?> – <?= e(fmtDate($x['end_datetime'], 'j M Y')) ?></td>
          <td class="num"><?= (int) $x['submissions'] ?></td>
          <td class="num"><?= $x['avg_pct'] !== null ? e(number_format((float) $x['avg_pct'], 1)) . '%' : '—' ?></td>
          <td class="row-actions"><a href="<?= e(url('examiner/exam-results.php?id=' . $x['id'])) ?>">Results</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
