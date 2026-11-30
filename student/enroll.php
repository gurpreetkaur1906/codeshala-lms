<?php
require __DIR__ . '/../inc/bootstrap.php';

if (!is_post()) redirect('courses.php');
if (!current_user()) {
    $c = one("SELECT slug FROM courses WHERE id=?", [(int)($_POST['course_id'] ?? 0)]);
    $_SESSION['after_login'] = url('course.php?slug=' . rawurlencode($c['slug'] ?? ''));
    flash('info', 'Log in or create a free account to join this course.');
    redirect('login.php');
}
$u = require_student();
verify_csrf();
$courseId = (int)($_POST['course_id'] ?? 0);
$course = one("SELECT id,title,status FROM courses WHERE id=?", [$courseId]);
if (!$course || $course['status'] !== 'published') {
    http_response_code(403);
    render_error(403, 'This course is not open for enrollment.');
}
// unique (student_id, course_id) prevents duplicates; re-joining a removed enrollment reactivates it
q("INSERT INTO enrollments (student_id,course_id) VALUES (?,?) ON DUPLICATE KEY UPDATE status='active'", [$u['id'], $courseId]);
flash('success', 'You joined "' . $course['title'] . '". Start with the first lesson!');
redirect('student/learn.php?course=' . $courseId);
