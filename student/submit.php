<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
if (!is_post()) redirect('student/dashboard.php');
verify_csrf();

$a = one("SELECT * FROM exam_attempts WHERE id=? AND student_id=?", [(int)($_POST['attempt'] ?? 0), $u['id']]);
if (!$a) render_error(404, 'Attempt not found.');

if ($a['status'] === 'in_progress') {
    $late = time() > strtotime($a['deadline_at']) + EXAM_GRACE_SECONDS;
    if (!$late) {
        // Persist the answers posted with the form (covers any autosave that had not completed).
        foreach (all("SELECT id, options_json, qtype FROM attempt_questions WHERE attempt_id=?", [$a['id']]) as $aq) {
            $v = $_POST['q' . $aq['id']] ?? null;
            if ($v === null) continue;
            try { save_answer($aq, (array)$v); } catch (InvalidArgumentException $ex) { /* ignore tampered values */ }
        }
    }
    finalize_attempt((int)$a['id'], $late); // idempotent: graded once under a row lock
}
redirect('student/result.php?attempt=' . (int)$a['id']);
