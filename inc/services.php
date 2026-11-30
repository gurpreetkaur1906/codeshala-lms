<?php
/*
 * Core business rules. Every rule here is enforced server-side:
 *   video_complete        = every required lesson completed at its current content_version
 *   exam_unlocked         = enrolled AND video_complete AND attempt allowed
 *   passed                = earned*100 >= passing_percentage*total   (exact integer comparison)
 *   certificate_eligible  = enrolled AND video_complete AND passed
 */

// ---------------------------------------------------------------- enrollment / progress

function is_enrolled(int $studentId, int $courseId): bool
{
    return (bool)scalar("SELECT 1 FROM enrollments WHERE student_id=? AND course_id=? AND status='active'", [$studentId, $courseId]);
}

function course_lessons(int $courseId): array
{
    return all("SELECT l.*, m.title AS module_title, m.sort_order AS module_order
                FROM lessons l JOIN modules m ON m.id=l.module_id
                WHERE m.course_id=? ORDER BY m.sort_order, m.id, l.sort_order, l.id", [$courseId]);
}

/** lesson_id => progress row (current content_version only) */
function lesson_progress_map(int $studentId, int $courseId): array
{
    $rows = all("SELECT lp.* FROM lesson_progress lp
                 JOIN lessons l ON l.id=lp.lesson_id AND l.content_version=lp.content_version
                 JOIN modules m ON m.id=l.module_id
                 WHERE lp.student_id=? AND m.course_id=?", [$studentId, $courseId]);
    $map = [];
    foreach ($rows as $r) $map[(int)$r['lesson_id']] = $r;
    return $map;
}

function course_progress(int $studentId, int $courseId): array
{
    $r = one("SELECT COUNT(*) AS total, SUM(lp.completed_at IS NOT NULL) AS done
              FROM lessons l JOIN modules m ON m.id=l.module_id
              LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.student_id=? AND lp.content_version=l.content_version
              WHERE m.course_id=? AND l.required=1", [$studentId, $courseId]);
    $total = (int)$r['total'];
    $done = (int)$r['done'];
    return [
        'total' => $total,
        'done' => $done,
        'pct' => $total ? round($done * 100 / $total, 1) : 0.0,
        // A course with zero required videos never auto-unlocks its exam (plan §4.1).
        'complete' => $total > 0 && $done === $total,
    ];
}

// ---------------------------------------------------------------- video coverage

function merge_ranges(array $ranges): array
{
    usort($ranges, fn($a, $b) => $a[0] <=> $b[0]);
    $out = [];
    foreach ($ranges as [$s, $e]) {
        if ($e <= $s) continue;
        $n = count($out);
        if ($n && $s <= $out[$n - 1][1] + 0.5) { // join ranges separated by < 0.5s of timer jitter
            $out[$n - 1][1] = max($out[$n - 1][1], $e);
        } else {
            $out[] = [$s, $e];
        }
    }
    return $out;
}

function ranges_total(array $ranges): float
{
    $t = 0.0;
    foreach ($ranges as [$s, $e]) $t += $e - $s;
    return $t;
}

function start_watch_session(int $studentId, array $lesson): string
{
    $token = bin2hex(random_bytes(16));
    $now = microtime(true);
    q("INSERT INTO watch_sessions (token,student_id,lesson_id,content_version,started_at,last_event_at) VALUES (?,?,?,?,?,?)",
        [$token, $studentId, $lesson['id'], $lesson['content_version'], $now, $now]);
    return $token;
}

/**
 * Credit a batch of claimed played ranges. Rules:
 *  - session must belong to this student + lesson + current content version
 *  - the claimed new seconds cannot exceed wall-clock time since the previous event × MAX_PLAYBACK_RATE
 *    (so dragging the slider to the end, or a forged request, cannot credit unwatched time)
 *  - ranges are unioned, so re-watching never double-counts
 */
function record_watch_event(int $studentId, array $lesson, string $token, array $claimed, float $position, float $reportedDuration, float $mediaEnd = 0): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sess = one("SELECT * FROM watch_sessions WHERE token=? FOR UPDATE", [$token]);
        if (!$sess || (int)$sess['student_id'] !== $studentId || (int)$sess['lesson_id'] !== (int)$lesson['id']) {
            throw new RuntimeException('Invalid watch session.');
        }
        if ((int)$sess['content_version'] !== (int)$lesson['content_version']) {
            throw new RuntimeException('This video was updated. Please reload the lesson.');
        }

        $duration = (int)$lesson['duration_seconds'];
        if ($duration <= 0 && $reportedDuration > 1 && $reportedDuration < 6 * 3600) {
            // First playback of an upload whose length the admin left blank: trust the media duration once.
            $duration = (int)floor($reportedDuration);
            q("UPDATE lessons SET duration_seconds=? WHERE id=? AND duration_seconds=0", [$duration, $lesson['id']]);
        }
        if ($duration <= 0) throw new RuntimeException('Lesson duration unknown.');

        // sanitize claimed ranges
        $clean = [];
        foreach (array_slice($claimed, 0, 50) as $r) {
            if (!is_array($r) || count($r) !== 2) continue;
            $s = max(0.0, min((float)$r[0], $duration));
            $e = max(0.0, min((float)$r[1], $duration));
            if ($e - $s >= 0.2) $clean[] = [$s, $e];
        }
        $clean = merge_ranges($clean);

        $existing = array_map(fn($r) => [(float)$r['start_second'], (float)$r['end_second']],
            all("SELECT start_second,end_second FROM watch_coverage_ranges WHERE student_id=? AND lesson_id=? AND content_version=?",
                [$studentId, $lesson['id'], $lesson['content_version']]));
        $before = ranges_total(merge_ranges($existing));

        $now = microtime(true);
        $elapsed = max(0.0, $now - (float)$sess['last_event_at']);
        $allowance = $elapsed * MAX_PLAYBACK_RATE + 2.0;
        $claimedLen = ranges_total($clean);
        $anomaly = false;
        if ($claimedLen > $allowance) {
            // Too much "watched" time for the real time that passed: reject this batch.
            $anomaly = true;
            $clean = [];
        }

        $merged = merge_ranges(array_merge($existing, $clean));
        $after = ranges_total($merged);

        q("DELETE FROM watch_coverage_ranges WHERE student_id=? AND lesson_id=? AND content_version=?",
            [$studentId, $lesson['id'], $lesson['content_version']]);
        $ins = $pdo->prepare("INSERT INTO watch_coverage_ranges (student_id,lesson_id,content_version,start_second,end_second) VALUES (?,?,?,?,?)");
        foreach ($merged as [$s, $e]) $ins->execute([$studentId, $lesson['id'], $lesson['content_version'], round($s, 2), round($e, 2)]);

        q("UPDATE watch_sessions SET last_event_at=?, credited_seconds=credited_seconds+?, anomalies=anomalies+? WHERE id=?",
            [$now, round($after - $before, 2), $anomaly ? 1 : 0, $sess['id']]);

        // The media file can be a fraction shorter than the stored duration (encoders round). When the player
        // reports the real end-of-media within 2s of the stored length, measure coverage against that end.
        $effective = ($mediaEnd > 0 && $mediaEnd <= $duration && $mediaEnd >= $duration - 2) ? $mediaEnd : (float)$duration;
        $completed = $after >= $effective * LESSON_COMPLETE_TOLERANCE;
        $pos = max(0.0, min($position, (float)$duration));
        q("INSERT INTO lesson_progress (student_id,lesson_id,content_version,last_position_seconds,credited_unique_seconds,completed_at)
           VALUES (?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE last_position_seconds=VALUES(last_position_seconds),
             credited_unique_seconds=VALUES(credited_unique_seconds),
             completed_at=COALESCE(completed_at, VALUES(completed_at))",
            [$studentId, $lesson['id'], $lesson['content_version'], round($pos, 2), round($after, 2), $completed ? date('Y-m-d H:i:s') : null]);

        if ($anomaly) audit($studentId, 'watch.anomaly', 'lesson:' . $lesson['id'], ['claimed' => round($claimedLen, 1), 'allowed' => round($allowance, 1)]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return [
        'credited' => round($after, 1),
        'duration' => $duration,
        'lesson_pct' => round(min(100, $after * 100 / $duration), 1),
        'completed' => (bool)scalar("SELECT completed_at IS NOT NULL FROM lesson_progress WHERE student_id=? AND lesson_id=? AND content_version=?",
            [$studentId, $lesson['id'], $lesson['content_version']]),
        'anomaly' => $anomaly,
        'ranges' => $merged,
    ];
}

// ---------------------------------------------------------------- exams

function exam_for_course(int $courseId): ?array
{
    return one("SELECT * FROM exams WHERE course_id=?", [$courseId]);
}

function active_question_count(int $courseId): int
{
    return (int)scalar("SELECT COUNT(*) FROM questions WHERE course_id=? AND status='active' AND pool='exam'", [$courseId]);
}

/** Close any in-progress attempt whose server deadline has passed. */
function expire_overdue_attempts(int $studentId): void
{
    $ids = all("SELECT id FROM exam_attempts WHERE student_id=? AND status='in_progress' AND deadline_at < NOW() - INTERVAL ? SECOND",
        [$studentId, EXAM_GRACE_SECONDS]);
    foreach ($ids as $r) finalize_attempt((int)$r['id'], true);
}

/**
 * Returns ['ok'=>bool, 'reason'=>string, 'exam'=>?, 'progress'=>[], 'used'=>int, 'open_attempt'=>?, 'passed'=>bool]
 */
function exam_eligibility(int $studentId, int $courseId): array
{
    expire_overdue_attempts($studentId);
    $exam = exam_for_course($courseId);
    $progress = course_progress($studentId, $courseId);
    $res = ['ok' => false, 'reason' => '', 'exam' => $exam, 'progress' => $progress, 'used' => 0, 'open_attempt' => null, 'passed' => false];

    if (!is_enrolled($studentId, $courseId)) { $res['reason'] = 'Join this course to take its final exam.'; return $res; }
    if (!$exam || $exam['status'] !== 'active') { $res['reason'] = 'The final exam for this course is not available yet.'; return $res; }
    if ($progress['total'] === 0) { $res['reason'] = 'This course has no required video lessons yet, so the exam cannot unlock.'; return $res; }
    if (!$progress['complete']) {
        $res['reason'] = sprintf('Complete all required videos to unlock the Final Exam (%d/%d done).', $progress['done'], $progress['total']);
        return $res;
    }
    if (active_question_count($courseId) < 1) { $res['reason'] = 'The question bank for this exam is empty.'; return $res; }

    $res['used'] = (int)scalar("SELECT COUNT(*) FROM exam_attempts WHERE exam_id=? AND student_id=?", [$exam['id'], $studentId]);
    $res['passed'] = (bool)scalar("SELECT 1 FROM exam_attempts WHERE exam_id=? AND student_id=? AND passed=1", [$exam['id'], $studentId]);
    $res['open_attempt'] = one("SELECT * FROM exam_attempts WHERE exam_id=? AND student_id=? AND status='in_progress'", [$exam['id'], $studentId]);

    if ($res['open_attempt']) { $res['ok'] = true; $res['reason'] = 'Resume your attempt in progress.'; return $res; }
    if ($res['passed']) { $res['reason'] = 'You have already passed this exam.'; return $res; }
    if ($res['used'] >= (int)$exam['max_attempts']) { $res['reason'] = 'You have used all allowed attempts for this exam.'; return $res; }
    $res['ok'] = true;
    $res['reason'] = 'Final exam unlocked.';
    return $res;
}

/** Start a new attempt (eligibility must already be checked by caller) with a randomized, de-duplicated paper snapshot. */
function create_attempt(int $studentId, array $exam, int $attemptNo): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $qs = all("SELECT * FROM questions WHERE course_id=? AND status='active' AND pool='exam'", [$exam['course_id']]);
        shuffle($qs);
        $qs = array_slice($qs, 0, max(1, (int)$exam['question_count']));
        $total = array_sum(array_map(fn($x) => (int)$x['marks'], $qs));

        $now = time();
        q("INSERT INTO exam_attempts (exam_id,student_id,attempt_no,started_at,deadline_at,total_marks) VALUES (?,?,?,?,?,?)",
            [$exam['id'], $studentId, $attemptNo, date('Y-m-d H:i:s', $now),
             date('Y-m-d H:i:s', $now + 60 * (int)$exam['duration_minutes']), $total]);
        $attemptId = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare("INSERT INTO attempt_questions (attempt_id,question_id,position,question_text,marks,options_json,qtype,correct_option_ids,topic,explanation) VALUES (?,?,?,?,?,?,?,?,?,?)");
        foreach ($qs as $i => $qrow) {
            $opts = all("SELECT id,option_text,is_correct FROM question_options WHERE question_id=? ORDER BY sort_order,id", [$qrow['id']]);
            if ($exam['shuffle_options'] && $qrow['type'] !== 'tf') shuffle($opts);
            $correct = [];
            $snap = [];
            foreach ($opts as $o) {
                if ($o['is_correct']) $correct[] = (int)$o['id'];
                $snap[] = ['id' => (int)$o['id'], 'text' => $o['option_text']];
            }
            sort($correct);
            $ins->execute([$attemptId, $qrow['id'], $i + 1, $qrow['question_text'], (int)$qrow['marks'], json_encode($snap), $qrow['type'], json_encode($correct), (string)$qrow['topic'], $qrow['explanation'] ?? null]);
        }
        $pdo->commit();
        return $attemptId;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Grade an attempt exactly once (row lock makes repeated/concurrent submits idempotent) and issue a certificate if earned. */
function finalize_attempt(int $attemptId, bool $expired = false): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $a = one("SELECT a.*, e.passing_percentage, e.course_id FROM exam_attempts a JOIN exams e ON e.id=a.exam_id WHERE a.id=? FOR UPDATE", [$attemptId]);
        if (!$a) throw new RuntimeException('Attempt not found.');
        if ($a['status'] !== 'in_progress') { $pdo->commit(); return $a; }

        $earned = 0;
        foreach (grade_attempt_questions($attemptId) as $g) if ($g['correct']) $earned += $g['marks'];
        $total = (int)$a['total_marks'];
        // Exact comparison in integer hundredths: earned/total*100 >= pass  <=>  earned*10000 >= pass*100*total
        $passCents = (int)round((float)$a['passing_percentage'] * 100);
        $passed = $total > 0 && $earned * 10000 >= $passCents * $total;
        $pct = $total > 0 ? floor($earned * 10000 / $total) / 100 : 0; // display value, truncated so it never rounds up past the line

        q("UPDATE exam_attempts SET status=?, submitted_at=NOW(), earned_marks=?, percentage=?, passed=? WHERE id=?",
            [$expired ? 'expired' : 'submitted', $earned, $pct, $passed ? 1 : 0, $attemptId]);

        if ($passed
            && is_enrolled((int)$a['student_id'], (int)$a['course_id'])
            && course_progress((int)$a['student_id'], (int)$a['course_id'])['complete']) {
            $cert = issue_certificate((int)$a['student_id'], (int)$a['course_id'], $attemptId, null);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    // Gamification after the grade is committed (each award is idempotent).
    $sid = (int)$a['student_id'];
    $cid = (int)$a['course_id'];
    $title = (string)scalar("SELECT title FROM courses WHERE id=?", [$cid]);
    award_xp($sid, 'attempt', (string)$attemptId);
    if ($passed && award_xp($sid, 'pass', (string)$cid)) {
        if (!empty($cert)) notify($sid, 'Congratulations! You earned your certificate for ' . $title . '.', 'student/certificate.php?no=' . rawurlencode($cert['certificate_number']), 'bi-award-fill');
    }
    if ($total > 0 && $earned === $total) award_xp($sid, 'perfect', (string)$cid);
    if (!$passed) notify($sid, 'You scored ' . $pct . '% in ' . $title . '. Review your weak topics and try again.', 'student/result.php?attempt=' . $attemptId, 'bi-arrow-repeat');
    return one("SELECT * FROM exam_attempts WHERE id=?", [$attemptId]);
}

/**
 * Per-question grading. A question scores full marks only when the selected set exactly equals the correct set
 * (single-choice: the one right option; multiple-correct: all right options and no wrong ones). No partial marks.
 * Returns [aq_id => ['marks'=>int, 'correct'=>bool, 'answered'=>bool]].
 */
function grade_attempt_questions(int $attemptId): array
{
    $sel = [];
    foreach (all("SELECT ans.attempt_question_id, ans.selected_option_id FROM attempt_answers ans
                  JOIN attempt_questions aq ON aq.id=ans.attempt_question_id WHERE aq.attempt_id=?", [$attemptId]) as $r) {
        $sel[(int)$r['attempt_question_id']][] = (int)$r['selected_option_id'];
    }
    $out = [];
    foreach (all("SELECT id, marks, correct_option_ids FROM attempt_questions WHERE attempt_id=?", [$attemptId]) as $aq) {
        $mine = $sel[(int)$aq['id']] ?? [];
        sort($mine);
        $right = array_map('intval', json_decode($aq['correct_option_ids'], true) ?: []);
        $out[(int)$aq['id']] = ['marks' => (int)$aq['marks'], 'answered' => (bool)$mine, 'correct' => $mine && $mine === $right];
    }
    return $out;
}

/** Replace the saved selection for one attempt question after validating it against the snapshot. */
function save_answer(array $aq, array $optionIds): void
{
    $valid = array_column(json_decode($aq['options_json'], true), 'id');
    $ids = array_values(array_unique(array_map('intval', $optionIds)));
    foreach ($ids as $id) if (!in_array($id, $valid, true)) throw new InvalidArgumentException('Invalid option.');
    if ($aq['qtype'] !== 'multi' && count($ids) > 1) throw new InvalidArgumentException('Choose only one option.');
    $pdo = db();
    $pdo->beginTransaction();
    q("DELETE FROM attempt_answers WHERE attempt_question_id=?", [$aq['id']]);
    foreach ($ids as $id) q("INSERT INTO attempt_answers (attempt_question_id, selected_option_id) VALUES (?,?)", [$aq['id'], $id]);
    $pdo->commit();
}

// ---------------------------------------------------------------- certificates

/** Must run inside a transaction. Returns existing active cert if one already exists. */
function issue_certificate(int $studentId, int $courseId, int $attemptId, ?int $actorId): array
{
    $key = $studentId . '-' . $courseId;
    $existing = one("SELECT * FROM certificates WHERE active_key=? FOR UPDATE", [$key]);
    if ($existing) return $existing;
    do {
        $num = 'CS-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    } while (scalar("SELECT 1 FROM certificates WHERE certificate_number=?", [$num]));
    q("INSERT INTO certificates (certificate_number,student_id,course_id,exam_attempt_id,active_key) VALUES (?,?,?,?,?)",
        [$num, $studentId, $courseId, $attemptId, $key]);
    audit($actorId ?? $studentId, 'certificate.issue', 'certificate:' . $num, ['attempt' => $attemptId]);
    return one("SELECT * FROM certificates WHERE certificate_number=?", [$num]);
}

function verify_url(string $number): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url('verify.php?id=' . rawurlencode($number));
}
