<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
if (!is_post()) redirect('courses.php');
verify_csrf();
$cid = (int)($_POST['course_id'] ?? 0);
$c = one("SELECT id, slug FROM courses WHERE id=?", [$cid]);
if (!$c || !is_enrolled((int)$u['id'], $cid) || course_progress((int)$u['id'], $cid)['done'] < 1) render_error(403, 'Complete at least one lesson of this course before reviewing it.');
$rating = (int)($_POST['rating'] ?? 0);
$body = trim((string)($_POST['body'] ?? ''));
if ($rating < 1 || $rating > 5 || mb_strlen($body) > 1000) { flash('danger', 'Choose 1–5 stars (and keep the text under 1000 characters).'); redirect('course.php?slug=' . rawurlencode($c['slug']) . '#reviews'); }
q("INSERT INTO course_reviews (user_id, course_id, rating, body) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), body=VALUES(body)", [$u['id'], $cid, $rating, $body]);
award_xp((int)$u['id'], 'review', (string)$cid);
flash('success', 'Thanks for your review!');
redirect('course.php?slug=' . rawurlencode($c['slug']) . '#reviews');
