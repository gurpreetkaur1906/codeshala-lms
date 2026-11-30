<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
$certs = all("SELECT ce.*, c.title FROM certificates ce JOIN courses c ON c.id=ce.course_id WHERE ce.student_id=? ORDER BY ce.issued_at DESC", [$u['id']]);
page_header('My Certificates', 'student/certificates.php');
?>
<div class="container py-2">
  <h1 class="section-title h3 mb-3">My certificates</h1>
  <?php if (!$certs): ?><div class="card-soft empty"><i class="bi bi-award"></i>No certificates yet. Finish all required videos in a course and score 60% or more on its final exam.</div><?php endif; ?>
  <div class="row g-4">
    <?php foreach ($certs as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card-soft p-4 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <span class="stat"><span class="ic" style="background:#fef3c7;color:#b45309"><i class="bi bi-award-fill"></i></span></span>
          <?= $c['status'] === 'active' ? '<span class="chip chip-success">Valid</span>' : '<span class="chip chip-danger">Revoked</span>' ?>
        </div>
        <div class="fw-bold"><?= e($c['title']) ?></div>
        <div class="small text-secondary mb-3">Issued <?= fmt_date($c['issued_at']) ?> · <code><?= e($c['certificate_number']) ?></code></div>
        <?php if ($c['status'] === 'active'): ?><a class="btn btn-primary mt-auto" href="<?= url('student/certificate.php?no=' . rawurlencode($c['certificate_number'])) ?>"><i class="bi bi-eye"></i> View / Download PDF</a><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php page_footer();
