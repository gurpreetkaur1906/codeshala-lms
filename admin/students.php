<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

if (is_post()) {
    verify_csrf();
    $sid = (int)($_POST['id'] ?? 0);
    $s = one("SELECT * FROM users WHERE id=? AND role='student'", [$sid]);
    if ($s && ($_POST['action'] ?? '') === 'toggle_block') {
        $new = $s['status'] === 'active' ? 'blocked' : 'active';
        q("UPDATE users SET status=? WHERE id=?", [$new, $sid]);
        audit((int)$u['id'], 'student.' . ($new === 'blocked' ? 'block' : 'unblock'), 'user:' . $sid);
        flash('info', $s['name'] . ' is now ' . $new . '.');
    } elseif ($s && ($_POST['action'] ?? '') === 'remove_enrollment') {
        q("UPDATE enrollments SET status='removed' WHERE student_id=? AND course_id=?", [$sid, (int)$_POST['course_id']]);
        audit((int)$u['id'], 'enrollment.remove', 'user:' . $sid, ['course' => (int)$_POST['course_id']]);
        flash('info', 'Enrollment removed. Progress records are kept and return if the student re-joins.');
    }
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('admin/students.php')));
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $s = one("SELECT * FROM users WHERE id=? AND role='student'", [$id]);
    if (!$s) render_error(404, 'Student not found.');
    $courses = all("SELECT c.*, en.enrolled_at, en.status AS en_status FROM enrollments en JOIN courses c ON c.id=en.course_id WHERE en.student_id=? ORDER BY en.enrolled_at DESC", [$id]);
    $attempts = all("SELECT a.*, c.title FROM exam_attempts a JOIN exams e ON e.id=a.exam_id JOIN courses c ON c.id=e.course_id WHERE a.student_id=? ORDER BY a.started_at DESC", [$id]);
    $anoms = (int)scalar("SELECT COALESCE(SUM(anomalies),0) FROM watch_sessions WHERE student_id=?", [$id]);
    page_header($s['name'], 'admin/students.php'); ?>
<div class="container py-2">
  <div class="small"><a href="<?= url('admin/students.php') ?>">Students</a></div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="section-title h3 mb-0"><?= e($s['name']) ?></h1><div class="text-secondary small"><?= e($s['email']) ?> · joined <?= fmt_date($s['created_at']) ?> · <span class="chip <?= $s['status'] === 'active' ? 'chip-success' : 'chip-danger' ?>"><?= e($s['status']) ?></span> <?= $anoms ? '· <span class="chip chip-warn" title="Watch events rejected as implausible">' . $anoms . ' skipped-playback flags</span>' : '' ?></div></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-outline-<?= $s['status'] === 'active' ? 'danger' : 'success' ?>" name="action" value="toggle_block"><?= $s['status'] === 'active' ? 'Block account' : 'Unblock account' ?></button></form>
  </div>
  <div class="card-soft p-2 mb-4"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Course</th><th>Enrolled</th><th>Required videos</th><th></th></tr></thead><tbody>
    <?php foreach ($courses as $c): $p = course_progress($id, (int)$c['id']); ?>
      <tr><td><?= e($c['title']) ?> <?= $c['en_status'] !== 'active' ? '<span class="chip chip-danger">removed</span>' : '' ?></td><td class="small"><?= fmt_date($c['enrolled_at']) ?></td>
        <td style="min-width:160px"><?= progress_bar($p['pct']) ?><span class="small"><?= $p['done'] ?>/<?= $p['total'] ?> (<?= $p['pct'] ?>%)</span></td>
        <td class="text-end"><?php if ($c['en_status'] === 'active'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-light" name="action" value="remove_enrollment" onclick="return confirm('Remove this enrollment?')">Remove</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="4" class="empty">No enrollments.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <h2 class="h5 fw-bold">Exam attempts</h2>
  <div class="card-soft p-2"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Course</th><th>#</th><th>Started</th><th>Status</th><th>Score</th><th>Result</th></tr></thead><tbody>
    <?php foreach ($attempts as $a): ?>
      <tr><td><?= e($a['title']) ?></td><td><?= (int)$a['attempt_no'] ?></td><td class="small"><?= date('d M Y H:i', strtotime($a['started_at'])) ?></td><td><?= e($a['status']) ?></td>
        <td><?= $a['status'] === 'in_progress' ? '—' : (int)$a['earned_marks'] . '/' . (int)$a['total_marks'] . ' (' . e($a['percentage']) . '%)' ?></td>
        <td><?= $a['passed'] === null ? '—' : ($a['passed'] ? '<span class="chip chip-success">Pass</span>' : '<span class="chip chip-danger">Fail</span>') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$attempts): ?><tr><td colspan="6" class="empty">No attempts.</td></tr><?php endif; ?>
  </tbody></table></div></div>
</div>
<?php page_footer(); exit;
}

$search = trim((string)($_GET['q'] ?? ''));
$students = all("SELECT us.*, (SELECT COUNT(*) FROM enrollments en WHERE en.student_id=us.id AND en.status='active') AS courses,
   (SELECT COUNT(*) FROM certificates ce WHERE ce.student_id=us.id AND ce.status='active') AS certs
   FROM users us WHERE us.role='student' " . ($search !== '' ? "AND (us.name LIKE ? OR us.email LIKE ?)" : '') . " ORDER BY us.created_at DESC",
   $search !== '' ? ['%' . $search . '%', '%' . $search . '%'] : []);
page_header('Students', 'admin/students.php');
?>
<div class="container py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="section-title h3 mb-0">Students</h1>
    <form class="d-flex gap-2"><label class="visually-hidden" for="sq">Search</label><input class="form-control" id="sq" name="q" value="<?= e($search) ?>" placeholder="Search name or email"><button class="btn btn-light"><i class="bi bi-search"></i></button></form>
  </div>
  <div class="card-soft p-2"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Name</th><th>Email</th><th>Courses</th><th>Certificates</th><th>Status</th><th>Joined</th></tr></thead><tbody>
    <?php foreach ($students as $s): ?>
      <tr><td><a class="fw-semibold" href="<?= url('admin/students.php?id=' . (int)$s['id']) ?>"><?= e($s['name']) ?></a></td><td class="small"><?= e($s['email']) ?></td><td><?= (int)$s['courses'] ?></td><td><?= (int)$s['certs'] ?></td>
        <td><span class="chip <?= $s['status'] === 'active' ? 'chip-success' : 'chip-danger' ?>"><?= e($s['status']) ?></span></td><td class="small"><?= fmt_date($s['created_at']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$students): ?><tr><td colspan="6" class="empty">No students found.</td></tr><?php endif; ?>
  </tbody></table></div></div>
</div>
<?php page_footer();
