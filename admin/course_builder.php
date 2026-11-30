<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();
$id = (int)($_GET['id'] ?? 0);
$course = one("SELECT * FROM courses WHERE id=?", [$id]);
if (!$course) render_error(404, 'Course not found.');
$back = 'admin/course_builder.php?id=' . $id;

function swap_order(string $table, int $itemId, string $scopeCol, int $scopeId, int $dir): void
{
    $rows = all("SELECT id FROM $table WHERE $scopeCol=? ORDER BY sort_order, id", [$scopeId]);
    $ids = array_map('intval', array_column($rows, 'id'));
    $i = array_search($itemId, $ids, true);
    $j = $i === false ? false : $i + $dir;
    if ($i !== false && $j >= 0 && $j < count($ids)) [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    foreach ($ids as $pos => $rid) q("UPDATE $table SET sort_order=? WHERE id=?", [$pos + 1, $rid]);
}

if (is_post()) {
    verify_csrf();
    $a = (string)($_POST['action'] ?? '');
    $mid = (int)($_POST['module_id'] ?? 0);
    $lid = (int)($_POST['lesson_id'] ?? 0);
    $mod = $mid ? one("SELECT * FROM modules WHERE id=? AND course_id=?", [$mid, $id]) : null;
    $les = $lid ? one("SELECT l.* FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=? AND m.course_id=?", [$lid, $id]) : null;

    if ($a === 'add_module') {
        $t = trim((string)$_POST['title']);
        if ($t !== '') {
            q("INSERT INTO modules (course_id,title,sort_order) VALUES (?,?,?)", [$id, mb_substr($t, 0, 160), 1 + (int)scalar("SELECT COALESCE(MAX(sort_order),0) FROM modules WHERE course_id=?", [$id])]);
            flash('success', 'Module added.');
        }
    } elseif ($a === 'rename_module' && $mod) {
        q("UPDATE modules SET title=? WHERE id=?", [mb_substr(trim((string)$_POST['title']), 0, 160) ?: $mod['title'], $mid]);
    } elseif ($a === 'delete_module' && $mod) {
        q("DELETE FROM modules WHERE id=?", [$mid]);
        audit((int)$u['id'], 'module.delete', 'module:' . $mid);
        flash('info', 'Module and its lessons deleted.');
    } elseif (in_array($a, ['module_up', 'module_down'], true) && $mod) {
        swap_order('modules', $mid, 'course_id', $id, $a === 'module_up' ? -1 : 1);
    } elseif (in_array($a, ['lesson_up', 'lesson_down'], true) && $les) {
        swap_order('lessons', $lid, 'module_id', (int)$les['module_id'], $a === 'lesson_up' ? -1 : 1);
    } elseif ($a === 'toggle_required' && $les) {
        q("UPDATE lessons SET required=1-required WHERE id=?", [$lid]);
        audit((int)$u['id'], 'lesson.required_toggle', 'lesson:' . $lid);
    } elseif ($a === 'delete_lesson' && $les) {
        q("DELETE FROM lessons WHERE id=?", [$lid]);
        audit((int)$u['id'], 'lesson.delete', 'lesson:' . $lid);
        flash('info', 'Lesson deleted.');
    } elseif ($a === 'save_exam') {
        $pp = round(max(1, min(100, (float)$_POST['passing_percentage'])), 2);
        q("UPDATE exams SET title=?, question_count=?, duration_minutes=?, max_attempts=?, passing_percentage=?, shuffle_options=?, status=? WHERE course_id=?", [
            mb_substr(trim((string)$_POST['title']), 0, 160) ?: 'Final Exam',
            max(1, min(200, (int)$_POST['question_count'])), max(1, min(600, (int)$_POST['duration_minutes'])),
            max(1, min(50, (int)$_POST['max_attempts'])), $pp, isset($_POST['shuffle_options']) ? 1 : 0,
            ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active', $id]);
        audit((int)$u['id'], 'exam.update', 'course:' . $id, ['pass' => $pp]);
        flash('success', 'Exam settings saved.');
    }
    redirect($back);
}

if (!exam_for_course($id)) q("INSERT INTO exams (course_id, passing_percentage) VALUES (?,?)", [$id, DEFAULT_PASS_PERCENT]);
$exam = exam_for_course($id);
$modules = all("SELECT * FROM modules WHERE course_id=? ORDER BY sort_order,id", [$id]);
$lessons = course_lessons($id);
$byModule = [];
foreach ($lessons as $l) $byModule[$l['module_id']][] = $l;
$reqCount = count(array_filter($lessons, fn($l) => $l['required']));
$qCount = active_question_count($id);
$students = all("SELECT us.id, us.name, us.email, en.enrolled_at FROM enrollments en JOIN users us ON us.id=en.student_id WHERE en.course_id=? AND en.status='active' ORDER BY us.name", [$id]);

page_header('Course builder', 'admin/courses.php');
?>
<div class="container py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <div class="small text-secondary"><a href="<?= url('admin/courses.php') ?>">Courses</a> / Builder</div>
      <h1 class="section-title h3 mb-1"><?= e($course['title']) ?></h1>
      <span class="chip <?= $course['status'] === 'published' ? 'chip-success' : 'chip-warn' ?>"><?= e($course['status']) ?></span>
      <span class="chip"><?= count($lessons) ?> lessons · <?= $reqCount ?> required</span>
      <span class="chip"><?= $qCount ?> active questions</span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-light" href="<?= url('admin/course_form.php?id=' . $id) ?>"><i class="bi bi-pencil"></i> Details</a>
      <a class="btn btn-light" href="<?= url('course.php?slug=' . rawurlencode($course['slug'])) ?>"><i class="bi bi-eye"></i> Preview</a>
      <a class="btn btn-light" href="<?= url('admin/questions.php?course=' . $id) ?>"><i class="bi bi-patch-question"></i> Questions</a>
      <form method="post" action="<?= url('admin/courses.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <?= $course['status'] === 'published' ? '<button class="btn btn-outline-secondary" name="action" value="unpublish">Unpublish</button>' : '<button class="btn btn-success" name="action" value="publish"><i class="bi bi-send"></i> Publish</button>' ?></form>
    </div>
  </div>
  <?php if ($reqCount === 0): ?><div class="alert alert-warning small"><i class="bi bi-exclamation-triangle"></i> No required video lessons yet. The final exam will stay locked for students until at least one required lesson exists.</div><?php endif; ?>
  <?php if ($qCount < (int)$exam['question_count']): ?><div class="alert alert-info small"><i class="bi bi-info-circle"></i> The exam asks for <?= (int)$exam['question_count'] ?> questions but the bank has <?= $qCount ?>. Each attempt will use <?= min($qCount, (int)$exam['question_count']) ?>. Add more questions for better variety between attempts.</div><?php endif; ?>

  <ul class="nav nav-tabs admin-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#t-content" type="button">Content</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-exam" type="button">Final exam</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-students" type="button">Students (<?= count($students) ?>)</button></li>
  </ul>
  <div class="tab-content">
    <div class="tab-pane fade show active" id="t-content">
      <?php foreach ($modules as $mi => $m): ?>
        <div class="card-soft p-3 mb-3">
          <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
            <form method="post" class="d-flex gap-2 flex-grow-1"><?= csrf_field() ?><input type="hidden" name="action" value="rename_module"><input type="hidden" name="module_id" value="<?= $m['id'] ?>">
              <input class="form-control fw-bold" name="title" value="<?= e($m['title']) ?>" aria-label="Module title"><button class="btn btn-light" title="Save name"><i class="bi bi-check-lg"></i></button></form>
            <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="module_id" value="<?= $m['id'] ?>">
              <button class="btn btn-light btn-sm" name="action" value="module_up" <?= $mi === 0 ? 'disabled' : '' ?> title="Move up"><i class="bi bi-arrow-up"></i></button>
              <button class="btn btn-light btn-sm" name="action" value="module_down" <?= $mi === count($modules) - 1 ? 'disabled' : '' ?> title="Move down"><i class="bi bi-arrow-down"></i></button>
              <button class="btn btn-light btn-sm text-danger" name="action" value="delete_module" onclick="return confirm('Delete this module and all its lessons? Student progress on those lessons is lost.')" title="Delete module"><i class="bi bi-trash"></i></button>
            </form>
          </div>
          <?php $ml = $byModule[$m['id']] ?? []; foreach ($ml as $li => $l): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 border-top py-2">
              <i class="bi bi-play-btn text-primary"></i>
              <div class="flex-grow-1" style="min-width:180px">
                <a class="fw-semibold" href="<?= url('admin/lesson_form.php?id=' . (int)$l['id']) ?>"><?= e($l['title']) ?></a>
                <div class="small text-secondary"><?= fmt_duration((int)$l['duration_seconds']) ?> · v<?= (int)$l['content_version'] ?>
                  <?= $l['video_path'] ? '· uploaded file' : ($l['video_url'] ? '· external URL' : '· <span class="text-danger">no video yet</span>') ?>
                  <?= $l['resource_path'] ? '· PDF notes' : '' ?></div>
              </div>
              <form method="post" class="d-flex gap-1 align-items-center"><?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= $l['id'] ?>">
                <button class="btn btn-sm <?= $l['required'] ? 'btn-primary' : 'btn-outline-secondary' ?>" name="action" value="toggle_required" title="Toggle required"><?= $l['required'] ? 'Required' : 'Optional' ?></button>
                <button class="btn btn-light btn-sm" name="action" value="lesson_up" <?= $li === 0 ? 'disabled' : '' ?> title="Move up"><i class="bi bi-arrow-up"></i></button>
                <button class="btn btn-light btn-sm" name="action" value="lesson_down" <?= $li === count($ml) - 1 ? 'disabled' : '' ?> title="Move down"><i class="bi bi-arrow-down"></i></button>
                <a class="btn btn-light btn-sm" href="<?= url('admin/lesson_form.php?id=' . (int)$l['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                <button class="btn btn-light btn-sm text-danger" name="action" value="delete_lesson" onclick="return confirm('Delete this lesson?')" title="Delete"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
          <a class="btn btn-sm btn-outline-primary mt-2" href="<?= url('admin/lesson_form.php?module=' . (int)$m['id']) ?>"><i class="bi bi-plus-lg"></i> Add video lesson</a>
        </div>
      <?php endforeach; ?>
      <form method="post" class="card-soft p-3 d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="add_module">
        <input class="form-control" name="title" placeholder="New module title, e.g. Chapter 1: Real Numbers" required aria-label="New module title">
        <button class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Add module</button></form>
    </div>

    <div class="tab-pane fade" id="t-exam">
      <form method="post" class="card-soft p-4" style="max-width:720px"><?= csrf_field() ?><input type="hidden" name="action" value="save_exam">
        <div class="row g-3">
          <div class="col-md-8"><label class="form-label fw-semibold" for="et">Exam title</label><input class="form-control" id="et" name="title" value="<?= e($exam['title']) ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold" for="es">Status</label><select class="form-select" id="es" name="status"><option value="active" <?= $exam['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $exam['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
          <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="eq">Questions per attempt</label><input class="form-control" type="number" min="1" id="eq" name="question_count" value="<?= (int)$exam['question_count'] ?>"></div>
          <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="ed">Duration (min)</label><input class="form-control" type="number" min="1" id="ed" name="duration_minutes" value="<?= (int)$exam['duration_minutes'] ?>"></div>
          <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="ea">Max attempts</label><input class="form-control" type="number" min="1" id="ea" name="max_attempts" value="<?= (int)$exam['max_attempts'] ?>"></div>
          <div class="col-6 col-md-3"><label class="form-label fw-semibold" for="ep">Pass mark (%)</label><input class="form-control" type="number" step="0.01" min="1" max="100" id="ep" name="passing_percentage" value="<?= e($exam['passing_percentage']) ?>"><div class="form-text">Pass when score ≥ this.</div></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="so" name="shuffle_options" <?= $exam['shuffle_options'] ? 'checked' : '' ?>><label class="form-check-label" for="so">Shuffle answer options (question order and selection are always randomized per attempt)</label></div></div>
        </div>
        <button class="btn btn-primary mt-3">Save exam settings</button>
      </form>
    </div>

    <div class="tab-pane fade" id="t-students">
      <div class="card-soft p-2"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Student</th><th>Joined</th><th>Required videos</th><th>Best score</th><th>Certificate</th></tr></thead>
        <tbody>
        <?php foreach ($students as $s): $p = course_progress((int)$s['id'], $id);
            $best = scalar("SELECT MAX(percentage) FROM exam_attempts WHERE exam_id=? AND student_id=? AND status<>'in_progress'", [$exam['id'], $s['id']]);
            $ce = one("SELECT certificate_number FROM certificates WHERE student_id=? AND course_id=? AND status='active'", [$s['id'], $id]); ?>
          <tr>
            <td><a href="<?= url('admin/students.php?id=' . (int)$s['id']) ?>"><?= e($s['name']) ?></a><div class="small text-secondary"><?= e($s['email']) ?></div></td>
            <td class="small"><?= fmt_date($s['enrolled_at']) ?></td>
            <td style="min-width:150px"><?= progress_bar($p['pct']) ?><span class="small"><?= $p['done'] ?>/<?= $p['total'] ?></span></td>
            <td><?= $best !== null ? e($best) . '%' : '—' ?></td>
            <td><?= $ce ? '<a href="' . url('student/certificate.php?no=' . rawurlencode($ce['certificate_number'])) . '"><span class="chip chip-success">' . e($ce['certificate_number']) . '</span></a>' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$students): ?><tr><td colspan="5" class="empty">No students enrolled yet.</td></tr><?php endif; ?>
        </tbody>
      </table></div></div>
    </div>
  </div>
</div>
<?php page_footer('<script>const h=location.hash;if(h){const b=document.querySelector(\'[data-bs-target="\'+h+\'"]\');if(b)bootstrap.Tab.getOrCreateInstance(b).show();}</script>');
