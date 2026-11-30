<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
expire_overdue_attempts((int)$u['id']);
$courses = all("SELECT c.* FROM enrollments en JOIN courses c ON c.id=en.course_id WHERE en.student_id=? AND en.status='active' ORDER BY c.title", [$u['id']]);
$attempts = all("SELECT a.*, c.title AS course_title FROM exam_attempts a JOIN exams e ON e.id=a.exam_id JOIN courses c ON c.id=e.course_id
                 WHERE a.student_id=? ORDER BY a.started_at DESC", [$u['id']]);
page_header('My Progress', 'student/progress.php');
?>
<div class="container py-2">
  <h1 class="section-title h3 mb-3">My progress</h1>
  <?php if (!$courses): ?><div class="card-soft empty mb-4"><i class="bi bi-graph-up"></i>Join a course to start tracking progress.</div><?php endif; ?>
  <?php foreach ($courses as $c):
      $lessons = course_lessons((int)$c['id']);
      $pm = lesson_progress_map((int)$u['id'], (int)$c['id']);
      $p = course_progress((int)$u['id'], (int)$c['id']); ?>
    <div class="card-soft p-3 p-md-4 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 fw-bold mb-0"><?= e($c['title']) ?></h2>
        <span class="small"><?= $p['done'] ?>/<?= $p['total'] ?> required lessons · <strong><?= $p['pct'] ?>%</strong></span>
      </div>
      <?= progress_bar($p['pct'], 'mb-3') ?>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Lesson</th><th>Type</th><th>Watched</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($lessons as $l): $r = $pm[$l['id']] ?? null; $cov = $l['duration_seconds'] ? min(100, round((float)($r['credited_unique_seconds'] ?? 0) * 100 / $l['duration_seconds'])) : 0; ?>
          <tr>
            <td><a href="<?= url('student/learn.php?course=' . (int)$c['id'] . '&lesson=' . (int)$l['id']) ?>"><?= e($l['title']) ?></a></td>
            <td><?= $l['required'] ? '<span class="chip chip-primary">Required</span>' : '<span class="chip">Optional</span>' ?></td>
            <td style="min-width:120px"><?= progress_bar($cov) ?><span class="small text-secondary"><?= $cov ?>%</span></td>
            <td><?= !empty($r['completed_at']) ? '<span class="chip chip-success"><i class="bi bi-check"></i> Complete</span>' : '<span class="chip">Not complete</span>' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  <?php endforeach; ?>

  <h2 class="section-title h4 mt-4 mb-3">Exam history</h2>
  <div class="card-soft p-2">
    <?php if (!$attempts): ?><div class="empty py-3">No exam attempts yet.</div><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Course</th><th>Attempt</th><th>Date</th><th>Score</th><th>Result</th></tr></thead>
      <tbody>
      <?php foreach ($attempts as $a): ?>
        <tr>
          <td><?= e($a['course_title']) ?></td><td>#<?= (int)$a['attempt_no'] ?></td><td><?= date('d M Y H:i', strtotime($a['started_at'])) ?></td>
          <td><?= $a['status'] === 'in_progress' ? '—' : (int)$a['earned_marks'] . '/' . (int)$a['total_marks'] . ' (' . e($a['percentage']) . '%)' ?></td>
          <td><?php if ($a['status'] === 'in_progress'): ?><span class="chip chip-warn">In progress</span>
              <?php else: ?><a href="<?= url('student/result.php?attempt=' . (int)$a['id']) ?>"><?= $a['passed'] ? '<span class="chip chip-success">Pass</span>' : '<span class="chip chip-danger">Fail</span>' ?></a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
</div>
<?php page_footer();
