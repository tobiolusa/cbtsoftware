<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
requireRole('candidate');

$uid = getCurrentUser()['id'];
finalizeExpiredAttempts($uid);

$stmt = db()->prepare(
    'SELECT a.id, a.score, a.total_questions, a.percentage, a.submitted_at, e.title, s.code, s.name AS subject_name
       FROM exam_attempts a
       JOIN examinations e ON e.id = a.exam_id
       JOIN subjects s ON s.id = e.subject_id
      WHERE a.candidate_id = ? AND a.is_submitted = 1
      ORDER BY a.submitted_at DESC'
);
$stmt->execute([$uid]);
$rows = $stmt->fetchAll();

$pageTitle = 'My results';
$pageSubtitle = 'Every examination you have completed.';
$activeNav = 'results';
require __DIR__ . '/../includes/header.php';
?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th class="sn">S/N</th><th>Exam title</th><th>Subject</th><th class="num">Score</th><th>Percentage</th><th>Grade</th><th>Date</th><th class="num">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): $p = (float) $r['percentage']; $g = grade($p); ?>
      <tr>
        <td class="sn"><?= $i + 1 ?></td>
        <td class="strong"><?= e($r['title']) ?></td>
        <td><span class="pill pill-neutral pill-mono" title="<?= e($r['subject_name']) ?>"><?= e($r['code']) ?></span></td>
        <td class="num"><?= (int) $r['score'] ?>/<?= (int) $r['total_questions'] ?></td>
        <td class="nowrap"><span class="mini-bar <?= $p >= 50 ? 'pass' : 'fail' ?>"><span style="width:<?= $p ?>%"></span></span><?= number_format($p, 1) ?>%</td>
        <td><span class="pill <?= gradeClass($g) ?>"><?= $g ?></span></td>
        <td class="nowrap"><?= e(fmtDate($r['submitted_at'], 'j M Y')) ?></td>
        <td class="row-actions"><a href="<?= e(url('candidate/result.php?id=' . $r['id'])) ?>">View details</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$rows): ?>
    <div class="empty"><?= icon('award', 28) ?><strong>No results yet</strong><a href="<?= e(url('candidate/available-exams.php')) ?>">Take an available exam</a> to see your score here.</div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
