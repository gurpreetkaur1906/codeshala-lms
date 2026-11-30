<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $c = one("SELECT * FROM courses WHERE id=?", [$id]);
    if ($c) {
        if ($action === 'publish') {
            $req = (int)scalar("SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=? AND l.required=1", [$id]);
            if ($req === 0) flash('warning', 'Published, but note: with no required video lessons, the final exam stays locked.');
            q("UPDATE courses SET status='published' WHERE id=?", [$id]);
            audit((int)$u['id'], 'course.publish', 'course:' . $id);
            flash('success', '"' . $c['title'] . '" is now published and open for enrollment.');
        } elseif ($action === 'unpublish') {
            q("UPDATE courses SET status='draft' WHERE id=?", [$id]);
            audit((int)$u['id'], 'course.unpublish', 'course:' . $id);
            flash('info', '"' . $c['title'] . '" moved back to draft. Existing students keep their records.');
        } elseif ($action === 'archive') {
            q("UPDATE courses SET status='archived', featured=0 WHERE id=?", [$id]);
            audit((int)$u['id'], 'course.archive', 'course:' . $id);
            flash('info', '"' . $c['title'] . '" archived.');
        } elseif ($action === 'feature') {
            q("UPDATE courses SET featured=1-featured WHERE id=?", [$id]);
        } elseif ($action === 'delete') {
            if ((int)scalar("SELECT COUNT(*) FROM enrollments WHERE course_id=?", [$id]) > 0) {
                flash('danger', 'This course has enrolled students. Archive it instead of deleting, so their records and certificates remain.');
            } else {
                q("DELETE FROM courses WHERE id=?", [$id]);
                audit((int)$u['id'], 'course.delete', 'course:' . $id, ['title' => $c['title']]);
                flash('success', 'Course deleted.');
            }
        }
    }
    redirect('admin/courses.php');
}

$courses = all("SELECT c.*, cat.name AS category_name,
  (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=c.id) AS lessons,
  (SELECT COUNT(*) FROM enrollments en WHERE en.course_id=c.id AND en.status='active') AS enrolled,
  (SELECT COUNT(*) FROM questions qq WHERE qq.course_id=c.id AND qq.status='active') AS questions
  FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id ORDER BY FIELD(c.status,'published','draft','archived'), c.title");
page_header('Courses', 'admin/courses.php');
?>
<div class="container py-2">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="section-title h3 mb-0">Courses</h1>
    <a class="btn btn-primary" href="<?= url('admin/course_form.php') ?>"><i class="bi bi-plus-lg"></i> New course</a>
  </div>
  <div class="card-soft p-2"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Course</th><th>Status</th><th>Lessons</th><th>Questions</th><th>Enrolled</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td><a class="fw-semibold" href="<?= url('admin/course_builder.php?id=' . (int)$c['id']) ?>"><?= e($c['title']) ?></a>
          <div class="small text-secondary"><?= e($c['category_name'] ?? '') ?> <?= $c['grade'] ? '· ' . e($c['grade']) : '' ?> <?= $c['featured'] ? '· <i class="bi bi-star-fill text-warning"></i> Featured' : '' ?></div></td>
        <td><span class="chip <?= ['published' => 'chip-success', 'draft' => 'chip-warn', 'archived' => ''][$c['status']] ?>"><?= e($c['status']) ?></span></td>
        <td><?= (int)$c['lessons'] ?></td><td><?= (int)$c['questions'] ?></td><td><?= (int)$c['enrolled'] ?></td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-light" href="<?= url('admin/course_builder.php?id=' . (int)$c['id']) ?>" title="Builder"><i class="bi bi-tools"></i></a>
          <a class="btn btn-sm btn-light" href="<?= url('course.php?slug=' . rawurlencode($c['slug'])) ?>" title="Preview"><i class="bi bi-eye"></i></a>
          <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <?php if ($c['status'] === 'published'): ?>
              <button class="btn btn-sm btn-light" name="action" value="feature" title="Toggle featured"><i class="bi bi-star<?= $c['featured'] ? '-fill text-warning' : '' ?>"></i></button>
              <button class="btn btn-sm btn-outline-secondary" name="action" value="unpublish">Unpublish</button>
            <?php else: ?>
              <button class="btn btn-sm btn-success" name="action" value="publish">Publish</button>
            <?php endif; ?>
            <?php if ($c['status'] !== 'archived'): ?><button class="btn btn-sm btn-light" name="action" value="archive" title="Archive" onclick="return confirm('Archive this course? Students will no longer see it.')"><i class="bi bi-archive"></i></button><?php endif; ?>
            <button class="btn btn-sm btn-light text-danger" name="action" value="delete" title="Delete" onclick="return confirm('Delete this course permanently? This cannot be undone.')"><i class="bi bi-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="6" class="empty">No courses yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div>
</div>
<?php page_footer();
