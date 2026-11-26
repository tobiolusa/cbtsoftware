<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['examiner', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirect('examiner/questions.php');
}
requireCsrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = db();

// Refuse while a candidate has this question in an unfinished attempt.
$active = $pdo->prepare(
    'SELECT COUNT(*) FROM question_order qo JOIN exam_attempts a ON a.id = qo.attempt_id
      WHERE qo.question_id = ? AND a.is_submitted = 0'
);
$active->execute([$id]);
if ($active->fetchColumn() > 0) {
    flash('error', 'This question is part of an exam a candidate is taking right now. Try again after they submit.');
    redirect('examiner/questions.php');
}

// Questions that appear in graded attempts are kept so past results stay intact.
$used = $pdo->prepare('SELECT COUNT(*) FROM question_order WHERE question_id = ?');
$used->execute([$id]);
if ($used->fetchColumn() > 0) {
    flash('error', 'This question appears in submitted results and cannot be deleted. Edit it instead.');
    redirect('examiner/questions.php');
}

$del = $pdo->prepare('DELETE FROM questions WHERE id = ?');
$del->execute([$id]);
flash($del->rowCount() ? 'success' : 'error', $del->rowCount() ? 'Question deleted.' : 'Question not found.');
redirect('examiner/questions.php');
