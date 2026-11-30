<?php
require __DIR__ . '/../inc/bootstrap.php';

$u = current_user();
if (!$u || $u['role'] !== 'student') json_out(['error' => 'Please log in again.'], 401);
if (!is_post()) json_out(['error' => 'POST required'], 405);

$body = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($body)) json_out(['error' => 'Bad request'], 400);
$_POST['_csrf'] = $body['csrf'] ?? '';
$t = (string)$_POST['_csrf'];
if (!hash_equals(csrf_token(), $t)) json_out(['error' => 'Session expired. Reload the page.'], 419);

$lesson = one("SELECT l.*, m.course_id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=?", [(int)($body['lesson_id'] ?? 0)]);
if (!$lesson || !is_enrolled((int)$u['id'], (int)$lesson['course_id'])) json_out(['error' => 'Not enrolled in this course.'], 403);

try {
    $r = record_watch_event((int)$u['id'], $lesson, (string)($body['token'] ?? ''), (array)($body['ranges'] ?? []),
        (float)($body['position'] ?? 0), (float)($body['media_duration'] ?? 0), (float)($body['media_end'] ?? 0));
} catch (RuntimeException $ex) {
    json_out(['error' => $ex->getMessage()], 409);
}
$p = course_progress((int)$u['id'], (int)$lesson['course_id']);
$r['course'] = $p;
log_activity((int)$u['id']);
$r['xp_gained'] = 0;
if ($r['completed'] && award_xp((int)$u['id'], 'lesson', $lesson['id'] . ':v' . $lesson['content_version'])) {
    $r['xp_gained'] = XP_RULES['lesson'];
    if ($p['complete']) {
        $title = (string)scalar("SELECT title FROM courses WHERE id=?", [$lesson['course_id']]);
        notify((int)$u['id'], 'All required videos done! The final exam for ' . $title . ' is now unlocked.', 'student/learn.php?course=' . (int)$lesson['course_id'], 'bi-unlock-fill');
    }
}
json_out($r);
