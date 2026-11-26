<?php
/**
 * The exam-taking interface.
 *  POST exam_id  → start (or resume) the attempt, then redirect here with GET (no double-start on refresh).
 *  GET  id       → render the attempt. Questions, answers and timer are restored from the database.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
require_once __DIR__ . '/../includes/icons.php';
requireRole('candidate');

$uid = getCurrentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $examId = (int) ($_POST['exam_id'] ?? 0);
    $existing = findAttempt($examId, $uid);
    if (!$existing) {
        $exam = findOpenExam($examId);
        if (!$exam) {
            flash('error', 'That examination is not open right now.');
            redirect('candidate/available-exams.php');
        }
        startAttempt($exam, $uid);
    }
    redirect('candidate/take-exam.php?id=' . $examId);
}

$examId = (int) ($_GET['id'] ?? 0);
$attempt = findAttempt($examId, $uid);
if (!$attempt) {
    flash('info', 'Start the exam from the list of available exams.');
    redirect('candidate/available-exams.php');
}
if ((int) $attempt['is_submitted'] === 1) {
    redirect('candidate/result.php?id=' . $attempt['id']);
}

$remaining = remainingSeconds($attempt);
if ($remaining <= 0) {
    gradeAttempt((int) $attempt['id']);
    flash('info', 'Your time ran out, so the exam was submitted automatically.');
    redirect('candidate/result.php?id=' . $attempt['id']);
}

$stmt = db()->prepare('SELECT e.title, s.code, s.name FROM examinations e JOIN subjects s ON s.id = e.subject_id WHERE e.id = ?');
$stmt->execute([$examId]);
$exam = $stmt->fetch();

$questions = array_map(fn($q) => [
    'id'       => (int) $q['id'],
    'text'     => $q['question_text'],
    'options'  => ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']],
    'selected' => $q['selected_answer'],
], attemptQuestions((int) $attempt['id']));

$payload = [
    'attemptId' => (int) $attempt['id'],
    'remaining' => $remaining,
    'saveUrl'   => url('api/save-answer.php'),
    'questions' => $questions,
];

header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($exam['title']) ?> · CBT System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
</head>
<body class="exam-body">
<div class="exam-shell" id="exam-app">
  <header class="exam-top">
    <img class="brand-logo brand-logo-sm" src="<?= e(url('assets/img/logo.png')) ?>" alt="Lead City University logo">
    <div class="exam-title">
      <strong><?= e($exam['title']) ?></strong>
      <span><?= e($exam['code']) ?> · <?= count($questions) ?> questions · <?= e(getCurrentUser()['full_name']) ?></span>
    </div>
    <div class="save-state" id="save-state"><span class="dot"></span><span id="save-text">All answers saved</span></div>
    <div class="timer" id="timer" role="timer" aria-live="off" aria-label="Time remaining"><?= icon('clock', 20) ?><span id="timer-text"><?= sprintf('%02d:%02d', intdiv($remaining, 60), $remaining % 60) ?></span></div>
  </header>

  <div class="exam-main">
    <aside class="card qnav-card" aria-label="Question navigation">
      <div class="qnav-head"><h4>Questions</h4><span id="answered-count">0 / <?= count($questions) ?></span></div>
      <div class="qnav" id="qnav"></div>
      <div class="qnav-progress">
        <div class="row"><span>Progress</span></div>
        <div class="scorebar"><span id="progress-bar" style="width:0;background:var(--success)"></span></div>
      </div>
      <div class="legend">
        <span><i class="lg-grey"></i>Not visited</span>
        <span><i class="lg-blue"></i>Current</span>
        <span><i class="lg-green"></i>Answered</span>
        <span><i class="lg-orange"></i>Skipped</span>
      </div>
      <button type="button" class="btn btn-secondary btn-block" id="btn-open-review" style="margin-top:16px"><?= icon('flag') ?>Review &amp; submit</button>
    </aside>

    <section class="card qpanel" id="question-panel" aria-live="polite">
      <div class="q-index"><span id="q-index">Question 1</span></div>
      <div class="q-text" id="q-text"></div>
      <div class="options" id="q-options" role="radiogroup" aria-labelledby="q-text"></div>
      <div class="q-foot">
        <button type="button" class="btn btn-secondary" id="btn-prev"><?= icon('arrow-left') ?>Previous</button>
        <button type="button" class="btn btn-ghost clear-btn" id="btn-clear" hidden>Clear answer</button>
        <button type="button" class="btn btn-primary" id="btn-next">Next</button>
      </div>
      <p class="kbd-hint">Shortcuts: <kbd>A</kbd>–<kbd>D</kbd> select · <kbd>←</kbd> <kbd>→</kbd> navigate</p>
    </section>

    <section class="card qpanel review-panel" id="review-panel" hidden>
      <h2>Review before you submit</h2>
      <p class="muted">Check your progress. You can go back to any question while time remains.</p>
      <div class="review-stats">
        <div class="stat"><div class="stat-label">Total questions</div><div class="stat-value" id="rv-total">0</div></div>
        <div class="stat"><div class="stat-label">Answered</div><div class="stat-value" style="color:var(--success)" id="rv-answered">0</div></div>
        <div class="stat"><div class="stat-label">Unanswered</div><div class="stat-value" style="color:var(--warning)" id="rv-unanswered">0</div></div>
      </div>
      <div id="rv-missing">
        <div class="label">Unanswered questions — click to go back</div>
        <div class="unanswered-list" id="rv-list"></div>
      </div>
      <div class="all-done" id="rv-done" hidden><?= icon('check') ?>You have answered every question.</div>
      <div class="q-foot">
        <button type="button" class="btn btn-secondary" id="btn-back-to-questions"><?= icon('arrow-left') ?>Back to questions</button>
        <button type="button" class="btn btn-success btn-lg" id="btn-submit"><?= icon('check') ?>Submit exam</button>
      </div>
    </section>
  </div>

  <form method="post" action="<?= e(url('candidate/submit-exam.php')) ?>" id="submit-form" hidden>
    <?= csrfField() ?>
    <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">
    <input type="hidden" name="blur_count" id="blur-count" value="0">
  </form>
</div>

<div class="fs-gate" id="fs-gate" role="dialog" aria-modal="true" aria-labelledby="fs-title" hidden>
  <div class="fs-card">
    <img class="brand-logo" src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="64" height="64">
    <h2 id="fs-title">This exam runs in full screen</h2>
    <p id="fs-text">Your exam will open in full screen. Do not leave full screen or switch tabs until you submit — every exit is recorded.</p>
    <button type="button" class="btn btn-primary btn-lg" id="btn-fullscreen"><?= icon('play') ?><span id="fs-btn-text">Enter full screen and begin</span></button>
    <p class="fs-note muted">The timer is already running.</p>
  </div>
</div>

<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" hidden>
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="confirm-title">Are you sure?</h3>
      <button type="button" class="icon-btn" data-modal-cancel aria-label="Close"><?= icon('x', 16) ?></button>
    </div>
    <p class="modal-body" id="confirm-text"></p>
    <div class="modal-foot">
      <button type="button" class="btn btn-secondary" data-modal-cancel>Keep working</button>
      <button type="button" class="btn btn-primary" id="confirm-ok">Confirm</button>
    </div>
  </div>
</div>

<script type="application/json" id="exam-data"><?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
