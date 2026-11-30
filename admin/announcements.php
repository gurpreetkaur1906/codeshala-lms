<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

if (is_post()) {
    verify_csrf();
    $a = (string)($_POST['action'] ?? '');
    if ($a === 'post') {
        $title = trim((string)$_POST['title']);
        $body = trim((string)$_POST['body']);
        $cid = (int)($_POST['course_id'] ?? 0) ?: null;
        if ($title === '' || $body === '' || mb_strlen($title) > 160) {
            flash('danger', 'Title (max 160 characters) and message are required.');
        } else {
            q("INSERT INTO announcements (title, body, course_id, created_by) VALUES (?,?,?,?)", [$title, $body, $cid, $u['id']]);
            // notify the audience
            $ids = $cid ? array_column(all("SELECT student_id FROM enrollments WHERE course_id=? AND status='active'", [$cid]), 'student_id')
                        : array_column(all("SELECT id FROM users WHERE role='student' AND status='active'"), 'id');
            foreach ($ids as $sid) notify((int)$sid, '📢 ' . $title, 'student/dashboard.php', 'bi-megaphone-fill');
            audit((int)$u['id'], 'announcement.post', 'announcement', ['title' => $title, 'course' => $cid]);
            flash('success', 'Announcement posted and ' . count($ids) . ' student(s) notified.');
        }
    } elseif ($a === 'delete') {
        q("DELETE FROM announcements WHERE id=?", [(int)$_POST['id']]);
        flash('info', 'Announcement deleted.');
    }
    redirect('admin/announcements.php');
}
$courses = all("SELECT id, title FROM courses WHERE status<>'archived' ORDER BY title");
$list = all("SELECT a.*, c.title AS course_title FROM announcements a LEFT JOIN courses c ON c.id=a.course_id ORDER BY a.created_at DESC");
page_header('Announcements', 'admin/announcements.php');
?>
<div class="container py-2">
  <h1 class="section-title h2 mb-3">Announcements</h1>
  <div class="row g-4">
    <div class="col-lg-5">
      <form method="post" class="card-soft p-4"><?= csrf_field() ?><input type="hidden" name="action" value="post">
        <h2 class="h5">New announcement</h2>
        <div class="mb-2"><label class="form-label small fw-semibold" for="t">Title</label><input class="form-control" id="t" name="title" maxlength="160" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold" for="b">Message</label><textarea class="form-control" id="b" name="body" rows="5" required></textarea></div>
        <div class="mb-3"><label class="form-label small fw-semibold" for="c">Audience</label><select class="form-select" id="c" name="course_id"><option value="">All students</option><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>">Students of: <?= e($c['title']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary"><i class="bi bi-megaphone"></i> Post &amp; notify</button>
        <p class="small text-secondary mt-2 mb-0">Students see it on their dashboard and get an in-app notification.</p>
      </form>
    </div>
    <div class="col-lg-7">
      <?php foreach ($list as $a): ?>
        <div class="card-soft p-3 mb-2">
          <div class="d-flex justify-content-between gap-2"><strong><?= e($a['title']) ?></strong>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-light text-danger" onclick="return confirm('Delete this announcement?')" aria-label="Delete"><i class="bi bi-trash"></i></button></form></div>
          <div class="small text-secondary mb-1"><?= fmt_date($a['created_at']) ?> · <?= $a['course_title'] ? e($a['course_title']) : 'All students' ?></div>
          <div style="white-space:pre-line"><?= e($a['body']) ?></div>
        </div>
      <?php endforeach; ?>
      <?php if (!$list): ?><div class="card-soft empty"><i class="bi bi-megaphone"></i>No announcements yet.</div><?php endif; ?>
    </div>
  </div>
</div>
<?php page_footer();
