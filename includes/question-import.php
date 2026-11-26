<?php
/**
 * Bulk question import: CSV parsing and row validation.
 *
 * Expected columns (header row required, order does not matter):
 *   question, option_a, option_b, option_c, option_d, correct_answer, difficulty, subject_code
 * `difficulty` is optional (defaults to medium).
 * `subject_code` is optional when a default subject is chosen on the upload form.
 */

const IMPORT_MAX_ROWS = 500;
const IMPORT_MAX_BYTES = 2 * 1024 * 1024;

/** Header aliases → canonical column names. */
function importHeaderMap(): array
{
    return [
        'question' => 'question', 'question_text' => 'question', 'questions' => 'question',
        'option_a' => 'option_a', 'a' => 'option_a', 'optiona' => 'option_a',
        'option_b' => 'option_b', 'b' => 'option_b', 'optionb' => 'option_b',
        'option_c' => 'option_c', 'c' => 'option_c', 'optionc' => 'option_c',
        'option_d' => 'option_d', 'd' => 'option_d', 'optiond' => 'option_d',
        'correct_answer' => 'correct_answer', 'answer' => 'correct_answer', 'correct' => 'correct_answer',
        'difficulty' => 'difficulty', 'level' => 'difficulty',
        'subject_code' => 'subject_code', 'subject' => 'subject_code', 'course' => 'subject_code', 'course_code' => 'subject_code',
    ];
}

/**
 * Parse CSV text into rows of associative arrays.
 * Returns [rows, error]. Each row has a 'line' key with its line number in the file.
 */
function parseQuestionCsv(string $csv): array
{
    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);                 // UTF-8 BOM from Excel
    if (!mb_check_encoding($csv, 'UTF-8')) {
        $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');     // legacy Excel exports
    }
    $csv = str_replace(["\r\n", "\r"], "\n", $csv);
    if (trim($csv) === '') {
        return [[], 'The file is empty.'];
    }

    // Excel in some locales saves with semicolons; pick whichever splits the header into more columns.
    $firstLine = strtok($csv, "\n");
    $delim = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    if (substr_count($firstLine, "\t") > max(substr_count($firstLine, ','), substr_count($firstLine, ';'))) $delim = "\t";

    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $csv);
    rewind($fh);

    $aliases = importHeaderMap();
    $header = fgetcsv($fh, 0, $delim, '"', '');
    $columns = [];
    foreach ($header ?: [] as $i => $h) {
        $key = strtolower(preg_replace('/[^a-z0-9_]/i', '', str_replace([' ', '-'], '_', trim((string) $h))));
        if (isset($aliases[$key])) $columns[$i] = $aliases[$key];
    }
    $required = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer'];
    $missing = array_diff($required, $columns);
    if ($missing) {
        fclose($fh);
        return [[], 'The header row is missing: ' . implode(', ', $missing) . '. Download the template to see the expected columns.'];
    }

    $rows = [];
    $line = 1;
    while (($cells = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
        $line++;
        if ($cells === [null] || count(array_filter($cells, fn($c) => trim((string) $c) !== '')) === 0) continue; // blank line
        $row = ['line' => $line];
        foreach ($columns as $i => $name) {
            $row[$name] = trim((string) ($cells[$i] ?? ''));
        }
        $rows[] = $row;
        if (count($rows) > IMPORT_MAX_ROWS) {
            fclose($fh);
            return [[], 'Too many rows. Upload at most ' . IMPORT_MAX_ROWS . ' questions per file.'];
        }
    }
    fclose($fh);
    if (!$rows) {
        return [[], 'No questions found below the header row.'];
    }
    return [$rows, null];
}

/**
 * Validate parsed rows. Adds 'errors' (list) and 'status' (valid|invalid|duplicate) to each row,
 * plus resolved 'subject_id' and normalised fields.
 */
function validateImportRows(array $rows, int $defaultSubjectId): array
{
    $pdo = db();
    $subjects = [];
    foreach ($pdo->query('SELECT id, code FROM subjects') as $s) {
        $subjects[strtoupper(str_replace(' ', '', $s['code']))] = (int) $s['id'];
    }
    $existing = [];
    foreach ($pdo->query('SELECT subject_id, question_text FROM questions') as $q) {
        $existing[$q['subject_id'] . '|' . normaliseQuestion($q['question_text'])] = true;
    }

    $seenInFile = [];
    foreach ($rows as &$r) {
        $errors = [];

        // Subject: per-row code wins, otherwise the default chosen on the form.
        $code = strtoupper(str_replace(' ', '', $r['subject_code'] ?? ''));
        if ($code !== '') {
            $r['subject_id'] = $subjects[$code] ?? 0;
            if (!$r['subject_id']) $errors[] = 'Unknown subject code "' . ($r['subject_code']) . '"';
        } else {
            $r['subject_id'] = $defaultSubjectId;
            if (!$defaultSubjectId) $errors[] = 'No subject: add a subject_code or choose a default subject';
        }

        if (mb_strlen($r['question']) < 10) $errors[] = 'Question must be at least 10 characters';
        foreach (['a', 'b', 'c', 'd'] as $l) {
            $v = $r['option_' . $l];
            if ($v === '') $errors[] = 'Option ' . strtoupper($l) . ' is empty';
            elseif (mb_strlen($v) > 500) $errors[] = 'Option ' . strtoupper($l) . ' is longer than 500 characters';
        }

        // Accept "A", "a", "Option A", "(a)", or the full text of the correct option.
        $ans = strtoupper(trim(preg_replace('/^option\s*/i', '', $r['correct_answer']), " ().:"));
        if (!in_array($ans, ['A', 'B', 'C', 'D'], true)) {
            foreach (['A', 'B', 'C', 'D'] as $l) {
                if ($r['correct_answer'] !== '' && strcasecmp($r['correct_answer'], $r['option_' . strtolower($l)]) === 0) $ans = $l;
            }
        }
        if (!in_array($ans, ['A', 'B', 'C', 'D'], true)) $errors[] = 'Correct answer must be A, B, C or D';
        $r['correct_answer'] = $ans;

        $diff = strtolower($r['difficulty'] ?? '');
        if ($diff === '') $diff = 'medium';
        if (!in_array($diff, ['easy', 'medium', 'hard'], true)) $errors[] = 'Difficulty must be easy, medium or hard';
        $r['difficulty'] = $diff;

        $key = $r['subject_id'] . '|' . normaliseQuestion($r['question']);
        if ($errors) {
            $r['status'] = 'invalid';
        } elseif (isset($existing[$key])) {
            $r['status'] = 'duplicate';
            $errors[] = 'Already in the question bank';
        } elseif (isset($seenInFile[$key])) {
            $r['status'] = 'duplicate';
            $errors[] = 'Repeats line ' . $seenInFile[$key] . ' of this file';
        } else {
            $r['status'] = 'valid';
            $seenInFile[$key] = $r['line'];
        }
        $r['errors'] = $errors;
    }
    unset($r);
    return $rows;
}

function normaliseQuestion(string $t): string
{
    return mb_strtolower(preg_replace('/\s+/', ' ', trim($t)));
}

/** Insert valid rows in one transaction. Returns the number inserted. */
function insertImportRows(array $rows, int $userId): int
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO questions (subject_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $n = 0;
    $pdo->beginTransaction();
    try {
        foreach ($rows as $r) {
            if ($r['status'] !== 'valid') continue;
            $stmt->execute([$r['subject_id'], $r['question'], $r['option_a'], $r['option_b'], $r['option_c'], $r['option_d'], $r['correct_answer'], $r['difficulty'], $userId]);
            $n++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $n;
}
