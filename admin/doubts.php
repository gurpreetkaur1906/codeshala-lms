<?php
// Admin inbox for lesson doubts: unanswered first, reply inline (replies notify the student).
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();
$filter = ($_GET['f'] ?? 'open') === 'all' ? 'all' : 'open';
$rows = all("SELECT d.*, us.name, l.title AS lesson_title, c.title AS course_title,
               (SELECT COUNT(*) FROM discussions r JOIN users ru ON ru.id=r.user_id WHERE r.parent_id=d.id AND ru.role='admin') AS staff_replies
             FROM discussions d JOIN users us ON us.id=d.user_id JOIN lessons l ON l.id=d.lesson_id JOIN modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id
             WHERE d.parent_id IS NULL " . ($filter === 'open' ? "HAVING staff_replies=0" : '') . " ORDER BY d.created_at DESC LIMIT 100");
$replies = [];
if ($rows) foreach (all("SELECT r.*, us.name, us.role FROM discussions r JOIN users us ON us.id=r.user_id WHERE r.parent_id IN (" . implode(',', array_map('intval', array_column($rows, 'id'))) . ") ORDER BY r.created_at") as $r) $replies[$r['parent_id']][] = $r;
page_header('Doubts', 'admin/doubts.php');
?>
<div class="container py-2" style="max-width:900px">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="section-title h2 mb-0">Student doubts</h1>
    <div class="btn-group"><a class="btn btn-sm <?= $filter === 'open' ? 'btn-primary' : 'btn-light' ?>" href="?f=open">Awaiting instructor</a><a class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-light' ?>" href="?f=all">All</a></div>
  </div>
  <?php foreach ($rows as $d): ?>
    <div class="card-soft p-3 mb-3 doubt">
      <div class="small text-secondary mb-1"><?= e($d['course_title']) ?> › <?= e($d['lesson_title']) ?></div>
      <div class="d-flex gap-2 align-items-center small mb-1"><span class="avatar" style="background:<?= avatar_color($d['name']) ?>"><?= e(initials($d['name'])) ?></span><strong><?= e($d['name']) ?></strong><span class="text-secondary"><?= date('d M, H:i', strtotime($d['created_at'])) ?></span></div>
      <div style="white-space:pre-line"><?= e($d['body']) ?></div>
      <?php foreach ($replies[$d['id']] ?? [] as $r): ?>
        <div class="reply <?= $r['role'] === 'admin' ? 'staff' : '' ?>"><div class="small"><strong><?= e($r['name']) ?></strong> <span class="text-secondary"><?= date('d M, H:i', strtotime($r['created_at'])) ?></span></div><div style="white-space:pre-line"><?= e($r['body']) ?></div></div>
      <?php endforeach; ?>
      <form method="post" action="<?= url('student/discuss.php') ?>" class="d-flex gap-2 mt-2"><?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$d['lesson_id'] ?>"><input type="hidden" name="parent_id" value="<?= (int)$d['id'] ?>">
        <textarea class="form-control form-control-sm" name="body" rows="2" maxlength="3000" required placeholder="Write the instructor reply…" aria-label="Reply"></textarea><button class="btn btn-primary btn-sm">Reply</button></form>
    </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="card-soft empty"><i class="bi bi-chat-square-dots"></i><?= $filter === 'open' ? 'No doubts are waiting for an answer. 🎉' : 'No doubts posted yet.' ?></div><?php endif; ?>
</div>
<?php page_footer();
