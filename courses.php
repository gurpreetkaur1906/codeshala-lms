<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/course_card.php';

$qText = trim((string)($_GET['q'] ?? ''));
$cat = (int)($_GET['category'] ?? 0);
$grade = trim((string)($_GET['grade'] ?? ''));
$diff = (string)($_GET['difficulty'] ?? '');

$where = ''; $params = [];
if ($qText !== '') { $where .= ' AND (c.title LIKE ? OR c.summary LIKE ? OR c.subject LIKE ?)'; $like = '%' . $qText . '%'; array_push($params, $like, $like, $like); }
if ($cat) { $where .= ' AND c.category_id=?'; $params[] = $cat; }
if ($grade !== '') { $where .= ' AND c.grade=?'; $params[] = $grade; }
if (in_array($diff, ['beginner', 'intermediate', 'advanced'], true)) { $where .= ' AND c.difficulty=?'; $params[] = $diff; }

$courses = catalog_query($where, $params, 'c.featured DESC, c.title', 100);
$cats = all("SELECT * FROM categories ORDER BY name");
$grades = array_column(all("SELECT DISTINCT grade FROM courses WHERE status='published' AND grade<>'' ORDER BY grade"), 'grade');
$enrolled = my_enrolled_ids();

page_header('Browse courses', 'courses');
?>
<div class="container py-3">
  <span class="eyebrow"><i class="bi bi-collection-play"></i> Catalogue</span>
  <h1 class="section-title display-6 mt-2">All courses</h1>
  <p class="text-secondary">Every published course is free to join. Log in to save your progress.</p>
  <form class="card-soft p-3 mb-4 row g-2 align-items-end" method="get">
    <div class="col-md-<?= $grades ? 4 : 6 ?>"><label class="form-label small fw-semibold" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($qText) ?>" placeholder="Course, subject…"></div>
    <div class="col-6 col-md-2"><label class="form-label small fw-semibold" for="category">Category</label>
      <select class="form-select" id="category" name="category"><option value="">All</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <?php if ($grades): ?>
    <div class="col-6 col-md-2"><label class="form-label small fw-semibold" for="grade">Class</label>
      <select class="form-select" id="grade" name="grade"><option value="">All</option><?php foreach ($grades as $g): ?><option <?= $grade === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="col-6 col-md-2"><label class="form-label small fw-semibold" for="difficulty">Level</label>
      <select class="form-select" id="difficulty" name="difficulty"><option value="">All</option><?php foreach (['beginner', 'intermediate', 'advanced'] as $d): ?><option value="<?= $d ?>" <?= $diff === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-primary"><i class="bi bi-search"></i> Filter</button></div>
  </form>
  <?php if (!$courses): ?>
    <div class="card-soft empty"><i class="bi bi-search"></i>No courses match your filters.</div>
  <?php endif; ?>
  <div class="row g-4">
    <?php foreach ($courses as $c): ?><div class="col-sm-6 col-lg-4"><?php render_course_card($c, $enrolled); ?></div><?php endforeach; ?>
  </div>
</div>
<?php page_footer();
