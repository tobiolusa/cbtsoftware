<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/question-form.php';
requireRole(['examiner', 'admin']);

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM questions WHERE id = ?');
$stmt->execute([$id]);
$question = $stmt->fetch();
if (!$question) {
    flash('error', 'Question not found.');
    redirect('examiner/questions.php');
}

$errors = [];
$data = $question;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$errors, $data] = validateQuestionForm();
    if (!$errors) {
        db()->prepare(
            'UPDATE questions SET subject_id = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?,
                    correct_answer = ?, difficulty = ?
              WHERE id = ?'
        )->execute([
            $data['subject_id'], $data['question_text'], $data['option_a'], $data['option_b'],
            $data['option_c'], $data['option_d'], $data['correct_answer'], $data['difficulty'], $id,
        ]);
        flash('success', 'Question updated.');
        redirect('examiner/questions.php');
    }
}

$pageTitle = 'Edit question';
$pageSubtitle = 'Changes apply to future attempts. Already graded results are not re-marked.';
$activeNav = 'questions';
require __DIR__ . '/../includes/header.php';
renderQuestionForm($data, $errors, true);
require __DIR__ . '/../includes/footer.php';
