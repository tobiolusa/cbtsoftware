<?php
/**
 * Exam engine: attempt lifecycle, randomisation, timing and grading.
 */

/** Seconds of grace after the timer ends, to absorb network latency on the last answer. */
const EXAM_GRACE_SECONDS = 15;

/**
 * Fetch an exam that is currently open for candidates.
 */
function findOpenExam(int $examId): ?array
{
    $stmt = db()->prepare(
        "SELECT e.*, s.name AS subject_name, s.code AS subject_code
           FROM examinations e
           JOIN subjects s ON s.id = e.subject_id
          WHERE e.id = ? AND e.status = 'active'
            AND NOW() BETWEEN e.start_datetime AND e.end_datetime"
    );
    $stmt->execute([$examId]);
    return $stmt->fetch() ?: null;
}

function findAttempt(int $examId, int $candidateId): ?array
{
    $stmt = db()->prepare(
        'SELECT a.*, e.duration_minutes, e.title, e.subject_id
           FROM exam_attempts a
           JOIN examinations e ON e.id = a.exam_id
          WHERE a.exam_id = ? AND a.candidate_id = ?'
    );
    $stmt->execute([$examId, $candidateId]);
    return $stmt->fetch() ?: null;
}

function findAttemptById(int $attemptId): ?array
{
    $stmt = db()->prepare(
        'SELECT a.*, e.duration_minutes, e.title, e.subject_id
           FROM exam_attempts a
           JOIN examinations e ON e.id = a.exam_id
          WHERE a.id = ?'
    );
    $stmt->execute([$attemptId]);
    return $stmt->fetch() ?: null;
}

/**
 * Seconds left on an attempt, computed server-side from started_at.
 */
function remainingSeconds(array $attempt): int
{
    $deadline = strtotime($attempt['started_at']) + (int) $attempt['duration_minutes'] * 60;
    return max(0, $deadline - time());
}

/**
 * Create the attempt and its randomised question order exactly once.
 * If an attempt already exists (refresh, second tab), it is returned unchanged.
 */
function startAttempt(array $exam, int $candidateId): array
{
    $pdo = db();
    $existing = findAttempt((int) $exam['id'], $candidateId);
    if ($existing) {
        return $existing;
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO exam_attempts (exam_id, candidate_id, started_at, total_questions)
             VALUES (?, ?, NOW(), ?)'
        );
        $ins->execute([$exam['id'], $candidateId, $exam['num_questions']]);
        $attemptId = (int) $pdo->lastInsertId();

        // Randomise once; the stored order is reused for the rest of the attempt.
        $q = $pdo->prepare('SELECT id FROM questions WHERE subject_id = :sid ORDER BY RAND() LIMIT :n');
        $q->bindValue(':sid', (int) $exam['subject_id'], PDO::PARAM_INT);
        $q->bindValue(':n', (int) $exam['num_questions'], PDO::PARAM_INT);
        $q->execute();
        $ids = $q->fetchAll(PDO::FETCH_COLUMN);

        $ord = $pdo->prepare('INSERT INTO question_order (attempt_id, question_id, display_order) VALUES (?, ?, ?)');
        foreach ($ids as $i => $qid) {
            $ord->execute([$attemptId, $qid, $i + 1]);
        }
        // If the bank shrank since the exam was created, record the real total.
        if (count($ids) !== (int) $exam['num_questions']) {
            $pdo->prepare('UPDATE exam_attempts SET total_questions = ? WHERE id = ?')->execute([count($ids), $attemptId]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Duplicate key: another request created the attempt first. Use that one.
        if ($e->getCode() === '23000') {
            return findAttempt((int) $exam['id'], $candidateId);
        }
        throw $e;
    }
    return findAttempt((int) $exam['id'], $candidateId);
}

/**
 * Questions for an attempt in their stored order, with the candidate's saved answers.
 * The correct answer is never included.
 */
function attemptQuestions(int $attemptId): array
{
    $stmt = db()->prepare(
        'SELECT qo.display_order, q.id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
                r.selected_answer
           FROM question_order qo
           JOIN questions q ON q.id = qo.question_id
           LEFT JOIN responses r ON r.attempt_id = qo.attempt_id AND r.question_id = qo.question_id
          WHERE qo.attempt_id = ?
          ORDER BY qo.display_order'
    );
    $stmt->execute([$attemptId]);
    return $stmt->fetchAll();
}

/**
 * Mark an attempt submitted and compute its score. Safe to call more than once.
 */
function gradeAttempt(int $attemptId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock the row so a double submit cannot grade twice.
        $lock = $pdo->prepare('SELECT is_submitted FROM exam_attempts WHERE id = ? FOR UPDATE');
        $lock->execute([$attemptId]);
        if ((int) $lock->fetchColumn() === 1) {
            $pdo->commit();
            return;
        }

        $pdo->prepare(
            'UPDATE responses r JOIN questions q ON q.id = r.question_id
                SET r.is_correct = (r.selected_answer IS NOT NULL AND r.selected_answer = q.correct_answer)
              WHERE r.attempt_id = ?'
        )->execute([$attemptId]);

        $score = $pdo->prepare('SELECT COUNT(*) FROM responses WHERE attempt_id = ? AND is_correct = 1');
        $score->execute([$attemptId]);
        $score = (int) $score->fetchColumn();

        $total = $pdo->prepare('SELECT COUNT(*) FROM question_order WHERE attempt_id = ?');
        $total->execute([$attemptId]);
        $total = max(1, (int) $total->fetchColumn());

        $pdo->prepare(
            'UPDATE exam_attempts
                SET is_submitted = 1, submitted_at = NOW(), score = ?, total_questions = ?, percentage = ?
              WHERE id = ?'
        )->execute([$score, $total, round($score / $total * 100, 2), $attemptId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Grade any of this candidate's attempts whose time ran out without a submit
 * (closed browser, lost connection).
 */
function finalizeExpiredAttempts(int $candidateId): void
{
    $stmt = db()->prepare(
        'SELECT a.id FROM exam_attempts a JOIN examinations e ON e.id = a.exam_id
          WHERE a.candidate_id = ? AND a.is_submitted = 0
            AND NOW() > DATE_ADD(a.started_at, INTERVAL (e.duration_minutes * 60 + ?) SECOND)'
    );
    $stmt->execute([$candidateId, EXAM_GRACE_SECONDS]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        gradeAttempt((int) $id);
    }
}
