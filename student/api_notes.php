<?php
require __DIR__ . '/../inc/bootstrap.php';

$u = current_user();
if (!$u || $u['role'] !== 'student') json_out(['error' => 'Please log in again.'], 401);
if (!is_post()) json_out(['error' => 'POST required'], 405);
$b = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($b) || !hash_equals(csrf_token(), (string)($b['csrf'] ?? ''))) json_out(['error' => 'Session expired. Reload the page.'], 419);

$lesson = one("SELECT l.id, m.course_id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=?", [(int)($b['lesson_id'] ?? 0)]);
if (!$lesson || !is_enrolled((int)$u['id'], (int)$lesson['course_id'])) json_out(['error' => 'Not enrolled.'], 403);

$action = (string)($b['action'] ?? 'list');
if ($action === 'add') {
    $body = trim((string)($b['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 2000) json_out(['error' => 'Note must be 1–2000 characters.'], 400);
    if ((int)scalar("SELECT COUNT(*) FROM lesson_notes WHERE user_id=? AND lesson_id=?", [$u['id'], $lesson['id']]) >= 200) json_out(['error' => 'Note limit reached for this lesson.'], 400);
    q("INSERT INTO lesson_notes (user_id, lesson_id, at_second, body) VALUES (?,?,?,?)", [$u['id'], $lesson['id'], max(0, min(86400, (float)($b['at'] ?? 0))), $body]);
    log_activity((int)$u['id']);
} elseif ($action === 'delete') {
    q("DELETE FROM lesson_notes WHERE id=? AND user_id=?", [(int)($b['id'] ?? 0), $u['id']]);
}
$notes = array_map(fn($n) => ['id' => (int)$n['id'], 'at' => (float)$n['at_second'], 'body' => $n['body']],
    all("SELECT id, at_second, body FROM lesson_notes WHERE user_id=? AND lesson_id=? ORDER BY at_second, id", [$u['id'], $lesson['id']]));
json_out(['notes' => $notes]);
