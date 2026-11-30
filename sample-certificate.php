<?php
// ADMIN ONLY: preview certificate templates (watermarked "SAMPLE"). Students never see this page.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/certificate_render.php';
require_admin();

$course = isset($_GET['course']) ? one("SELECT id, title, certificate_design FROM courses WHERE id=?", [(int)$_GET['course']]) : null;
$default = setting('certificate_design', 'heritage');
$inUse = $course['certificate_design'] ?? null ?: $default;
$design = isset(CERT_DESIGNS[$_GET['design'] ?? '']) ? $_GET['design'] : $inUse;
$embed = isset($_GET['embed']);

$toolbar = '';
if (!$embed) {
    $qs = $course ? '&course=' . (int)$course['id'] : '';
    foreach (CERT_DESIGNS as $k => [$label]) {
        $toolbar .= '<a class="sec ' . ($k === $design ? 'on' : '') . '" href="?design=' . $k . $qs . '">' . e($label) . ($k === $inUse ? ' · in use' : '') . '</a>';
    }
    $toolbar .= '<a class="pri" href="' . e(url('admin/settings.php')) . '"><i class="bi bi-arrow-left"></i> Back to settings</a>';
    $toolbar .= '<div class="note">Admin preview' . ($course ? ' for <strong>' . e($course['title']) . '</strong>' : '') . '. Students only see their own real certificate.</div>';
}

certificate_page('Certificate preview', [
    'name' => 'Student Name', 'course' => $course['title'] ?? 'Python Programming for Beginners', 'date' => date('Y-m-d'),
    'number' => 'CS-SAMPLE-0000', 'pct' => 88, 'verify_url' => verify_url('CS-SAMPLE-0000'),
], $design, true, $toolbar);
