<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

$id = (int)($_GET['id'] ?? 0);
$c = $id ? one("SELECT * FROM courses WHERE id=?", [$id]) : null;
if ($id && !$c) render_error(404, 'Course not found.');
$c = $c ?: ['title' => '', 'summary' => '', 'description' => '', 'syllabus' => '', 'category_id' => null, 'grade' => '', 'subject' => '',
    'difficulty' => 'beginner', 'estimated_hours' => '2', 'cover_theme' => 0, 'thumbnail_path' => null, 'featured' => 0];
$errors = [];

if (is_post()) {
    verify_csrf();
    $f = [
        'title' => trim((string)$_POST['title']), 'summary' => trim((string)$_POST['summary']),
        'description' => trim((string)$_POST['description']), 'syllabus' => trim((string)$_POST['syllabus']),
        'category_id' => (int)$_POST['category_id'] ?: null, 'grade' => trim((string)$_POST['grade']),
        'subject' => trim((string)$_POST['subject']),
        'difficulty' => in_array($_POST['difficulty'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $_POST['difficulty'] : 'beginner',
        'estimated_hours' => max(0.5, min(500, (float)$_POST['estimated_hours'])),
        'cover_theme' => max(0, min(count(COVER_THEMES) - 1, (int)$_POST['cover_theme'])),
        'featured' => isset($_POST['featured']) ? 1 : 0,
    ];
    if ($f['title'] === '' || mb_strlen($f['title']) > 160) $errors[] = 'Title is required (max 160 characters).';
    if (mb_strlen($f['summary']) > 300) $errors[] = 'Summary must be 300 characters or fewer.';

    $thumb = $c['thumbnail_path'];
    if (!empty($_FILES['thumbnail']['name'])) {
        $fi = $_FILES['thumbnail'];
        $mime = $fi['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($fi['tmp_name']) : '';
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext || $fi['size'] > 2 * 1024 * 1024) $errors[] = 'Thumbnail must be a JPG, PNG or WebP image under 2 MB.';
        else {
            $name = 'uploads/thumbs/' . bin2hex(random_bytes(8)) . '.' . $ext;
            move_uploaded_file($fi['tmp_name'], __DIR__ . '/../' . $name);
            $thumb = $name;
        }
    }
    if (isset($_POST['remove_thumb'])) $thumb = null;

    if (!$errors) {
        if ($id) {
            q("UPDATE courses SET title=?,summary=?,description=?,syllabus=?,category_id=?,grade=?,subject=?,difficulty=?,estimated_hours=?,cover_theme=?,featured=?,thumbnail_path=? WHERE id=?",
                [$f['title'], $f['summary'], $f['description'], $f['syllabus'], $f['category_id'], $f['grade'], $f['subject'], $f['difficulty'], $f['estimated_hours'], $f['cover_theme'], $f['featured'], $thumb, $id]);
            audit((int)$u['id'], 'course.update', 'course:' . $id);
            flash('success', 'Course details saved.');
        } else {
            $slug = $base = slugify($f['title']);
            for ($i = 2; scalar("SELECT 1 FROM courses WHERE slug=?", [$slug]); $i++) $slug = $base . '-' . $i;
            q("INSERT INTO courses (title,slug,summary,description,syllabus,category_id,grade,subject,difficulty,estimated_hours,cover_theme,featured,thumbnail_path,created_by,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'draft')",
                [$f['title'], $slug, $f['summary'], $f['description'], $f['syllabus'], $f['category_id'], $f['grade'], $f['subject'], $f['difficulty'], $f['estimated_hours'], $f['cover_theme'], $f['featured'], $thumb, $u['id']]);
            $id = (int)db()->lastInsertId();
            q("INSERT INTO exams (course_id, passing_percentage) VALUES (?,?)", [$id, DEFAULT_PASS_PERCENT]);
            audit((int)$u['id'], 'course.create', 'course:' . $id);
            flash('success', 'Course created as a draft. Add modules and video lessons next.');
        }
        redirect('admin/course_builder.php?id=' . $id);
    }
    $c = array_merge($c, $f, ['thumbnail_path' => $thumb]);
}
$cats = all("SELECT * FROM categories ORDER BY name");
page_header($id ? 'Edit course' : 'New course', 'admin/courses.php');
?>
<div class="container py-2" style="max-width:860px">
  <h1 class="section-title h3 mb-3"><?= $id ? 'Edit course details' : 'Create a course' ?></h1>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card-soft p-4">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-12"><label class="form-label fw-semibold" for="title">Title</label><input class="form-control" id="title" name="title" value="<?= e($c['title']) ?>" required maxlength="160"></div>
      <div class="col-12"><label class="form-label fw-semibold" for="summary">Short summary (card text)</label><input class="form-control" id="summary" name="summary" value="<?= e($c['summary']) ?>" maxlength="300"></div>
      <div class="col-12"><label class="form-label fw-semibold" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= e($c['description']) ?></textarea></div>
      <div class="col-12"><label class="form-label fw-semibold" for="syllabus">What students will learn (one per line)</label><textarea class="form-control" id="syllabus" name="syllabus" rows="4"><?= e($c['syllabus']) ?></textarea></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id"><option value="">—</option><?php foreach ($cats as $ct): ?><option value="<?= $ct['id'] ?>" <?= (int)$c['category_id'] === (int)$ct['id'] ? 'selected' : '' ?>><?= e($ct['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="subject">Subject</label><input class="form-control" id="subject" name="subject" value="<?= e($c['subject']) ?>"></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="grade">Target class (optional)</label><input class="form-control" id="grade" name="grade" value="<?= e($c['grade']) ?>" placeholder="e.g. Class 10"></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="difficulty">Difficulty</label><select class="form-select" id="difficulty" name="difficulty"><?php foreach (['beginner', 'intermediate', 'advanced'] as $d): ?><option value="<?= $d ?>" <?= $c['difficulty'] === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="estimated_hours">Estimated hours</label><input class="form-control" type="number" step="0.5" min="0.5" id="estimated_hours" name="estimated_hours" value="<?= e($c['estimated_hours']) ?>"></div>
      <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="featured" name="featured" <?= $c['featured'] ? 'checked' : '' ?>><label class="form-check-label" for="featured">Feature on home page</label></div></div>
      <div class="col-12"><label class="form-label fw-semibold">Cover style (used when no thumbnail)</label>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach (COVER_THEMES as $i => [$a, $b, $ic]): ?>
            <label style="cursor:pointer"><input type="radio" class="btn-check" name="cover_theme" value="<?= $i ?>" <?= (int)$c['cover_theme'] === $i ? 'checked' : '' ?>>
              <span class="btn p-0 border-2" style="width:72px;height:46px;background:linear-gradient(135deg,<?= $a ?>,<?= $b ?>);color:#fff;display:grid;place-items:center"><i class="bi <?= $ic ?>"></i></span></label>
          <?php endforeach; ?>
        </div></div>
      <div class="col-12"><label class="form-label fw-semibold" for="thumbnail">Thumbnail image (optional, JPG/PNG/WebP ≤ 2 MB)</label><input class="form-control" type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp">
        <?php if ($c['thumbnail_path']): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="rt" name="remove_thumb"><label class="form-check-label" for="rt">Remove current thumbnail</label></div><?php endif; ?></div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-light" href="<?= url($id ? 'admin/course_builder.php?id=' . $id : 'admin/courses.php') ?>">Cancel</a></div>
  </form>
</div>
<?php page_footer();
