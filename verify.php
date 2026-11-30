<?php
require __DIR__ . '/inc/bootstrap.php';

$id = strtoupper(trim((string)($_GET['id'] ?? '')));
$cert = null;
$limited = false;
if ($id !== '') {
    // simple per-session rate limit for public lookups
    $_SESSION['verify_hits'] = array_filter($_SESSION['verify_hits'] ?? [], fn($t) => $t > time() - 60);
    $_SESSION['verify_hits'][] = time();
    if (count($_SESSION['verify_hits']) > 20) {
        $limited = true;
    } else {
        $cert = one("SELECT ce.certificate_number, ce.issued_at, ce.status, ce.revoked_at, u.name, c.title
                     FROM certificates ce JOIN users u ON u.id=ce.student_id JOIN courses c ON c.id=ce.course_id
                     WHERE ce.certificate_number=?", [$id]);
    }
}
page_header('Verify a certificate');
?>
<div class="container py-3" style="max-width:640px">
  <h1 class="section-title h3 text-center">Verify a certificate</h1>
  <p class="text-secondary text-center">Enter the certificate number printed on the certificate, or scan its QR code.</p>
  <form class="d-flex gap-2 mb-4" method="get">
    <label class="visually-hidden" for="id">Certificate number</label>
    <input class="form-control form-control-lg" id="id" name="id" value="<?= e($id) ?>" placeholder="LS-2026-XXXXXXXX" required>
    <button class="btn btn-primary btn-lg">Verify</button>
  </form>
  <?php if ($limited): ?>
    <div class="alert alert-warning">Too many lookups. Please wait a minute and try again.</div>
  <?php elseif ($id !== '' && !$cert): ?>
    <div class="card-soft p-4 text-center"><i class="bi bi-x-octagon-fill text-danger display-5"></i><h2 class="h5 fw-bold mt-2">Not found</h2><p class="text-secondary mb-0">No certificate with number <strong><?= e($id) ?></strong> exists. Check the number and try again.</p></div>
  <?php elseif ($cert && $cert['status'] === 'revoked'): ?>
    <div class="card-soft p-4 text-center"><i class="bi bi-slash-circle-fill text-danger display-5"></i><h2 class="h5 fw-bold mt-2">Revoked</h2><p class="text-secondary mb-0">Certificate <strong><?= e($cert['certificate_number']) ?></strong> was revoked on <?= fmt_date($cert['revoked_at']) ?> and is no longer valid.</p></div>
  <?php elseif ($cert): ?>
    <div class="card-soft p-4 text-center">
      <i class="bi bi-patch-check-fill text-success display-5"></i>
      <h2 class="h5 fw-bold mt-2">Valid certificate</h2>
      <dl class="row text-start mt-3 mb-0">
        <dt class="col-5">Awarded to</dt><dd class="col-7"><?= e($cert['name']) ?></dd>
        <dt class="col-5">Course</dt><dd class="col-7"><?= e($cert['title']) ?></dd>
        <dt class="col-5">Issued</dt><dd class="col-7"><?= fmt_date($cert['issued_at']) ?></dd>
        <dt class="col-5">Number</dt><dd class="col-7"><code><?= e($cert['certificate_number']) ?></code></dd>
      </dl>
    </div>
  <?php endif; ?>
</div>
<?php page_footer();
