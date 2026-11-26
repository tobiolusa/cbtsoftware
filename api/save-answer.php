<?php
/**
 * AJAX: save one answer immediately.
 * POST attempt_id, question_id, selected_answer (A-D, or empty to clear)
 * Header X-CSRF-Token (or csrf_token field).
 * Response: {"status":"saved"} | {"status":"expired"|"submitted"|"error","message":...}
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['status' => 'error', 'message' => 'POST required.']);
}
if (!isLoggedIn() || ($_SESSION['user']['role'] ?? '') !== 'candidate') {
    respond(401, ['status' => 'error', 'message' => 'Not signed in.']);
}
if (!verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''))) {
    respond(419, ['status' => 'error', 'message' => 'Session expired. Reload the page.']);
}

$attemptId = (int) ($_POST['attempt_id'] ?? 0);
$questionId = (int) ($_POST['question_id'] ?? 0);
$answer = strtoupper(trim((string) ($_POST['selected_answer'] ?? '')));
if ($answer !== '' && !in_array($answer, ['A', 'B', 'C', 'D'], true)) {
    respond(422, ['status' => 'error', 'message' => 'Invalid answer.']);
}

$attempt = findAttemptById($attemptId);
if (!$attempt || (int) $attempt['candidate_id'] !== $_SESSION['user']['id']) {
    respond(403, ['status' => 'error', 'message' => 'Attempt not found.']);
}
if ((int) $attempt['is_submitted'] === 1) {
    respond(409, ['status' => 'submitted', 'message' => 'This exam has already been submitted.']);
}
if (remainingSeconds($attempt) <= 0 && time() > strtotime($attempt['started_at']) + $attempt['duration_minutes'] * 60 + EXAM_GRACE_SECONDS) {
    respond(409, ['status' => 'expired', 'message' => 'Time is up.']);
}

// The question must belong to this attempt's randomised set.
$chk = db()->prepare('SELECT COUNT(*) FROM question_order WHERE attempt_id = ? AND question_id = ?');
$chk->execute([$attemptId, $questionId]);
if (!$chk->fetchColumn()) {
    respond(422, ['status' => 'error', 'message' => 'Question is not part of this exam.']);
}

db()->prepare(
    'INSERT INTO responses (attempt_id, question_id, selected_answer) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE selected_answer = VALUES(selected_answer)'
)->execute([$attemptId, $questionId, $answer === '' ? null : $answer]);

respond(200, ['status' => 'saved', 'remaining' => remainingSeconds($attempt)]);
