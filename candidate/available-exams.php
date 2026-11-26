<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
requireRole('candidate');

$uid = getCurrentUser()['id'];
finalizeExpiredAttempts($uid);

// Open exams the candidate has not submitted. In-progress attempts are listed for resuming.
$stmt = db()->prepare(
    "SELECT e.*, s.code, s.name AS subject_name, a.id AS attempt_id, a.started_at
       FROM examinations e
       JOIN subjects s ON s.id = e.subject_id
       LEFT JOIN exam_attempts a ON a.exam_id = e.id AND a.candidate_id = ?
      WHERE (a.id IS NULL AND e.status = 'active' AND NOW() BETWEEN e.start_datetime AND e.end_datetime)
         OR (a.id IS NOT NULL AND a.is_submitted = 0)
      ORDER BY a.id IS NULL, e.end_datetime ASC"
);
$stmt->execute([$uid]);
$exams = $stmt->fetchAll();

$pageTitle = 'Available exams';
$pageSubtitle = 'Examinations open to you right now. Each can be taken once.';
$activeNav = 'available';
require __DIR__ . '/../includes/header.php';
?>
<?php if (!$exams): ?>
  <div class="card card-flat empty"><?= icon('play', 28) ?><strong>No exams are open right now</strong>Check back when your examiner opens the next one, or <a href="<?= e(url('candidate/my-results.php')) ?>">view your results</a>.</div>
<?php else: ?>
<div class="exam-grid">
  <?php foreach ($exams as $x): $resuming = $x['attempt_id'] !== null; ?>
    <article class="card exam-card">
      <div>
        <div class="exam-subject"><?= e($x['code']) ?> · <?= e($x['subject_name']) ?></div>
        <h3><?= e($x['title']) ?></h3>
      </div>
      <dl class="exam-meta" style="margin:0">
        <div><dt>Questions</dt><dd><?= (int) $x['num_questions'] ?></dd></div>
        <div><dt>Duration</dt><dd><?= (int) $x['duration_minutes'] ?> min</dd></div>
      </dl>
      <?php if ($resuming):
        $left = max(0, strtotime($x['started_at']) + $x['duration_minutes'] * 60 - time()); ?>
        <div class="closes" style="color:var(--warning-text)"><?= icon('clock', 14) ?>In progress · about <?= ceil($left / 60) ?> min left</div>
        <a class="btn btn-primary btn-block" href="<?= e(url('candidate/take-exam.php?id=' . $x['id'])) ?>">Resume exam <?= icon('arrow') ?></a>
      <?php else: ?>
        <div class="closes"><?= icon('clock', 14) ?>Closes <?= e(fmtDate($x['end_datetime'])) ?></div>
        <button type="button" class="btn btn-primary btn-block" data-open-modal="start-<?= (int) $x['id'] ?>">Start exam <?= icon('arrow') ?></button>
      <?php endif; ?>
    </article>

    <?php if (!$resuming): ?>
    <div class="modal" id="start-<?= (int) $x['id'] ?>" role="dialog" aria-modal="true" aria-labelledby="start-title-<?= (int) $x['id'] ?>" data-dismissable hidden>
      <form class="modal-card" method="post" action="<?= e(url('candidate/take-exam.php')) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="exam_id" value="<?= (int) $x['id'] ?>">
        <div class="modal-head">
          <h3 id="start-title-<?= (int) $x['id'] ?>">Start examination?</h3>
          <button type="button" class="icon-btn" data-close-modal aria-label="Close"><?= icon('x', 16) ?></button>
        </div>
        <div class="modal-body">
          <p>You are about to start <strong><?= e($x['title']) ?></strong>. You will have <strong><?= (int) $x['duration_minutes'] ?> minutes</strong>.</p>
          <p>Once started, the timer cannot be paused. Proceed?</p>
        </div>
        <dl class="modal-facts">
          <div><dt>Questions</dt><dd><?= (int) $x['num_questions'] ?></dd></div>
          <div><dt>Time allowed</dt><dd><?= (int) $x['duration_minutes'] ?> minutes</dd></div>
          <div><dt>Attempts</dt><dd>One</dd></div>
        </dl>
        <div class="modal-foot">
          <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
          <button type="submit" class="btn btn-primary">Start now</button>
        </div>
      </form>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
