<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = require_student();
$errors = [];
if (is_post()) {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $new = (string)($_POST['new_password'] ?? '');
    $cur = (string)($_POST['current_password'] ?? '');
    $row = one("SELECT password_hash FROM users WHERE id=?", [$u['id']]);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Enter a valid name.';
    if ($new !== '' && strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
    if ($new !== '' && !password_verify($cur, $row['password_hash'])) $errors[] = 'Current password is incorrect.';
    $bio = trim((string)($_POST['bio'] ?? ''));
    if (mb_strlen($bio) > 300) $errors[] = 'Bio must be 300 characters or fewer.';
    if (!$errors) {
        q("UPDATE users SET name=?, bio=?, public_profile=? WHERE id=?", [$name, $bio, isset($_POST['public_profile']) ? 1 : 0, $u['id']]);
        if ($new !== '') q("UPDATE users SET password_hash=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        flash('success', 'Profile updated.');
        redirect('student/profile.php');
    }
}
page_header('Profile');
?>
<div class="container py-2" style="max-width:560px">
  <h1 class="section-title h3 mb-3">My profile</h1>
  <?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
  <form method="post" class="card-soft p-4">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label fw-semibold" for="name">Full name</label><input class="form-control" id="name" name="name" value="<?= e($u['name']) ?>" required><div class="form-text">Used on new certificates.</div></div>
    <div class="mb-3"><label class="form-label fw-semibold">Email</label><input class="form-control" value="<?= e($u['email']) ?>" disabled></div>
    <?php $extra = one("SELECT bio, public_profile FROM users WHERE id=?", [$u['id']]); ?>
    <div class="mb-3"><label class="form-label fw-semibold" for="bio">Short bio (shown on your public profile)</label><input class="form-control" id="bio" name="bio" maxlength="300" value="<?= e($extra['bio']) ?>" placeholder="e.g. BCA student who loves Python"></div>
    <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" id="pp" name="public_profile" <?= $extra['public_profile'] ? 'checked' : '' ?>><label class="form-check-label" for="pp">Public profile: show my name, badges and certificates at <a href="<?= url('profile.php?id=' . (int)$u['id']) ?>">my profile page</a> and on the leaderboard</label></div>
    <div class="form-text mb-3">When off, you appear on the leaderboard as "Anonymous learner" and your profile page is hidden.</div>
    <hr>
    <div class="mb-3"><label class="form-label fw-semibold" for="cp">Current password</label><input class="form-control" type="password" id="cp" name="current_password" autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="np">New password (optional)</label><input class="form-control" type="password" id="np" name="new_password" autocomplete="new-password"></div>
    <button class="btn btn-primary">Save changes</button>
  </form>
</div>
<?php page_footer();
