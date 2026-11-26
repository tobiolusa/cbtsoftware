<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam-form.php';
requireRole(['examiner', 'admin']);

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM examinations WHERE id = ?');
$stmt->execute([$id]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'Examination not found.');
    redirect('examiner/exams.php');
}

$cnt = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE exam_id = ?');
$cnt->execute([$id]);
$hasAttempts = $cnt->fetchColumn() > 0;

$errors = [];
$data = $exam;
$data['start_datetime'] = toLocalInput($exam['start_datetime']);
$data['end_datetime'] = toLocalInput($exam['end_datetime']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    if ($hasAttempts) {
        // Locked fields keep their stored values.
        $_POST['subject_id'] = $exam['subject_id'];
        $_POST['num_questions'] = $exam['num_questions'];
    }
    [$errors, $data] = validateExamForm();
    if (!$errors) {
        $pdo->prepare(
            'UPDATE examinations SET title = ?, subject_id = ?, num_questions = ?, duration_minutes = ?,
                    start_datetime = ?, end_datetime = ?, status = ?
              WHERE id = ?'
        )->execute([
            $data['title'], $data['subject_id'], $data['num_questions'], $data['duration_minutes'],
            $data['start_sql'], $data['end_sql'], $data['status'], $id,
        ]);
        flash('success', 'Changes to "' . $data['title'] . '" were saved.');
        redirect('examiner/exams.php');
    }
}

$pageTitle = 'Edit examination';
$pageSubtitle = $exam['title'];
$activeNav = 'exams';
require __DIR__ . '/../includes/header.php';
renderExamForm($data, $errors, true, $hasAttempts);
require __DIR__ . '/../includes/footer.php';
