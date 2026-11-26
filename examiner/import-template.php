<?php
/**
 * Download a CSV template for bulk question upload, using the system's real subject codes.
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['examiner', 'admin']);

$codes = db()->query('SELECT code FROM subjects ORDER BY code')->fetchAll(PDO::FETCH_COLUMN);
$c1 = $codes[0] ?? 'CSC101';
$c2 = $codes[1] ?? $c1;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="question-upload-template.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens it as UTF-8
$rows = [
    ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'difficulty', 'subject_code'],
    ['Which device is used to point and click on screen items?', 'Keyboard', 'Mouse', 'Scanner', 'Printer', 'B', 'easy', $c1],
    ['What is the time complexity of accessing an array element by index?', 'O(1)', 'O(n)', 'O(log n)', 'O(n log n)', 'A', 'medium', $c2],
    ['Which of these is NOT an operating system? (Commas inside quotes are fine)', 'Linux', 'Windows', 'Oracle, the database', 'macOS', 'C', 'hard', $c1],
];
foreach ($rows as $r) {
    fputcsv($out, $r, ',', '"', '');
}
fclose($out);
