<?php
/**
 * POST handler: grade and close an attempt, then show the result.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam.php';
requireRole('candidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('candidate/my-results.php');
}
requireCsrf();

$attempt = findAttemptById((int) ($_POST['attempt_id'] ?? 0));
if (!$attempt || (int) $attempt['candidate_id'] !== getCurrentUser()['id']) {
    flash('error', 'Exam attempt not found.');
    redirect('candidate/available-exams.php');
}

$wasSubmitted = (int) $attempt['is_submitted'] === 1;
gradeAttempt((int) $attempt['id']);
if (!$wasSubmitted) {
    flash('success', 'Your exam was submitted successfully.');
}
redirect('candidate/result.php?id=' . $attempt['id']);
