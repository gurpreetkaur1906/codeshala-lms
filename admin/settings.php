<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/certificate_render.php';
$u = require_admin();

if (is_post()) {
    verify_csrf();
    $d = (string)($_POST['certificate_design'] ?? '');
    if (isset(CERT_DESIGNS[$d])) set_setting('certificate_design', $d);
    foreach ((array)($_POST['course_design'] ?? []) as $cid => $cd) {
        q("UPDATE courses SET certificate_design=? WHERE id=?", [isset(CERT_DESIGNS[$cd]) ? $cd : null, (int)$cid]);
    }
    audit((int)$u['id'], 'settings.certificate_design', 'settings', ['default' => $d, 'courses' => $_POST['course_design'] ?? []]);
    flash('success', 'Certificate templates saved. Certificates (new and already issued) use the template of their course.');
    redirect('admin/settings.php');
}
$default = setting('certificate_design', 'heritage');
$courses = all("SELECT id, title, certificate_design, status FROM courses WHERE status<>'archived' ORDER BY title");
page_header('Settings', 'admin/settings.php');
?>
<div class="py-2">
  <h1 class="section-title h3 mb-1">Certificate templates</h1>
  <p class="text-secondary">Pick a default template, then optionally a different one for any course. Previews are visible to admins only.</p>
  <form method="post"><?= csrf_field() ?>
    <h2 class="h6 text-uppercase text-secondary mt-4 mb-3">Default template</h2>
    <div class="row g-4">
      <?php foreach (CERT_DESIGNS as $k => [$label, $desc]): ?>
        <div class="col-lg-4">
          <label class="card-soft p-3 d-block h-100 design-pick <?= $k === $default ? 'picked' : '' ?>" style="cursor:pointer">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="d-flex gap-2 align-items-center"><input class="form-check-input mt-0" type="radio" name="certificate_design" value="<?= $k ?>" <?= $k === $default ? 'checked' : '' ?>><strong><?= e($label) ?></strong></span>
              <?= $k === $default ? '<span class="chip chip-success">Default</span>' : '' ?>
            </div>
            <div class="ratio ratio-4x3 rounded-3 overflow-hidden border mb-2" style="background:#EEF0F6">
              <iframe src="<?= url('sample-certificate.php?embed=1&design=' . $k) ?>" title="<?= e($label) ?> preview" loading="lazy" style="transform:scale(.5);transform-origin:0 0;width:200%;height:200%;pointer-events:none;border:0"></iframe>
            </div>
            <div class="small text-secondary"><?= e($desc) ?></div>
          </label>
        </div>
      <?php endforeach; ?>
    </div>

    <h2 class="h6 text-uppercase text-secondary mt-5 mb-3">Template per course</h2>
    <div class="card-soft p-2"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Course</th><th>Template</th><th class="text-end">Preview</th></tr></thead>
      <tbody>
      <?php foreach ($courses as $c): ?>
        <tr>
          <td class="fw-semibold"><?= e($c['title']) ?> <?= $c['status'] !== 'published' ? '<span class="chip chip-warn">' . e($c['status']) . '</span>' : '' ?></td>
          <td style="min-width:220px"><label class="visually-hidden" for="cd<?= $c['id'] ?>">Template for <?= e($c['title']) ?></label>
            <select class="form-select form-select-sm" id="cd<?= $c['id'] ?>" name="course_design[<?= (int)$c['id'] ?>]">
              <option value="">Use default (<?= e(CERT_DESIGNS[$default][0]) ?>)</option>
              <?php foreach (CERT_DESIGNS as $k => [$label]): ?><option value="<?= $k ?>" <?= $c['certificate_design'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></td>
          <td class="text-end"><a class="btn btn-sm btn-light" target="_blank" href="<?= url('sample-certificate.php?course=' . (int)$c['id']) ?>"><i class="bi bi-eye"></i> Preview</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div></div>
    <button class="btn btn-primary mt-4">Save templates</button>
  </form>
  <div class="card-soft p-4 mt-4">
    <h2 class="h6">Notes</h2>
    <ul class="small text-secondary mb-0">
      <li>Grades printed on certificates: <strong>Distinction</strong> ≥ 85%, <strong>First Class</strong> ≥ 70%, <strong>Pass</strong> otherwise.</li>
      <li>Pass mark, questions per attempt, time and attempts are set per course in Course builder → Final exam.</li>
    </ul>
  </div>
</div>
<?php page_footer();
