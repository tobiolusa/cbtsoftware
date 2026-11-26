<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = db();

$overall = $pdo->query(
    'SELECT COUNT(*) total, AVG(percentage) avg_pct, SUM(percentage >= 50) passed,
            COUNT(DISTINCT candidate_id) candidates
       FROM exam_attempts WHERE is_submitted = 1'
)->fetch();
$passRate = $overall['total'] ? $overall['passed'] / $overall['total'] * 100 : null;

$exams = $pdo->query(
    "SELECT e.id, e.title, e.status, e.start_datetime, e.end_datetime, s.code, u.full_name AS examiner,
            COUNT(a.id) AS submissions, AVG(a.percentage) AS avg_pct,
            MAX(a.percentage) AS best, MIN(a.percentage) AS worst, SUM(a.percentage >= 50) AS passed
       FROM examinations e
       JOIN subjects s ON s.id = e.subject_id
       LEFT JOIN users u ON u.id = e.created_by
       LEFT JOIN exam_attempts a ON a.exam_id = e.id AND a.is_submitted = 1
      GROUP BY e.id
      ORDER BY e.start_datetime DESC"
)->fetchAll();

$grades = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach ($pdo->query('SELECT percentage FROM exam_attempts WHERE is_submitted = 1')->fetchAll(PDO::FETCH_COLUMN) as $p) {
    $grades[grade((float) $p)]++;
}
$maxGrade = max(1, max($grades));

$bySubject = $pdo->query(
    'SELECT s.code, s.name, COUNT(a.id) n, AVG(a.percentage) avg_pct
       FROM subjects s
       LEFT JOIN examinations e ON e.subject_id = s.id
       LEFT JOIN exam_attempts a ON a.exam_id = e.id AND a.is_submitted = 1
      GROUP BY s.id ORDER BY s.code'
)->fetchAll();

$pageTitle = 'Reports';
$pageSubtitle = 'Examination performance across the whole system.';
$activeNav = 'reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat"><div class="stat-label">Submissions</div><div class="stat-value"><?= (int) $overall['total'] ?></div><div class="stat-meta">By <b><?= (int) $overall['candidates'] ?></b> candidates</div></div>
  <div class="stat"><div class="stat-label">Average score</div><div class="stat-value"><?= $overall['avg_pct'] !== null ? number_format((float) $overall['avg_pct'], 1) . '%' : '—' ?></div><div class="stat-meta">All graded attempts</div></div>
  <div class="stat"><div class="stat-label">Pass rate</div><div class="stat-value"><?= $passRate !== null ? number_format($passRate, 1) . '%' : '—' ?></div><div class="stat-meta">Score of 50% or more</div></div>
  <div class="stat"><div class="stat-label">Examinations</div><div class="stat-value"><?= count($exams) ?></div><div class="stat-meta">Scheduled in total</div></div>
</div>

<div class="two-col section">
  <div class="card">
    <div class="card-title">Grade distribution</div>
    <div class="dist">
      <?php foreach ($grades as $g => $n): ?>
        <div class="dist-row"><span><span class="pill <?= gradeClass($g) ?>"><?= $g ?></span></span><span class="bar"><span style="width:<?= $n / $maxGrade * 100 ?>%"></span></span><span class="v"><?= $n ?></span></div>
      <?php endforeach; ?>
    </div>
    <p class="muted small" style="margin-top:14px">A ≥ 70% · B 60–69% · C 50–59% · D 40–49% · F below 40%</p>
  </div>
  <div class="card">
    <div class="card-title">Average score by subject</div>
    <div class="dist">
      <?php foreach ($bySubject as $s): ?>
        <div class="dist-row" title="<?= e($s['name']) ?>"><span class="pill pill-neutral pill-mono"><?= e($s['code']) ?></span><span class="bar"><span style="width:<?= (float) $s['avg_pct'] ?>%"></span></span><span class="v"><?= $s['avg_pct'] !== null ? number_format((float) $s['avg_pct'], 0) . '%' : '—' ?></span></div>
      <?php endforeach; ?>
    </div>
    <p class="muted small" style="margin-top:14px">Subjects with no submissions show a dash.</p>
  </div>
</div>

<section class="section">
  <div class="section-head"><h2>By examination</h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Examination</th><th>Subject</th><th>Examiner</th><th class="num">Submissions</th><th class="num">Average</th><th class="num">Highest</th><th class="num">Lowest</th><th class="num">Pass rate</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($exams as $x): $n = (int) $x['submissions']; ?>
        <tr>
          <td class="strong"><?= e($x['title']) ?></td>
          <td><span class="pill pill-neutral pill-mono"><?= e($x['code']) ?></span></td>
          <td><?= e($x['examiner'] ?? '—') ?></td>
          <td class="num"><?= $n ?></td>
          <td class="num"><?= $n ? number_format((float) $x['avg_pct'], 1) . '%' : '—' ?></td>
          <td class="num"><?= $n ? number_format((float) $x['best'], 0) . '%' : '—' ?></td>
          <td class="num"><?= $n ? number_format((float) $x['worst'], 0) . '%' : '—' ?></td>
          <td class="num"><?= $n ? number_format($x['passed'] / $n * 100, 0) . '%' : '—' ?></td>
          <td class="row-actions"><a href="<?= e(url('examiner/exam-results.php?id=' . $x['id'])) ?>">Details</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$exams): ?><div class="empty"><strong>No examinations yet</strong></div><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
