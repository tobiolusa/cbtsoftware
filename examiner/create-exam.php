<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam-form.php';
requireRole(['examiner', 'admin']);

$errors = [];
$data = [
    'title' => '', 'subject_id' => 0, 'num_questions' => 10, 'duration_minutes' => 30,
    'start_datetime' => date('Y-m-d\TH:00', strtotime('+1 hour')),
    'end_datetime' => date('Y-m-d\TH:00', strtotime('+7 days')),
    'status' => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$errors, $data] = validateExamForm();
    if (!$errors) {
        db()->prepare(
            "INSERT INTO examinations (title, subject_id, num_questions, duration_minutes, start_datetime, end_datetime, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, 'active', ?)"
        )->execute([
            $data['title'], $data['subject_id'], $data['num_questions'], $data['duration_minutes'],
            $data['start_sql'], $data['end_sql'], getCurrentUser()['id'],
        ]);
        flash('success', '"' . $data['title'] . '" was created.');
        redirect('examiner/exams.php');
    }
}

$pageTitle = 'Create examination';
$pageSubtitle = 'Questions are drawn at random from the subject\'s bank for each candidate.';
$activeNav = 'exams';
require __DIR__ . '/../includes/header.php';
renderExamForm($data, $errors, false);
require __DIR__ . '/../includes/footer.php';
