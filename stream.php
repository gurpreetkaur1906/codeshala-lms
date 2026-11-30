<?php
// Serves protected lesson videos (with HTTP Range support for seeking) and PDF notes
// only to admins and students enrolled in the course.
require __DIR__ . '/inc/bootstrap.php';

$u = current_user();
if (!$u) { http_response_code(401); exit('Login required'); }

$isResource = isset($_GET['resource']);
$lessonId = (int)($_GET[$isResource ? 'resource' : 'lesson'] ?? 0);
$l = one("SELECT l.*, m.course_id, c.status AS course_status FROM lessons l JOIN modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id WHERE l.id=?", [$lessonId]);
if (!$l) { http_response_code(404); exit('Not found'); }
if ($u['role'] !== 'admin' && !is_enrolled((int)$u['id'], (int)$l['course_id'])) { http_response_code(403); exit('Forbidden'); }

$rel = $isResource ? $l['resource_path'] : $l['video_path'];
$file = $rel ? realpath(__DIR__ . '/storage/' . $rel) : false;
$base = realpath(__DIR__ . '/storage');
if (!$file || !str_starts_with($file, $base) || !is_file($file)) { http_response_code(404); exit('File missing'); }

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mime = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg', 'pdf' => 'application/pdf'][$ext] ?? 'application/octet-stream';
$size = filesize($file);
session_write_close(); // don't block other requests while streaming

header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=3600');
if ($isResource) header('Content-Disposition: attachment; filename="lesson-' . $lessonId . '-notes.pdf"');

$start = 0; $end = $size - 1;
if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] === '' && $m[2] !== '') { $start = max(0, $size - (int)$m[2]); }
    else { $start = (int)$m[1]; if ($m[2] !== '') $end = min((int)$m[2], $size - 1); }
    if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));
$fp = fopen($file, 'rb');
fseek($fp, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fp)) {
    $chunk = fread($fp, (int)min(65536, $left));
    echo $chunk;
    $left -= strlen($chunk);
    flush();
}
fclose($fp);
