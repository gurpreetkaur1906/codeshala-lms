<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/certificate_render.php';
$u = require_login();

$c = one("SELECT ce.*, us.name AS student_name, co.title AS course_title, co.certificate_design, a.percentage
          FROM certificates ce JOIN users us ON us.id=ce.student_id JOIN courses co ON co.id=ce.course_id
          JOIN exam_attempts a ON a.id=ce.exam_attempt_id WHERE ce.certificate_number=?", [(string)($_GET['no'] ?? '')]);
// Students see only their own; admins may open any for support/audit.
if (!$c || ($u['role'] !== 'admin' && (int)$c['student_id'] !== (int)$u['id'])) render_error(404, 'Certificate not found.');

$vurl = verify_url($c['certificate_number']);
$back = $u['role'] === 'admin' ? url('admin/certificates.php') : url('student/certificates.php');
$issued = strtotime($c['issued_at']);
// LinkedIn "Add to profile" (opens LinkedIn in a new tab; nothing is sent until the student confirms there)
$li = 'https://www.linkedin.com/profile/add?' . http_build_query([
    'startTask' => 'CERTIFICATION_NAME', 'name' => $c['course_title'], 'organizationName' => APP_NAME,
    'issueYear' => date('Y', $issued), 'issueMonth' => date('n', $issued), 'certUrl' => $vurl, 'certId' => $c['certificate_number'],
]);
$wa = 'https://wa.me/?text=' . rawurlencode('I just earned my "' . $c['course_title'] . '" certificate on ' . APP_NAME . '! 🎓 Verify it here: ' . $vurl);
$revoked = $c['status'] === 'revoked';
$toolbar = '<button class="pri" onclick="window.print()"><i class="bi bi-download"></i> Download PDF</button>'
    . (!$revoked ? '<a class="li" href="' . e($li) . '" target="_blank" rel="noopener"><i class="bi bi-linkedin"></i> Add to LinkedIn</a>'
                 . '<a class="wa" href="' . e($wa) . '" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Share on WhatsApp</a>'
                 . '<button class="sec" id="copyLink" data-url="' . e($vurl) . '"><i class="bi bi-link-45deg"></i> Copy verify link</button>' : '')
    . '<a class="sec" href="' . e($back) . '">Back</a>'
    . '<div class="note">For a PDF, choose <strong>Save as PDF</strong> in the print dialog (A4 landscape is preset).'
    . ($revoked ? ' <strong style="color:#B42318">This certificate has been REVOKED.</strong>' : '') . '</div>';

certificate_page('Certificate ' . $c['certificate_number'], [
    'name' => $c['student_name'], 'course' => $c['course_title'], 'date' => $c['issued_at'],
    'number' => $c['certificate_number'], 'pct' => (float)$c['percentage'], 'verify_url' => $vurl,
], $c['certificate_design'] ?: setting('certificate_design', 'heritage'), false, $toolbar);
