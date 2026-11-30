<?php
function render_course_card(array $c, array $enrolledIds = []): void
{
    $joined = in_array((int)$c['id'], $enrolledIds, true);
    $href = url('course.php?slug=' . rawurlencode($c['slug']));
    ?>
<div class="card-soft course-card">
  <a href="<?= $href ?>" class="text-decoration-none" tabindex="-1" aria-hidden="true"><?= course_cover($c) ?></a>
  <div class="p-3 p-lg-4 d-flex flex-column flex-grow-1">
    <div class="d-flex flex-wrap gap-1 mb-2">
      <?php if ($c['category_name'] ?? ''): ?><span class="chip chip-primary"><?= e($c['category_name']) ?></span><?php endif; ?>
      <span class="chip"><?= e(ucfirst($c['difficulty'])) ?></span>
      <?php if (!empty($c['rating_n'])): ?><span class="chip chip-warn"><i class="bi bi-star-fill"></i> <?= e($c['rating_avg']) ?> (<?= (int)$c['rating_n'] ?>)</span><?php endif; ?>
    </div>
    <h3 class="h5 mb-1"><a class="text-reset text-decoration-none stretched-link-not" href="<?= $href ?>"><?= e($c['title']) ?></a></h3>
    <p class="text-secondary small mb-3"><?= e($c['summary']) ?></p>
    <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
      <span class="small text-secondary mono"><i class="bi bi-play-circle"></i> <?= (int)$c['lesson_count'] ?> · <i class="bi bi-clock"></i> <?= fmt_duration((int)$c['total_seconds']) ?> · <i class="bi bi-people"></i> <?= (int)$c['enrolled_count'] ?></span>
      <?php if ($joined): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= url('student/learn.php?course=' . (int)$c['id']) ?>">Continue</a>
      <?php else: ?>
        <a class="btn btn-sm btn-primary" href="<?= $href ?>">Join</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php
}

function catalog_query(string $where = '', array $params = [], string $order = 'c.created_at DESC', int $limit = 60): array
{
    return all("SELECT c.*, cat.name AS category_name,
        (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=c.id) AS lesson_count,
        (SELECT COALESCE(SUM(l.duration_seconds),0) FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=c.id AND l.required=1) AS total_seconds,
        (SELECT COUNT(*) FROM enrollments en WHERE en.course_id=c.id AND en.status='active') AS enrolled_count,
        (SELECT ROUND(AVG(r.rating),1) FROM course_reviews r WHERE r.course_id=c.id) AS rating_avg,
        (SELECT COUNT(*) FROM course_reviews r WHERE r.course_id=c.id) AS rating_n
        FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id
        WHERE c.status='published' $where ORDER BY $order LIMIT $limit", $params);
}

function my_enrolled_ids(): array
{
    $u = current_user();
    if (!$u || $u['role'] !== 'student') return [];
    return array_map('intval', array_column(all("SELECT course_id FROM enrollments WHERE student_id=? AND status='active'", [$u['id']]), 'course_id'));
}
