<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
requireRole('candidate');

$pdo = db();
$uid = getCurrentUser()['id'];
finalizeExpiredAttempts($uid);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM examinations e
      WHERE e.status = 'active' AND NOW() BETWEEN e.start_datetime AND e.end_datetime
        AND NOT EXISTS (SELECT 1 FROM exam_attempts a WHERE a.exam_id = e.id AND a.candidate_id = ? AND a.is_submitted = 1)"
);
$stmt->execute([$uid]);
$available = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) c, AVG(percentage) avg_pct, MAX(percentage) best FROM exam_attempts WHERE candidate_id = ? AND is_submitted = 1');
$stmt->execute([$uid]);
$agg = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT a.id, a.score, a.total_questions, a.percentage, a.submitted_at, e.title, s.code
       FROM exam_attempts a
       JOIN examinations e ON e.id = a.exam_id
       JOIN subjects s ON s.id = e.subject_id
      WHERE a.candidate_id = ? AND a.is_submitted = 1
      ORDER BY a.submitted_at DESC LIMIT 5"
);
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT e.title, e.id FROM exam_attempts a JOIN examinations e ON e.id = a.exam_id WHERE a.candidate_id = ? AND a.is_submitted = 0 LIMIT 1');
$stmt->execute([$uid]);
$inProgress = $stmt->fetch();

$user = getCurrentUser();
$pageTitle = 'Dashboard';
$pageHeading = 'Welcome, ' . $user['full_name'];
$pageSubtitle = 'Good luck with your examinations.';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($inProgress): ?>
  <div class="alert alert-warning">
    <?= icon('clock', 16) ?><span>You have an exam in progress: <strong><?= e($inProgress['title']) ?></strong>. The timer is still running.</span>
    <a class="btn btn-primary btn-sm" style="margin-left:auto" href="<?= e(url('candidate/take-exam.php?id=' . $inProgress['id'])) ?>">Resume exam</a>
  </div>
<?php endif; ?>

<div class="stats">
  <div class="stat">
    <div class="stat-label"><?= icon('play') ?>Available exams</div>
    <div class="stat-value stat-accent"><?= $available ?></div>
    <div class="stat-meta">Open for you to take now</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('check') ?>Completed exams</div>
    <div class="stat-value"><?= (int) $agg['c'] ?></div>
    <div class="stat-meta">Submitted and graded</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('award') ?>Average score</div>
    <div class="stat-value"><?= $agg['avg_pct'] !== null ? e(number_format((float) $agg['avg_pct'], 1)) . '%' : '—' ?></div>
    <div class="stat-meta"><?= $agg['best'] !== null ? 'Best: <b>' . e(number_format((float) $agg['best'], 0)) . '%</b>' : 'No results yet' ?></div>
  </div>
</div>

<section class="section">
  <div class="section-head"><h2>Quick links</h2></div>
  <div class="quick-links">
    <a class="quick-link" href="<?= e(url('candidate/available-exams.php')) ?>"><span class="ql-icon"><?= icon('play', 18) ?></span><span><strong>Take exam</strong><span class="small"><?= $available ?> exam<?= $available === 1 ? '' : 's' ?> open now</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
    <a class="quick-link" href="<?= e(url('candidate/my-results.php')) ?>"><span class="ql-icon"><?= icon('award', 18) ?></span><span><strong>View my results</strong><span class="small">Scores, grades and history</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
  </div>
</section>

<section class="section">
  <div class="section-head"><h2>Recent results</h2></div>
  <?php if (!$recent): ?>
    <div class="card card-flat empty"><?= icon('award', 28) ?><strong>No results yet</strong>Your scores appear here after you submit an exam.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Examination</th><th>Subject</th><th class="num">Score</th><th>Grade</th><th>Date</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): $g = grade((float) $r['percentage']); $pass = $r['percentage'] >= 50; ?>
        <tr>
          <td class="strong"><?= e($r['title']) ?></td>
          <td><span class="pill pill-neutral pill-mono"><?= e($r['code']) ?></span></td>
          <td class="num nowrap"><span class="mini-bar <?= $pass ? 'pass' : 'fail' ?>"><span style="width:<?= (float) $r['percentage'] ?>%"></span></span><?= (int) $r['score'] ?>/<?= (int) $r['total_questions'] ?></td>
          <td><span class="pill <?= gradeClass($g) ?>"><?= $g ?></span></td>
          <td class="nowrap"><?= e(fmtDate($r['submitted_at'], 'j M Y')) ?></td>
          <td class="row-actions"><a href="<?= e(url('candidate/result.php?id=' . $r['id'])) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
