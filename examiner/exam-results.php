<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam-form.php';
requireRole(['examiner', 'admin']);

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT e.*, s.code, s.name AS subject_name FROM examinations e JOIN subjects s ON s.id = e.subject_id WHERE e.id = ?');
$stmt->execute([$id]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'Examination not found.');
    redirect('examiner/exams.php');
}

// Sorting (whitelisted columns only)
$sorts = ['name' => 'u.full_name', 'score' => 'a.score', 'date' => 'a.submitted_at'];
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'score';
$dir = ($_GET['dir'] ?? ($sort === 'name' ? 'asc' : 'desc')) === 'asc' ? 'ASC' : 'DESC';

$stmt = $pdo->prepare(
    "SELECT a.id, a.score, a.total_questions, a.percentage, a.started_at, a.submitted_at, u.full_name, u.username
       FROM exam_attempts a JOIN users u ON u.id = a.candidate_id
      WHERE a.exam_id = ? AND a.is_submitted = 1
      ORDER BY {$sorts[$sort]} $dir, u.full_name ASC"
);
$stmt->execute([$id]);
$rows = $stmt->fetchAll();

$inProgress = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id = ? AND is_submitted = 0');
$inProgress->execute([$id]);
$inProgress = (int) $inProgress->fetchColumn();

$n = count($rows);
$pcts = array_map(fn($r) => (float) $r['percentage'], $rows);
$scores = array_map(fn($r) => (int) $r['score'], $rows);
$avg = $n ? array_sum($pcts) / $n : null;
$avgScore = $n ? array_sum($scores) / $n : null;
$pass = $n ? count(array_filter($pcts, fn($p) => $p >= 50)) / $n * 100 : null;

function sortLink(string $key, string $label, string $sort, string $dir, int $id): string
{
    $next = ($sort === $key && $dir === 'DESC') ? 'asc' : (($sort === $key) ? 'desc' : ($key === 'name' ? 'asc' : 'desc'));
    $arrow = $sort === $key ? ($dir === 'ASC' ? ' ↑' : ' ↓') : '';
    return '<a class="' . ($sort === $key ? 'is-sorted' : '') . '" href="' . e(url("examiner/exam-results.php?id=$id&sort=$key&dir=$next")) . '">' . e($label) . $arrow . '</a>';
}

$pageTitle = 'Exam results';
$pageHeading = $exam['title'];
$pageSubtitle = $exam['code'] . ' · ' . $exam['subject_name'] . ' · ' . $exam['num_questions'] . ' questions · ' . $exam['duration_minutes'] . ' minutes';
$activeNav = 'exams';
$pageActions = '<a class="btn btn-secondary" href="' . e(url('examiner/exams.php')) . '">' . icon('arrow-left') . 'All exams</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="banner"><?= icon('clock') ?><span>Window: <strong><?= e(fmtDate($exam['start_datetime'])) ?></strong> to <strong><?= e(fmtDate($exam['end_datetime'])) ?></strong></span><span style="margin-left:auto"><?= examStatusPill($exam) ?></span></div>

<div class="stats">
  <div class="stat"><div class="stat-label">Total candidates</div><div class="stat-value"><?= $n ?></div><div class="stat-meta"><?= $inProgress ? "<b>$inProgress</b> in progress now" : 'Submitted attempts' ?></div></div>
  <div class="stat"><div class="stat-label">Average score</div><div class="stat-value"><?= $n ? number_format($avg, 1) . '%' : '—' ?></div><div class="stat-meta"><?= $n ? number_format($avgScore, 1) . ' of ' . (int) $rows[0]['total_questions'] . ' correct' : 'No submissions yet' ?></div></div>
  <div class="stat"><div class="stat-label">Highest score</div><div class="stat-value" style="color:var(--success)"><?= $n ? number_format(max($pcts), 0) . '%' : '—' ?></div><div class="stat-meta"><?= $n ? max($scores) . ' correct' : '&nbsp;' ?></div></div>
  <div class="stat"><div class="stat-label">Lowest score</div><div class="stat-value" style="color:var(--danger)"><?= $n ? number_format(min($pcts), 0) . '%' : '—' ?></div><div class="stat-meta"><?= $n ? min($scores) . ' correct' : '&nbsp;' ?></div></div>
  <div class="stat"><div class="stat-label">Pass rate</div><div class="stat-value"><?= $n ? number_format($pass, 0) . '%' : '—' ?></div><div class="stat-meta">50% threshold</div></div>
</div>

<section class="section">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th class="sn">S/N</th>
          <th><?= sortLink('name', 'Candidate name', $sort, $dir, $id) ?></th>
          <th class="num"><?= sortLink('score', 'Score', $sort, $dir, $id) ?></th>
          <th class="num">Total</th>
          <th>Percentage</th>
          <th>Grade</th>
          <th>Time taken</th>
          <th><?= sortLink('date', 'Date taken', $sort, $dir, $id) ?></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $i => $r): $p = (float) $r['percentage']; $g = grade($p); ?>
        <tr>
          <td class="sn"><?= $i + 1 ?></td>
          <td class="strong"><?= e($r['full_name']) ?> <span class="muted small" style="font-weight:400">@<?= e($r['username']) ?></span></td>
          <td class="num strong"><?= (int) $r['score'] ?></td>
          <td class="num"><?= (int) $r['total_questions'] ?></td>
          <td class="nowrap"><span class="mini-bar <?= $p >= 50 ? 'pass' : 'fail' ?>"><span style="width:<?= $p ?>%"></span></span><?= number_format($p, 1) ?>%</td>
          <td><span class="pill <?= gradeClass($g) ?>"><?= $g ?></span></td>
          <td class="nowrap"><?= e(fmtDuration(strtotime($r['submitted_at']) - strtotime($r['started_at']))) ?></td>
          <td class="nowrap"><?= e(fmtDate($r['submitted_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$rows): ?>
      <div class="empty"><?= icon('chart', 28) ?><strong>No results yet</strong>Results appear here as candidates submit.</div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
