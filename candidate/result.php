<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
requireRole('candidate');

$uid = getCurrentUser()['id'];
$stmt = db()->prepare(
    'SELECT a.*, e.title, e.end_datetime, e.duration_minutes, s.code, s.name AS subject_name
       FROM exam_attempts a
       JOIN examinations e ON e.id = a.exam_id
       JOIN subjects s ON s.id = e.subject_id
      WHERE a.id = ? AND a.candidate_id = ?'
);
$stmt->execute([(int) ($_GET['id'] ?? 0), $uid]);
$r = $stmt->fetch();
if (!$r) {
    flash('error', 'Result not found.');
    redirect('candidate/my-results.php');
}
if (!(int) $r['is_submitted']) {
    redirect('candidate/take-exam.php?id=' . $r['exam_id']);
}

$pct = (float) $r['percentage'];
$g = grade($pct);
$pass = $pct >= 50;
$taken = strtotime($r['submitted_at']) - strtotime($r['started_at']);
$taken = min($taken, $r['duration_minutes'] * 60); // auto-submits may land a few seconds late
$answered = db()->prepare('SELECT COUNT(*) FROM responses WHERE attempt_id = ? AND selected_answer IS NOT NULL');
$answered->execute([$r['id']]);
$answered = (int) $answered->fetchColumn();

// Answer review is only shown once the exam window has closed, so answers cannot leak to others.
$windowClosed = time() > strtotime($r['end_datetime']);
$review = [];
if ($windowClosed) {
    $q = db()->prepare(
        'SELECT qo.display_order, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_answer, r.selected_answer
           FROM question_order qo
           JOIN questions q ON q.id = qo.question_id
           LEFT JOIN responses r ON r.attempt_id = qo.attempt_id AND r.question_id = qo.question_id
          WHERE qo.attempt_id = ? ORDER BY qo.display_order'
    );
    $q->execute([$r['id']]);
    $review = $q->fetchAll();
}

$circ = 2 * M_PI * 86;
$color = $pass ? 'var(--success)' : 'var(--danger)';

$pageTitle = 'Result';
$pageHeading = $r['title'];
$pageSubtitle = $r['code'] . ' · ' . $r['subject_name'];
$activeNav = 'results';
$pageActions = '<a class="btn btn-primary" href="' . e(url('dashboard/candidate.php')) . '">Back to dashboard</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="result-layout">
  <div class="card">
    <div class="score-ring">
      <svg viewBox="0 0 200 200" aria-hidden="true">
        <circle class="track" cx="100" cy="100" r="86" fill="none" stroke-width="14"/>
        <circle class="bar" cx="100" cy="100" r="86" fill="none" stroke="<?= $color ?>" stroke-width="14" stroke-linecap="round"
                stroke-dasharray="<?= $circ ?>" stroke-dashoffset="<?= $circ ?>" data-offset="<?= $circ * (1 - $pct / 100) ?>"/>
      </svg>
      <div class="center">
        <div class="pct"><?= number_format($pct, 0) ?>%</div>
        <div class="lbl"><?= (int) $r['score'] ?> of <?= (int) $r['total_questions'] ?> correct</div>
      </div>
    </div>
    <p class="result-verdict" style="color:<?= $color ?>"><?= $pass ? 'Passed' : 'Below pass mark' ?></p>
  </div>

  <div class="card">
    <div class="card-title">Summary</div>
    <dl class="facts" style="margin:0">
      <div><dt>Score</dt><dd><?= (int) $r['score'] ?> out of <?= (int) $r['total_questions'] ?></dd></div>
      <div><dt>Percentage</dt><dd><?= number_format($pct, 2) ?>%</dd></div>
      <div><dt>Grade</dt><dd><span class="pill <?= gradeClass($g) ?>" style="font-size:15px;padding:2px 12px"><?= $g ?></span></dd></div>
      <div><dt>Time taken</dt><dd><?= e(fmtDuration($taken)) ?></dd></div>
      <div><dt>Answered</dt><dd><?= $answered ?> / <?= (int) $r['total_questions'] ?></dd></div>
      <div><dt>Submitted</dt><dd style="font-size:14px"><?= e(fmtDate($r['submitted_at'])) ?></dd></div>
    </dl>
    <div style="margin-top:20px">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px"><span class="muted">Score</span><span class="muted">Pass mark 50%</span></div>
      <div class="scorebar <?= $pass ? 'pass' : 'fail' ?>"><span style="width:<?= $pct ?>%"></span></div>
    </div>
    <p class="muted small" style="margin-top:16px">Grading scale: A ≥ 70% · B 60–69% · C 50–59% · D 40–49% · F below 40%</p>
  </div>
</div>

<section class="section">
  <div class="section-head"><h2>Answer review</h2></div>
  <?php if (!$windowClosed): ?>
    <div class="banner"><?= icon('info') ?><span>Correct answers will be available after the exam closes on <strong><?= e(fmtDate($r['end_datetime'])) ?></strong>.</span></div>
  <?php else: ?>
    <div class="card">
      <ol class="review-list">
        <?php foreach ($review as $q): ?>
          <li class="review-item">
            <div class="review-q"><span class="n"><?= (int) $q['display_order'] ?>.</span><span><?= e($q['question_text']) ?></span>
              <span style="margin-left:auto">
                <?php if ($q['selected_answer'] === null): ?><span class="pill pill-warning">Unanswered</span>
                <?php elseif ($q['selected_answer'] === $q['correct_answer']): ?><span class="pill pill-success"><?= icon('check', 12) ?>Correct</span>
                <?php else: ?><span class="pill pill-danger"><?= icon('x', 12) ?>Wrong</span><?php endif; ?>
              </span>
            </div>
            <div class="review-opts">
              <?php foreach (['A', 'B', 'C', 'D'] as $l):
                $cls = $l === $q['correct_answer'] ? 'correct' : ($l === $q['selected_answer'] ? 'wrong' : ''); ?>
                <div class="review-opt <?= $cls ?>"><b><?= $l ?></b><span><?= e($q['option_' . strtolower($l)]) ?></span>
                  <?php if ($l === $q['selected_answer']): ?><span class="small" style="margin-left:auto">Your answer</span><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
