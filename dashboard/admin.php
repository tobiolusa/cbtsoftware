<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = db();
$roles = $pdo->query("SELECT role, COUNT(*) c FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalUsers = array_sum($roles);
$totalQuestions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
$totalSubjects = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
$totalExams = (int) $pdo->query('SELECT COUNT(*) FROM examinations')->fetchColumn();
$activeExams = (int) $pdo->query("SELECT COUNT(*) FROM examinations WHERE status = 'active' AND NOW() BETWEEN start_datetime AND end_datetime")->fetchColumn();
$attempts = $pdo->query('SELECT COUNT(*) total, AVG(percentage) avg_pct FROM exam_attempts WHERE is_submitted = 1')->fetch();

$recent = $pdo->query(
    "SELECT a.score, a.total_questions, a.percentage, a.submitted_at, u.full_name, e.title
       FROM exam_attempts a
       JOIN users u ON u.id = a.candidate_id
       JOIN examinations e ON e.id = a.exam_id
      WHERE a.is_submitted = 1
      ORDER BY a.submitted_at DESC LIMIT 6"
)->fetchAll();

$user = getCurrentUser();
$pageTitle = 'Dashboard';
$pageHeading = 'Welcome, ' . $user['full_name'];
$pageSubtitle = 'Here is an overview of the system.';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat">
    <div class="stat-label"><?= icon('users') ?>Total users</div>
    <div class="stat-value"><?= $totalUsers ?></div>
    <div class="stat-meta"><b><?= (int) ($roles['admin'] ?? 0) ?></b> admin · <b><?= (int) ($roles['examiner'] ?? 0) ?></b> examiners · <b><?= (int) ($roles['candidate'] ?? 0) ?></b> candidates</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('list') ?>Questions in bank</div>
    <div class="stat-value"><?= $totalQuestions ?></div>
    <div class="stat-meta">Across <b><?= $totalSubjects ?></b> subjects</div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= icon('clipboard') ?>Total examinations</div>
    <div class="stat-value"><?= $totalExams ?></div>
    <div class="stat-meta"><b><?= (int) $attempts['total'] ?></b> submissions graded</div>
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
    <a class="quick-link" href="<?= e(url('admin/users.php')) ?>"><span class="ql-icon"><?= icon('users', 18) ?></span><span><strong>Manage users</strong><span class="small">Create, edit and deactivate accounts</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
    <a class="quick-link" href="<?= e(url('admin/subjects.php')) ?>"><span class="ql-icon"><?= icon('book', 18) ?></span><span><strong>Manage subjects</strong><span class="small">Courses that questions belong to</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
    <a class="quick-link" href="<?= e(url('admin/reports.php')) ?>"><span class="ql-icon"><?= icon('chart', 18) ?></span><span><strong>View reports</strong><span class="small">Performance across all exams</span></span><span class="ql-arrow"><?= icon('arrow') ?></span></a>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <h2>Recent submissions</h2>
    <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-secondary btn-sm">All reports</a>
  </div>
  <?php if (!$recent): ?>
    <div class="card card-flat empty"><?= icon('clipboard', 28) ?><strong>No submissions yet</strong>Results appear here once candidates finish an exam.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Candidate</th><th>Examination</th><th class="num">Score</th><th>Grade</th><th>Submitted</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): $g = grade((float) $r['percentage']); ?>
        <tr>
          <td class="strong"><?= e($r['full_name']) ?></td>
          <td><?= e($r['title']) ?></td>
          <td class="num"><?= (int) $r['score'] ?>/<?= (int) $r['total_questions'] ?> <span class="muted">· <?= e(number_format((float) $r['percentage'], 0)) ?>%</span></td>
          <td><span class="pill <?= gradeClass($g) ?>"><?= $g ?></span></td>
          <td class="nowrap"><?= e(fmtDate($r['submitted_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
