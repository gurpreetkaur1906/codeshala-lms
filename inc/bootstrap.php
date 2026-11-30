<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => BASE_URL . '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_name('lms_session');
    session_start();
}
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin'); // YouTube embeds fail (error 153) without an origin referrer
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+05:30'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function scalar(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Session expired or invalid form token. Please go back, refresh, and try again.');
    }
}
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['uid'])
            ? one("SELECT id,name,email,role,status FROM users WHERE id=? AND status='active'", [$_SESSION['uid']])
            : null;
        // record the day for the login calendar (once per session per day)
        if ($u && ($_SESSION['login_day'] ?? '') !== date('Y-m-d')) {
            q("INSERT IGNORE INTO login_days (user_id, day) VALUES (?, CURDATE())", [$u['id']]);
            $_SESSION['login_day'] = date('Y-m-d');
        }
    }
    return $u;
}
function require_login(?string $role = null): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    if ($role && $u['role'] !== $role) {
        http_response_code(403);
        render_error(403, 'You do not have permission to view this page.');
    }
    return $u;
}
function require_admin(): array { return require_login('admin'); }
function require_student(): array { return require_login('student'); }

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function audit(?int $actor, string $action, string $subject, array $meta = []): void
{
    q("INSERT INTO audit_logs (actor_id,action,subject,metadata) VALUES (?,?,?,?)",
        [$actor, $action, $subject, $meta ? json_encode($meta) : null]);
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'course';
}
function fmt_duration(int $sec): string
{
    if ($sec <= 0) return '—';
    $m = intdiv($sec, 60); $s = $sec % 60;
    return $m >= 60 ? sprintf('%dh %02dm', intdiv($m, 60), $m % 60) : sprintf('%d:%02d', $m, $s);
}
/** Returns the 11-char video id for YouTube watch/embed/shorts/youtu.be URLs, else null. */
function youtube_id(?string $u): ?string
{
    return ($u && preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $u, $m)) ? $m[1] : null;
}
function fmt_date(?string $d): string { return $d ? date('d M Y', strtotime($d)) : '—'; }

// [from, to, icon, decorative code line] — earthy palette matching the CodeShala theme
const COVER_THEMES = [
    ['#4B5EAF', '#8494DD', 'bi-filetype-py', "def learn():\n    return 'python'"],   // 0 periwinkle · Python
    ['#8C7BC8', '#EE9DB0', 'bi-cup-hot-fill', "public class Main {\n  void brew() {}"],  // 1 lilac→pink · Java
    ['#E07A8F', '#F4B2A6', 'bi-graph-up-arrow', 'model.fit(X, y)'],                     // 2 pink · ML
    ['#39468F', '#7684D4', 'bi-cpu-fill', "while not goal:\n  expand(node)"],          // 3 deep blue · AI
    ['#5C7FC6', '#9DBBEA', 'bi-database-fill', 'SELECT * FROM shala;'],                 // 4 sky · DB
    ['#C98B3B', '#F2C27A', 'bi-lightning-charge-fill', '// build something'],          // 5 gold
];
function course_cover(array $c, string $extra = ''): string
{
    if (!empty($c['thumbnail_path'])) {
        return '<div class="course-cover ' . $extra . '" style="background-image:url(\'' . e(url($c['thumbnail_path'])) . '\')"></div>';
    }
    [$a, $b, $icon, $code] = COVER_THEMES[((int)($c['cover_theme'] ?? 0)) % count(COVER_THEMES)];
    return '<div class="course-cover ' . $extra . '" style="background:linear-gradient(135deg,' . $a . ',' . $b . ')">'
        . '<span class="cover-code" aria-hidden="true">' . e($code) . '</span>'
        . '<i class="bi ' . $icon . ' cover-icon"></i><span class="cover-tag">' . e($c['subject'] ?: 'Course') . '</span></div>';
}

require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/gamify.php';
