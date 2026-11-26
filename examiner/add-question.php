<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/question-form.php';
requireRole(['examiner', 'admin']);

$errors = [];
$data = [
    'subject_id' => (int) ($_GET['subject'] ?? 0), 'question_text' => '',
    'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '',
    'correct_answer' => '', 'difficulty' => 'medium',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$errors, $data] = validateQuestionForm();
    if (!$errors) {
        db()->prepare(
            'INSERT INTO questions (subject_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['subject_id'], $data['question_text'], $data['option_a'], $data['option_b'],
            $data['option_c'], $data['option_d'], $data['correct_answer'], $data['difficulty'], getCurrentUser()['id'],
        ]);
        if (($_POST['next'] ?? '') === 'another') {
            flash('success', 'Question saved. Add the next one below.');
            redirect('examiner/add-question.php?subject=' . $data['subject_id']);
        }
        flash('success', 'Question added to the bank.');
        redirect('examiner/questions.php');
    }
}

$pageTitle = 'Add question';
$pageSubtitle = 'Four options, one correct answer.';
$activeNav = 'add-question';
require __DIR__ . '/../includes/header.php';
renderQuestionForm($data, $errors, false);
require __DIR__ . '/../includes/footer.php';
