<?php
function brand_html(): string
{
    return '<span class="brand-mark" aria-hidden="true">&lt;/&gt;</span><span class="brand-word">Code<em>Shala</em></span>';
}

/** Sidebar links per role: [href, label, icon, active-keys…] */
function nav_links(string $role): array
{
    if ($role === 'admin') {
        return [
            ['admin/dashboard.php', 'Dashboard', 'bi-grid-1x2'],
            ['admin/courses.php', 'Courses', 'bi-collection-play'],
            ['admin/questions.php', 'Question Bank', 'bi-patch-question'],
            ['admin/students.php', 'Students', 'bi-people'],
            ['admin/analytics.php', 'Analytics', 'bi-bar-chart-line'],
            ['admin/doubts.php', 'Doubts', 'bi-chat-square-dots'],
            ['admin/announcements.php', 'Announcements', 'bi-megaphone'],
            ['admin/certificates.php', 'Certificates', 'bi-award'],
            ['admin/settings.php', 'Templates', 'bi-palette'],
        ];
    }
    return [
        ['student/dashboard.php', 'Dashboard', 'bi-house-door'],
        ['courses.php', 'Browse Courses', 'bi-collection-play'],
        ['student/progress.php', 'My Progress', 'bi-graph-up'],
        ['student/certificates.php', 'Certificates', 'bi-award'],
        ['leaderboard.php', 'Leaderboard', 'bi-trophy'],
        ['notifications.php', 'Notifications', 'bi-bell'],
    ];
}

function head_html(string $title): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="theme-color" content="#6B7AC9">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<script>
  (function () { var t = null; try { t = localStorage.getItem('cs-theme'); } catch (e) {}
    if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t); document.documentElement.setAttribute('data-bs-theme', t); })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%236B7AC9'/%3E%3Ctext x='32' y='42' font-family='monospace' font-size='24' font-weight='700' fill='white' text-anchor='middle'%3E%26lt;/%26gt;%3C/text%3E%3Ccircle cx='54' cy='54' r='8' fill='%23EE7D8E'/%3E%3C/svg%3E">
<link href="<?= url('assets/app.css') ?>?v=21" rel="stylesheet">
</head>
<?php
}

function flashes_html(): void
{
    foreach (take_flashes() as [$t, $m]) {
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">' . e($m) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
}

function page_header(string $title, string $active = ''): void
{
    $u = current_user();
    head_html($title);
    if (!$u) { public_header($active); return; }

    $uid = (int)$u['id'];
    $unread = unread_count($uid);
    $notes = all("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 8", [$uid]);
    $isStudent = $u['role'] === 'student';
    ?>
<body class="area-<?= e($u['role']) ?>">
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" style="z-index:2000" href="#main">Skip to content</a>
<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <a class="brand-link" href="<?= url($isStudent ? 'student/dashboard.php' : 'admin/dashboard.php') ?>"><?= brand_html() ?></a>
    <nav class="side-nav">
      <?php foreach (nav_links($u['role']) as [$h, $l, $i]): $on = $active === $h || ($active === 'courses' && $h === 'courses.php'); ?>
        <a class="<?= $on ? 'active' : '' ?>" href="<?= url($h) ?>" <?= $on ? 'aria-current="page"' : '' ?>><i class="bi <?= $i ?>"></i><?= $l ?><?= $h === 'notifications.php' && $unread ? '<span class="count">' . $unread . '</span>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="help-card mt-5">
      <div class="art"><i class="bi bi-chat-heart"></i></div>
      <div class="t">Need help?</div>
      <?php if ($isStudent): ?>
        <p>Stuck on a lesson? Ask a doubt under any video and the instructor will reply.</p>
        <a class="btn btn-primary btn-sm w-100" href="<?= url('student/dashboard.php#classes') ?>">Go to my courses</a>
      <?php else: ?>
        <p>Answer pending student doubts to keep learners moving.</p>
        <a class="btn btn-primary btn-sm w-100" href="<?= url('admin/doubts.php') ?>">Open doubts</a>
      <?php endif; ?>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
  <div class="shell-main">
    <header class="topbar">
      <button class="icon-btn d-lg-none" id="sidebarToggle" aria-label="Open menu" aria-controls="sidebar"><i class="bi bi-list"></i></button>
      <form class="search" method="get" action="<?= url($isStudent ? 'courses.php' : 'admin/courses.php') ?>" role="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <label class="visually-hidden" for="topSearch">Search courses</label>
        <input class="form-control" id="topSearch" name="q" placeholder="Search courses" value="<?= e((string)($_GET['q'] ?? '')) ?>">
      </form>
      <span class="today ms-auto"><?= date('d M Y, l') ?></span>
      <?php if ($isStudent): ?>
        <span class="streak-pill d-none d-sm-inline-flex" title="Learning streak"><i class="bi bi-fire"></i> <?= streak_info($uid)['current'] ?></span>
        <a class="xp-pill d-none d-sm-inline-flex" href="<?= url('student/dashboard.php#achievements') ?>" title="Your XP"><i class="bi bi-gem"></i> <?= user_xp($uid) ?> XP</a>
      <?php endif; ?>
      <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle dark mode" title="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
      <div class="dropdown">
        <button class="icon-btn" data-bs-toggle="dropdown" aria-label="Notifications (<?= $unread ?> unread)"><i class="bi bi-bell"></i><?php if ($unread): ?><span class="dot"><?= min($unread, 9) ?></span><?php endif; ?></button>
        <div class="dropdown-menu dropdown-menu-end notif-menu">
          <div class="d-flex justify-content-between align-items-center px-2 py-1"><strong>Notifications</strong><a class="small" href="<?= url('notifications.php') ?>">See all</a></div>
          <?php foreach ($notes as $n): ?>
            <a class="notif-item <?= $n['read_at'] ? '' : 'unread' ?>" href="<?= url('notifications.php?open=' . (int)$n['id']) ?>"><i class="bi <?= e($n['icon']) ?>"></i><span><?= e($n['body']) ?><br><span class="small text-secondary"><?= date('d M, H:i', strtotime($n['created_at'])) ?></span></span></a>
          <?php endforeach; ?>
          <?php if (!$notes): ?><div class="small text-secondary p-3 text-center">You're all caught up.</div><?php endif; ?>
        </div>
      </div>
      <div class="dropdown">
        <button class="user-btn" data-bs-toggle="dropdown" aria-label="Account menu">
          <span class="avatar" style="background:<?= avatar_color($u['name']) ?>"><?= e(initials($u['name'])) ?></span><span class="d-none d-md-inline"><?= e(explode(' ', $u['name'])[0]) ?></span><i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="px-3 py-1"><span class="role-pill role-<?= e($u['role']) ?>"><i class="bi <?= $isStudent ? 'bi-mortarboard-fill' : 'bi-shield-lock-fill' ?>"></i> <?= $isStudent ? 'Student' : 'Admin' ?></span></li>
          <?php if ($isStudent): ?>
            <li><a class="dropdown-item" href="<?= url('profile.php?id=' . $uid) ?>"><i class="bi bi-person-badge me-2"></i>My public profile</a></li>
            <li><a class="dropdown-item" href="<?= url('student/profile.php') ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li><form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></form></li>
        </ul>
      </div>
    </header>
    <main id="main" class="content">
      <?php flashes_html(); ?>
<?php
}

function public_header(string $active): void
{
    ?>
<body class="area-public">
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" style="z-index:2000" href="#main">Skip to content</a>
<nav class="navbar navbar-expand-lg app-nav sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('') ?>"><?= brand_html() ?></a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Toggle navigation"><i class="bi bi-list fs-3"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto ms-lg-3">
        <?php foreach ([['courses.php', 'Courses', 'courses'], ['leaderboard.php', 'Leaderboard', 'leaderboard.php'], ['verify.php', 'Verify a certificate', 'verify.php']] as [$h, $l, $k]): ?>
          <li class="nav-item"><a class="nav-link <?= $active === $k ? 'active' : '' ?>" href="<?= url($h) ?>"><?= $l ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-2 py-2 py-lg-0">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
        <a class="btn btn-light" href="<?= url('login.php') ?>">Log in</a>
        <a class="btn btn-primary" href="<?= url('register.php') ?>">Start free</a>
      </div>
    </div>
  </div>
</nav>
<main id="main">
<div class="container mt-3"><?php flashes_html(); ?></div>
<?php
}

function page_footer(string $scripts = ''): void
{
    $u = current_user();
    if ($u) {
        echo '</main><footer class="shell-footer">' . e(APP_NAME) . ' · Course videos are openly licensed lectures streamed from the Internet Archive. Certificates confirm completion on CodeShala only.</footer></div></div>';
    } else { ?>
</main>
<footer class="app-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5">
        <div class="d-flex align-items-center gap-2 mb-2"><?= brand_html() ?></div>
        <p class="text-secondary small mb-0">Your coding school (<em>shala</em>) online. Learn from open university lectures, practise, and earn a verifiable certificate.</p>
      </div>
      <div class="col-6 col-md-2 small"><div class="fw-bold mb-2">Learn</div><a class="d-block text-secondary" href="<?= url('courses.php') ?>">All courses</a><a class="d-block text-secondary" href="<?= url('leaderboard.php') ?>">Leaderboard</a></div>
      <div class="col-6 col-md-2 small"><div class="fw-bold mb-2">Certificates</div><a class="d-block text-secondary" href="<?= url('verify.php') ?>">Verify a certificate</a></div>
      <div class="col-md-3 small text-secondary">Course videos are openly licensed lectures (MIT OpenCourseWare and independent educators) streamed from the Internet Archive. Certificates confirm completion on CodeShala only; they are not an external accreditation.</div>
    </div>
  </div>
</footer>
<?php } ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
  var b = document.getElementById('themeToggle');
  if (b) {
    var icon = function () { b.innerHTML = document.documentElement.getAttribute('data-theme') === 'dark' ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>'; };
    icon();
    b.addEventListener('click', function () {
      var t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', t); document.documentElement.setAttribute('data-bs-theme', t);
      try { localStorage.setItem('cs-theme', t); } catch (e) {}
      icon(); document.dispatchEvent(new CustomEvent('themechange'));
    });
  }
  var s = document.getElementById('sidebar'), bd = document.getElementById('sidebarBackdrop'), tg = document.getElementById('sidebarToggle');
  if (s && tg) {
    var set = function (o) { s.classList.toggle('open', o); bd.classList.toggle('show', o); tg.setAttribute('aria-expanded', o); };
    tg.addEventListener('click', function () { set(!s.classList.contains('open')); });
    bd.addEventListener('click', function () { set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
  }
})();
</script>
<?= $scripts ?>
</body>
</html>
<?php
}

function render_error(int $code, string $msg): void
{
    http_response_code($code);
    page_header('Error ' . $code);
    echo '<div class="py-5 text-center"><div class="display-3 fw-bold text-accent">' . $code . '</div><p class="lead">' . e($msg) . '</p><a class="btn btn-primary" href="' . url('') . '">Go home</a></div>';
    page_footer();
    exit;
}

function progress_bar(float $pct, string $cls = ''): string
{
    $p = max(0, min(100, $pct));
    return '<div class="progress ' . $cls . '" role="progressbar" aria-valuenow="' . round($p) . '" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:' . $p . '%"></div></div>';
}

function initials(string $name): string
{
    $p = preg_split('/\s+/', trim($name));
    return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
}
function avatar_color(string $name): string
{
    $c = ['#6B7AC9', '#EE7D8E', '#4B5EAF', '#9B7FD1', '#E3A03A', '#3FAE89'];
    return $c[crc32($name) % count($c)];
}
