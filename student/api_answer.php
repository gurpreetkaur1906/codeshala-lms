<?php
require __DIR__ . '/../inc/bootstrap.php';

$u = current_user();
if (!$u || $u['role'] !== 'student') json_out(['error' => 'Please log in again.'], 401);
if (!is_post()) json_out(['error' => 'POST required'], 405);
$b = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($b) || !hash_equals(csrf_token(), (string)($b['csrf'] ?? ''))) json_out(['error' => 'Session expired. Reload the page.'], 419);

$a = one("SELECT * FROM exam_attempts WHERE id=? AND student_id=?", [(int)($b['attempt'] ?? 0), $u['id']]);
if (!$a) json_out(['error' => 'Attempt not found.'], 404);
if ($a['status'] !== 'in_progress' || time() > strtotime($a['deadline_at']) + EXAM_GRACE_SECONDS) {
    if ($a['status'] === 'in_progress') finalize_attempt((int)$a['id'], true);
    json_out(['error' => 'This attempt is closed.', 'closed' => true, 'redirect' => url('student/result.php?attempt=' . (int)$a['id'])], 409);
}
$aq = one("SELECT id, options_json, qtype FROM attempt_questions WHERE id=? AND attempt_id=?", [(int)($b['aq'] ?? 0), $a['id']]);
if (!$aq) json_out(['error' => 'Question not in this attempt.'], 400);

try {
    save_answer($aq, (array)($b['options'] ?? []));
} catch (InvalidArgumentException $ex) {
    json_out(['error' => $ex->getMessage()], 400);
}
log_activity((int)$u['id']);
json_out(['ok' => true]);
