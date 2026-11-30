<?php
// Post a doubt or a reply under a lesson (students who are enrolled; admins reply from admin/doubts.php).
require __DIR__ . '/../inc/bootstrap.php';
$u = require_login();
if (!is_post()) redirect('');
verify_csrf();

$lesson = one("SELECT l.id, m.course_id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=?", [(int)($_POST['lesson_id'] ?? 0)]);
if (!$lesson) render_error(404, 'Lesson not found.');
if ($u['role'] !== 'admin' && !is_enrolled((int)$u['id'], (int)$lesson['course_id'])) render_error(403, 'Join this course to take part in its discussions.');

$body = trim((string)($_POST['body'] ?? ''));
$parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
$parent = $parentId ? one("SELECT * FROM discussions WHERE id=? AND lesson_id=? AND parent_id IS NULL", [$parentId, $lesson['id']]) : null;
if ($parentId && !$parent) render_error(404, 'That doubt no longer exists.');

$back = $u['role'] === 'admin' ? 'admin/doubts.php' : 'student/learn.php?course=' . (int)$lesson['course_id'] . '&lesson=' . (int)$lesson['id'] . '#doubts';
if ($body === '' || mb_strlen($body) > 3000) { flash('danger', 'Please write between 1 and 3000 characters.'); redirect($back); }
// light flood control: max 10 posts per 10 minutes
if ((int)scalar("SELECT COUNT(*) FROM discussions WHERE user_id=? AND created_at > NOW() - INTERVAL 10 MINUTE", [$u['id']]) >= 10) { flash('warning', 'You are posting too quickly. Please wait a few minutes.'); redirect($back); }

q("INSERT INTO discussions (lesson_id, user_id, parent_id, body) VALUES (?,?,?,?)", [$lesson['id'], $u['id'], $parentId, $body]);
$id = (int)db()->lastInsertId();
if ($u['role'] === 'student') { award_xp((int)$u['id'], 'doubt', (string)$id); log_activity((int)$u['id']); }
if ($parent && (int)$parent['user_id'] !== (int)$u['id']) {
    notify((int)$parent['user_id'], ($u['role'] === 'admin' ? 'The instructor' : $u['name']) . ' replied to your doubt.',
        'student/learn.php?course=' . (int)$lesson['course_id'] . '&lesson=' . (int)$lesson['id'] . '#doubts', 'bi-chat-square-dots-fill');
}
flash('success', $parent ? 'Reply posted.' : 'Your doubt is posted. You will be notified when someone replies.');
redirect($back);
