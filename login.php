<?php
require __DIR__ . '/inc/bootstrap.php';

if ($u = current_user()) redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');

$error = '';
$email = '';
if (is_post()) {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $recent = (int)scalar("SELECT COUNT(*) FROM login_attempts WHERE (email=? OR ip=?) AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$email, $ip]);
    if ($recent >= 8) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $user = one("SELECT * FROM users WHERE email=?", [$email]);
        if ($user && $user['status'] === 'active' && password_verify($pass, $user['password_hash'])) {
            q("DELETE FROM login_attempts WHERE email=?", [$email]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$user['id'];
            $next = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            if ($next && str_starts_with($next, BASE_URL . '/') && strpos($next, '//', 1) === false) { header('Location: ' . $next); exit; }
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
        }
        q("INSERT INTO login_attempts (email,ip) VALUES (?,?)", [$email, $ip]);
        $error = $user && $user['status'] !== 'active' ? 'This account is blocked. Contact the administrator.' : 'Incorrect email or password.';
    }
}
page_header('Log in');
?>
<div class="container">
  <div class="card-soft auth-card">
    <div class="text-center mb-4">
      <span class="brand-mark mx-auto mb-3" style="width:56px;height:56px;font-size:1.1rem">&lt;/&gt;</span>
      <h1 class="h4 fw-bold">Welcome back</h1>
      <p class="text-secondary small mb-0">One login for students and admins. You'll be taken to your own dashboard.</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label fw-semibold" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus></div>
      <div class="mb-3"><label class="form-label fw-semibold" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary w-100 btn-lg">Log in</button>
    </form>
    <p class="text-center small mt-3 mb-0">New here? <a href="<?= url('register.php') ?>">Create a student account</a></p>
  </div>
</div>
<?php page_footer();
