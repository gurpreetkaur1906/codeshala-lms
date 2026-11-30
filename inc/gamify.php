<?php
/*
 * Gamification: XP, levels, streaks, badges and in-app notifications.
 * XP awards are idempotent: (user, kind, ref) is UNIQUE, so the same achievement can never be counted twice.
 */

const XP_RULES = [
    'daily' => 5,        // first learning activity of the day
    'lesson' => 20,      // a lesson completed (per content version)
    'attempt' => 10,     // an exam attempt submitted
    'pass' => 100,       // final exam passed (once per course)
    'perfect' => 50,     // 100% on a final exam (once per course)
    'practice' => 10,    // a practice quiz finished (once per course per day)
    'doubt' => 3,        // asked or answered a doubt
    'review' => 10,      // reviewed a course
];

/** Returns true when the XP was newly awarded. */
function award_xp(int $uid, string $kind, string $ref, ?int $points = null): bool
{
    $st = q("INSERT IGNORE INTO xp_events (user_id, kind, ref, points) VALUES (?,?,?,?)", [$uid, $kind, $ref, $points ?? XP_RULES[$kind] ?? 0]);
    return $st->rowCount() > 0;
}

/** Marks today as an active learning day and gives the daily bonus once. */
function log_activity(int $uid): void
{
    q("INSERT IGNORE INTO activity_days (user_id, day) VALUES (?, CURDATE())", [$uid]);
    award_xp($uid, 'daily', date('Y-m-d'));
}

function user_xp(int $uid): int { return (int)scalar("SELECT COALESCE(SUM(points),0) FROM xp_events WHERE user_id=?", [$uid]); }

const LEVEL_TITLES = ['Curious Beginner', 'Code Explorer', 'Logic Builder', 'Bug Hunter', 'Code Crafter', 'Algorithm Ace', 'Shala Scholar', 'Code Guru'];

/** Level n needs 50·(n-1)² XP: 0, 50, 200, 450, 800, … */
function level_info(int $xp): array
{
    $lvl = (int)floor(sqrt($xp / 50)) + 1;
    $cur = 50 * ($lvl - 1) ** 2;
    $next = 50 * $lvl ** 2;
    return ['level' => $lvl, 'title' => LEVEL_TITLES[min($lvl - 1, count(LEVEL_TITLES) - 1)], 'xp' => $xp,
        'into' => $xp - $cur, 'span' => $next - $cur, 'pct' => round(($xp - $cur) * 100 / ($next - $cur)), 'next' => $next];
}

/** Current streak (consecutive days ending today, or yesterday if not yet active today) and the longest ever. */
function streak_info(int $uid): array
{
    $days = array_column(all("SELECT day FROM activity_days WHERE user_id=? ORDER BY day DESC", [$uid]), 'day');
    $set = array_flip($days);
    $current = 0;
    $d = new DateTime('today');
    if (!isset($set[$d->format('Y-m-d')])) $d->modify('-1 day');
    while (isset($set[$d->format('Y-m-d')])) { $current++; $d->modify('-1 day'); }
    $longest = 0; $run = 0; $prev = null;
    foreach (array_reverse($days) as $day) {
        $run = ($prev && (new DateTime($prev))->modify('+1 day')->format('Y-m-d') === $day) ? $run + 1 : 1;
        $longest = max($longest, $run);
        $prev = $day;
    }
    // last 7 days, oldest first, for the mini calendar
    $week = [];
    for ($i = 6; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i day")); $week[] = ['day' => $k, 'on' => isset($set[$k])]; }
    return ['current' => $current, 'longest' => $longest, 'active_today' => isset($set[date('Y-m-d')]), 'week' => $week];
}

/** All badges with an "earned" flag, computed from real records. */
function badges(int $uid): array
{
    $n = fn(string $sql, array $p = []) => (int)scalar($sql, $p);
    $lessons = $n("SELECT COUNT(*) FROM lesson_progress WHERE student_id=? AND completed_at IS NOT NULL", [$uid]);
    $certs = $n("SELECT COUNT(*) FROM certificates WHERE student_id=? AND status='active'", [$uid]);
    $streak = streak_info($uid);
    $hours = array_map('intval', array_column(all("SELECT DISTINCT HOUR(created_at) h FROM xp_events WHERE user_id=? AND kind IN ('lesson','attempt','practice')", [$uid]), 'h'));
    $fast = $n("SELECT COUNT(*) FROM certificates ce JOIN enrollments en ON en.student_id=ce.student_id AND en.course_id=ce.course_id
                WHERE ce.student_id=? AND ce.issued_at <= en.enrolled_at + INTERVAL 3 DAY", [$uid]);
    $list = [
        ['first-step', 'bi-play-circle-fill', 'First Step', 'Complete your first lesson', $lessons >= 1],
        ['binge', 'bi-collection-play-fill', 'Binge Learner', 'Complete 10 lessons', $lessons >= 10],
        ['streak3', 'bi-fire', 'On Fire', 'Learn 3 days in a row', $streak['longest'] >= 3],
        ['streak7', 'bi-lightning-charge-fill', 'Unstoppable', 'Learn 7 days in a row', $streak['longest'] >= 7],
        ['night-owl', 'bi-moon-stars-fill', 'Night Owl', 'Study between 10 pm and 4 am', (bool)array_filter($hours, fn($h) => $h >= 22 || $h < 4)],
        ['early-bird', 'bi-sunrise-fill', 'Early Bird', 'Study between 5 am and 8 am', (bool)array_filter($hours, fn($h) => $h >= 5 && $h < 8)],
        ['first-cert', 'bi-award-fill', 'Certified', 'Earn your first certificate', $certs >= 1],
        ['collector', 'bi-trophy-fill', 'Collector', 'Earn 3 certificates', $certs >= 3],
        ['perfect', 'bi-stars', 'Perfectionist', 'Score 100% on a final exam', $n("SELECT COUNT(*) FROM xp_events WHERE user_id=? AND kind='perfect'", [$uid]) > 0],
        ['speedrun', 'bi-rocket-takeoff-fill', 'Speedrunner', 'Get certified within 3 days of joining a course', $fast > 0],
        ['curious', 'bi-chat-quote-fill', 'Curious Mind', 'Ask or answer 3 doubts', $n("SELECT COUNT(*) FROM discussions WHERE user_id=?", [$uid]) >= 3],
        ['notes', 'bi-journal-text', 'Note Taker', 'Write 5 lesson notes', $n("SELECT COUNT(*) FROM lesson_notes WHERE user_id=?", [$uid]) >= 5],
        ['practice', 'bi-bullseye', 'Practice Makes Perfect', 'Finish 3 practice quizzes', $n("SELECT COUNT(*) FROM xp_events WHERE user_id=? AND kind='practice'", [$uid]) >= 3],
        ['critic', 'bi-star-half', 'Critic', 'Review a course you took', $n("SELECT COUNT(*) FROM course_reviews WHERE user_id=?", [$uid]) >= 1],
    ];
    return array_map(fn($b) => array_combine(['key', 'icon', 'title', 'desc', 'earned'], $b), $list);
}

/** Days in a month (Y-m) on which the user logged in: ['2026-11-15' => true, …] */
function login_days_in_month(int $uid, string $ym): array
{
    $rows = all("SELECT day FROM login_days WHERE user_id=? AND day BETWEEN ? AND LAST_DAY(?)", [$uid, $ym . '-01', $ym . '-01']);
    return array_fill_keys(array_column($rows, 'day'), true);
}

function notify(int $uid, string $body, string $link = '', string $icon = 'bi-bell'): void
{
    q("INSERT INTO notifications (user_id, body, link, icon) VALUES (?,?,?,?)", [$uid, mb_substr($body, 0, 300), $link, $icon]);
}
function unread_count(int $uid): int { return (int)scalar("SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL", [$uid]); }

function setting(string $k, string $default = ''): string
{
    static $cache = [];
    if (!array_key_exists($k, $cache)) $cache[$k] = scalar("SELECT v FROM settings WHERE k=?", [$k]);
    return $cache[$k] ?? $default;
}
function set_setting(string $k, string $v): void { q("INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)", [$k, $v]); }

/** Grade label printed on certificates. */
function grade_label(float $pct): string
{
    return $pct >= 85 ? 'Distinction' : ($pct >= 70 ? 'First Class' : 'Pass');
}

/** Average rating and count for a course. */
function course_rating(int $courseId): array
{
    $r = one("SELECT ROUND(AVG(rating),1) avg, COUNT(*) n FROM course_reviews WHERE course_id=?", [$courseId]);
    return ['avg' => (float)$r['avg'], 'n' => (int)$r['n']];
}
function stars(float $avg): string
{
    $h = '';
    for ($i = 1; $i <= 5; $i++) $h .= '<i class="bi ' . ($avg >= $i ? 'bi-star-fill' : ($avg >= $i - 0.5 ? 'bi-star-half' : 'bi-star')) . '"></i>';
    return '<span class="stars" aria-label="' . $avg . ' out of 5">' . $h . '</span>';
}
