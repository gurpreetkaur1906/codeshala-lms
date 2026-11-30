<?php
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) redirect('');
$errors = [];
$name = $email = '';
if (is_post()) {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Enter your full name (as it should appear on certificates).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors && scalar("SELECT 1 FROM users WHERE email=?", [$email])) $errors[] = 'An account with this email already exists.';
    if (!$errors) {
        // Self-registration always creates a STUDENT. Admin accounts are provisioned only by install.php / existing admins.
        q("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'student')", [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('success', 'Welcome to ' . APP_NAME . ', ' . $name . '! Pick a course to get started.');
        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($next && str_starts_with($next, BASE_URL . '/')) { header('Location: ' . $next); exit; }
        redirect('courses.php');
    }
}
page_header('Create account');
?>
<div class="container">
  <div class="card-soft auth-card">
    <div class="text-center mb-4">
      <span class="role-pill role-student mb-2"><i class="bi bi-mortarboard-fill"></i> Student sign-up</span>
      <h1 class="h4 fw-bold">Create your free account</h1>
    </div>
    <?php if ($errors): ?><div class="alert alert-danger py-2"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label fw-semibold" for="name">Full name</label><input class="form-control" id="name" name="name" value="<?= e($name) ?>" required maxlength="120" autocomplete="name"><div class="form-text">This name is printed on your certificates.</div></div>
      <div class="mb-3"><label class="form-label fw-semibold" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
      <div class="mb-3"><label class="form-label fw-semibold" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <div class="mb-3"><label class="form-label fw-semibold" for="password_confirm">Confirm password</label><input class="form-control" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
      <button class="btn btn-primary w-100 btn-lg">Create account</button>
    </form>
    <p class="text-center small mt-3 mb-1">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
    <p class="text-center small text-secondary mb-0">We store only your name, email and learning records, used to run your courses and certificates.</p>
  </div>
</div>
<?php page_footer();
