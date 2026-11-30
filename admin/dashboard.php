<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

$s = one("SELECT
  (SELECT COUNT(*) FROM users WHERE role='student') AS students,
  (SELECT COUNT(*) FROM courses WHERE status='published') AS published,
  (SELECT COUNT(*) FROM courses WHERE status='draft') AS drafts,
  (SELECT COUNT(*) FROM enrollments WHERE status='active') AS enrollments,
  (SELECT COUNT(*) FROM exam_attempts WHERE status<>'in_progress') AS attempts,
  (SELECT COUNT(*) FROM exam_attempts WHERE passed=1) AS passes,
  (SELECT COUNT(*) FROM certificates WHERE status='active') AS certs");
$passRate = $s['attempts'] ? round($s['passes'] * 100 / $s['attempts'], 1) : 0;

$courses = all("SELECT c.id, c.title, c.status,
   (SELECT COUNT(*) FROM enrollments en WHERE en.course_id=c.id AND en.status='active') AS enrolled,
   (SELECT COUNT(*) FROM certificates ce WHERE ce.course_id=c.id AND ce.status='active') AS certs
   FROM courses c WHERE c.status<>'archived' ORDER BY enrolled DESC, c.title");
foreach ($courses as &$c) {
    $complete = 0;
    foreach (all("SELECT student_id FROM enrollments WHERE course_id=? AND status='active'", [$c['id']]) as $en) {
        if (course_progress((int)$en['student_id'], (int)$c['id'])['complete']) $complete++;
    }
    $c['video_complete'] = $complete;
}
unset($c);
$recent = all("SELECT a.*, us.name, co.title FROM exam_attempts a JOIN users us ON us.id=a.student_id JOIN exams e ON e.id=a.exam_id JOIN courses co ON co.id=e.course_id
               WHERE a.status<>'in_progress' ORDER BY a.submitted_at DESC LIMIT 8");
page_header('Admin Dashboard', 'admin/dashboard.php');
?>
<div class="container py-2">
  <div class="welcome mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="role-pill role-admin"><i class="bi bi-shield-lock-fill"></i> Admin Dashboard</span>
      <h1 class="h3 fw-bold mt-2 mb-0">Platform overview</h1>
    </div>
    <div class="d-flex gap-2"><a class="btn btn-light" href="<?= url('admin/course_form.php') ?>"><i class="bi bi-plus-lg"></i> New course</a></div>
  </div>
  <div class="row g-3 mb-4">
    <?php foreach ([
        ['Students', $s['students'], 'bi-people-fill', '#e0f2fe', '#0369a1'],
        ['Published courses', $s['published'] . ($s['drafts'] ? ' <small class="text-secondary fs-6">+' . $s['drafts'] . ' draft</small>' : ''), 'bi-collection-play-fill', '#eef2ff', '#4f46e5'],
        ['Enrollments', $s['enrollments'], 'bi-person-check-fill', '#dcfce7', '#15803d'],
        ['Exam pass rate', $passRate . '%', 'bi-graph-up-arrow', '#fef3c7', '#b45309'],
        ['Certificates', $s['certs'], 'bi-award-fill', '#fce7f3', '#be185d'],
    ] as [$l, $n, $i, $bg, $fg]): ?>
      <div class="col-6 col-lg"><div class="card-soft stat d-flex gap-3 align-items-center"><span class="ic" style="background:<?= $bg ?>;color:<?= $fg ?>"><i class="bi <?= $i ?>"></i></span><div><div class="num"><?= $n ?></div><div class="lbl"><?= $l ?></div></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card-soft p-3">
        <h2 class="h6 fw-bold mb-3">Course completion</h2>
        <div class="table-responsive"><table class="table align-middle mb-0">
          <thead><tr><th>Course</th><th>Status</th><th>Enrolled</th><th>Videos 100%</th><th>Certified</th></tr></thead>
          <tbody>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><a href="<?= url('admin/course_builder.php?id=' . (int)$c['id']) ?>"><?= e($c['title']) ?></a></td>
              <td><span class="chip <?= $c['status'] === 'published' ? 'chip-success' : 'chip-warn' ?>"><?= e($c['status']) ?></span></td>
              <td><?= (int)$c['enrolled'] ?></td>
              <td><?= (int)$c['video_complete'] ?></td>
              <td><?= (int)$c['certs'] ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card-soft p-3">
        <h2 class="h6 fw-bold mb-3">Recent exam results</h2>
        <?php if (!$recent): ?><div class="empty py-3">No attempts yet.</div><?php endif; ?>
        <?php foreach ($recent as $r): ?>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
            <span><span class="fw-semibold"><?= e($r['name']) ?></span><br><span class="text-secondary"><?= e($r['title']) ?> · #<?= (int)$r['attempt_no'] ?></span></span>
            <span class="text-end"><?= e($r['percentage']) ?>%<br><?= $r['passed'] ? '<span class="chip chip-success">Pass</span>' : '<span class="chip chip-danger">Fail</span>' ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php page_footer();
