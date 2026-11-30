<?php
// Applies schema_v2.sql to an EXISTING database without touching current data, then backfills XP/streak days
// for learning that happened before gamification existed. Safe to run repeatedly.
//   C:\xampp\php\php.exe migrate.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run from the command line.'); }
require __DIR__ . '/inc/bootstrap.php';
foreach (array_filter(array_map('trim', explode(";\n", preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema_v2.sql'))))) as $stmt) db()->exec($stmt);

foreach (all("SELECT student_id, lesson_id, content_version, completed_at FROM lesson_progress WHERE completed_at IS NOT NULL") as $r) {
    q("INSERT IGNORE INTO xp_events (user_id,kind,ref,points,created_at) VALUES (?,?,?,?,?)", [$r['student_id'], 'lesson', $r['lesson_id'] . ':v' . $r['content_version'], XP_RULES['lesson'], $r['completed_at']]);
    q("INSERT IGNORE INTO activity_days (user_id, day) VALUES (?, DATE(?))", [$r['student_id'], $r['completed_at']]);
}
foreach (all("SELECT id, student_id, submitted_at FROM exam_attempts WHERE status<>'in_progress'") as $r) {
    q("INSERT IGNORE INTO xp_events (user_id,kind,ref,points,created_at) VALUES (?,?,?,?,?)", [$r['student_id'], 'attempt', (string)$r['id'], XP_RULES['attempt'], $r['submitted_at']]);
}
foreach (all("SELECT student_id, course_id, issued_at FROM certificates WHERE status='active'") as $r) {
    q("INSERT IGNORE INTO xp_events (user_id,kind,ref,points,created_at) VALUES (?,?,?,?,?)", [$r['student_id'], 'pass', (string)$r['course_id'], XP_RULES['pass'], $r['issued_at']]);
}
foreach (array_unique(array_column(all("SELECT DISTINCT user_id FROM activity_days"), 'user_id')) as $uid) {
    foreach (all("SELECT day FROM activity_days WHERE user_id=?", [$uid]) as $d)
        q("INSERT IGNORE INTO xp_events (user_id,kind,ref,points,created_at) VALUES (?,?,?,?,?)", [$uid, 'daily', $d['day'], XP_RULES['daily'], $d['day'] . ' 12:00:00']);
}
require __DIR__ . '/inc/seed_content.php';
foreach (apply_seed_content((int)scalar("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")) as $line) echo "  $line\n";
echo "Migration applied.\n";
