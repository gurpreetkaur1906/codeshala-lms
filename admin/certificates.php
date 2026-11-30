<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_admin();

if (is_post()) {
    verify_csrf();
    $cid = (int)($_POST['id'] ?? 0);
    $c = one("SELECT * FROM certificates WHERE id=?", [$cid]);
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($c && ($_POST['action'] ?? '') === 'revoke' && $c['status'] === 'active') {
        if ($reason === '') { flash('danger', 'A reason is required to revoke a certificate.'); }
        else {
            q("UPDATE certificates SET status='revoked', active_key=NULL, revoked_reason=?, revoked_at=NOW() WHERE id=?", [mb_substr($reason, 0, 255), $cid]);
            audit((int)$u['id'], 'certificate.revoke', 'certificate:' . $c['certificate_number'], ['reason' => $reason]);
            flash('info', 'Certificate ' . $c['certificate_number'] . ' revoked.');
        }
    } elseif ($c && ($_POST['action'] ?? '') === 'reissue' && $c['status'] === 'revoked') {
        $pdo = db();
        $pdo->beginTransaction();
        if (scalar("SELECT 1 FROM certificates WHERE active_key=?", [$c['student_id'] . '-' . $c['course_id']])) {
            $pdo->rollBack();
            flash('warning', 'This student already has an active certificate for this course.');
        } elseif (!scalar("SELECT passed FROM exam_attempts WHERE id=?", [$c['exam_attempt_id']])) {
            $pdo->rollBack();
            flash('danger', 'The linked exam attempt is not a pass, so a certificate cannot be reissued.');
        } else {
            $new = issue_certificate((int)$c['student_id'], (int)$c['course_id'], (int)$c['exam_attempt_id'], (int)$u['id']);
            audit((int)$u['id'], 'certificate.reissue', 'certificate:' . $new['certificate_number'], ['replaces' => $c['certificate_number'], 'reason' => $reason]);
            $pdo->commit();
            flash('success', 'Reissued as ' . $new['certificate_number'] . '.');
        }
    }
    redirect('admin/certificates.php');
}

$certs = all("SELECT ce.*, us.name, us.email, co.title, a.percentage FROM certificates ce JOIN users us ON us.id=ce.student_id JOIN courses co ON co.id=ce.course_id JOIN exam_attempts a ON a.id=ce.exam_attempt_id ORDER BY ce.issued_at DESC");
$logs = all("SELECT l.*, us.name FROM audit_logs l LEFT JOIN users us ON us.id=l.actor_id WHERE l.action LIKE 'certificate.%' ORDER BY l.id DESC LIMIT 15");
page_header('Certificates', 'admin/certificates.php');
?>
<div class="container py-2">
  <h1 class="section-title h3 mb-3">Certificates</h1>
  <div class="card-soft p-2 mb-4"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Number</th><th>Student</th><th>Course</th><th>Score</th><th>Issued</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($certs as $c): ?>
      <tr>
        <td><a href="<?= url('student/certificate.php?no=' . rawurlencode($c['certificate_number'])) ?>"><code><?= e($c['certificate_number']) ?></code></a></td>
        <td><?= e($c['name']) ?><div class="small text-secondary"><?= e($c['email']) ?></div></td>
        <td><?= e($c['title']) ?></td><td><?= e($c['percentage']) ?>%</td><td class="small"><?= fmt_date($c['issued_at']) ?></td>
        <td><?= $c['status'] === 'active' ? '<span class="chip chip-success">Active</span>' : '<span class="chip chip-danger" title="' . e($c['revoked_reason']) . '">Revoked</span>' ?></td>
        <td class="text-end">
          <form method="post" class="d-inline-flex gap-1" onsubmit="const r=prompt('Reason (required for the audit log):');if(!r)return false;this.reason.value=r;">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="reason">
            <?= $c['status'] === 'active' ? '<button class="btn btn-sm btn-outline-danger" name="action" value="revoke">Revoke</button>' : '<button class="btn btn-sm btn-outline-success" name="action" value="reissue">Reissue</button>' ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$certs): ?><tr><td colspan="7" class="empty">No certificates issued yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <h2 class="h5 fw-bold">Audit log</h2>
  <div class="card-soft p-2"><table class="table table-sm mb-0"><tbody>
    <?php foreach ($logs as $l): ?><tr><td class="small text-secondary text-nowrap"><?= date('d M Y H:i', strtotime($l['created_at'])) ?></td><td class="small"><strong><?= e($l['action']) ?></strong> <?= e($l['subject']) ?> by <?= e($l['name'] ?? 'system') ?> <?php $m = json_decode((string)$l['metadata'], true); if (!empty($m['reason'])): ?><span class="text-secondary">· “<?= e($m['reason']) ?>”</span><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php page_footer();
