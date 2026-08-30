<?php
/*
|--------------------------------------------------------------------------
| online.php
|--------------------------------------------------------------------------
| FREETIMEPLAY.COM
|--------------------------------------------------------------------------
| ONLINE USERS HUB
|
| Required tables:
|   playplay_users
|   playplay_posts
|   playplay_follows
|   playplay_fans
|   playplay_subscriptions
|
| IMPORTANT:
| This file guarantees that $pdo exists.
|--------------------------------------------------------------------------
*/

session_start();

/*
|--------------------------------------------------------------------------
| LOAD DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/db.php';

/*
|--------------------------------------------------------------------------
| PDO CONNECTION FIX
|--------------------------------------------------------------------------
*/

if (!isset($pdo) || !($pdo instanceof PDO)) {

    $DB_HOST = 'localhost';
    $DB_NAME = 'YOUR_DATABASE_NAME';
    $DB_USER = 'YOUR_DATABASE_USER';
    $DB_PASS = 'YOUR_DATABASE_PASSWORD';

    try {

        $pdo = new PDO(
            "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
            $DB_USER,
            $DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            ]
        );

    } catch (Throwable $e) {

        http_response_code(500);

        die(
            '<div style="
                font-family:Arial;
                padding:30px;
                color:#b91c1c;
                background:#fff1f2;
                border:1px solid #fecdd3;
                margin:30px;
                border-radius:12px;
            ">
                <h2>Database Connection Error</h2>
                <p>Please check your database settings in <b>db.php</b>.</p>
            </div>'
        );
    }
}

/*
|--------------------------------------------------------------------------
| SETTINGS
|--------------------------------------------------------------------------
*/

$ONLINE_MINUTES = 5;

$DEFAULT_AVATAR = 'assets/images/default-avatar.png';

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

$is_logged_in = !empty($_SESSION['user_id']);

$current_user_id = $is_logged_in
    ? (int)$_SESSION['user_id']
    : 0;

/*
|--------------------------------------------------------------------------
| IMAGE URL HELPER
|--------------------------------------------------------------------------
*/

function media_url($url, $default = '')
{
    $url = trim((string)$url);

    if ($url === '') {
        return $default;
    }

    if (preg_match('~^https?://~i', $url)) {
        return $url;
    }

    if (strpos($url, 'data:image/') === 0) {
        return $url;
    }

    if (strpos($url, '//') === 0) {
        return 'https:' . $url;
    }

    if ($url[0] === '/') {
        return $url;
    }

    if (stripos($url, 'uploads/') === 0) {
        return '/' . $url;
    }

    if (stripos($url, 'assets/') === 0) {
        return '/' . $url;
    }

    return '/' . ltrim($url, '/');
}

/*
|--------------------------------------------------------------------------
| ESCAPE HELPER
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| CURRENT USER HEARTBEAT
|--------------------------------------------------------------------------
*/

if ($is_logged_in) {

    try {

        $stmt = $pdo->prepare("
            UPDATE playplay_users
            SET
                is_online = 1,
                last_active = NOW()
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $current_user_id
        ]);

    } catch (Throwable $e) {
        // Continue silently
    }
}

/*
|--------------------------------------------------------------------------
| AJAX HEARTBEAT
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'heartbeat'
) {

    header('Content-Type: application/json; charset=utf-8');

    if (!$is_logged_in) {

        echo json_encode([
            'success' => false,
            'message' => 'Not logged in'
        ]);

        exit;
    }

    try {

        $stmt = $pdo->prepare("
            UPDATE playplay_users
            SET
                is_online = 1,
                last_active = NOW()
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $current_user_id
        ]);

        echo json_encode([
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s')
        ]);

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Heartbeat failed'
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| AJAX OFFLINE
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'offline'
) {

    header('Content-Type: application/json; charset=utf-8');

    if (!$is_logged_in) {

        echo json_encode([
            'success' => false
        ]);

        exit;
    }

    try {

        $stmt = $pdo->prepare("
            UPDATE playplay_users
            SET
                is_online = 0,
                last_active = NOW()
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $current_user_id
        ]);

        echo json_encode([
            'success' => true
        ]);

    } catch (Throwable $e) {

        echo json_encode([
            'success' => false
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| AJAX SEARCH
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'search_users'
) {

    header('Content-Type: application/json; charset=utf-8');

    $query = trim($_GET['q'] ?? '');

    if ($query === '') {

        echo json_encode([
            'success' => true,
            'users' => []
        ]);

        exit;
    }

    $query = mb_substr($query, 0, 50);

    try {

        $like = '%' . $query . '%';
        $start = $query . '%';

        $stmt = $pdo->prepare("
            SELECT
                id,
                username,
                full_name,
                avatar_url,
                is_online,
                last_active,
                is_subscribed
            FROM playplay_users
            WHERE
                account_status = 'active'
                AND id != ?
                AND (
                    username LIKE ?
                    OR full_name LIKE ?
                )
            ORDER BY
                CASE
                    WHEN username = ? THEN 0
                    WHEN username LIKE ? THEN 1
                    WHEN full_name LIKE ? THEN 2
                    ELSE 3
                END,
                username ASC
            LIMIT 15
        ");

        $stmt->execute([
            $current_user_id,
            $like,
            $like,
            $query,
            $start,
            $start
        ]);

        $users = $stmt->fetchAll();

        foreach ($users as &$user) {

            $user['avatar_url'] = media_url(
                $user['avatar_url'],
                $GLOBALS['DEFAULT_AVATAR']
            );
        }

        unset($user);

        echo json_encode([
            'success' => true,
            'users' => $users
        ]);

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'users' => []
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| AJAX ONLINE USERS
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'online_users'
) {

    header('Content-Type: application/json; charset=utf-8');

    try {

        $stmt = $pdo->prepare("
            SELECT

                u.id,
                u.username,
                u.full_name,
                u.avatar_url,
                u.is_online,
                u.last_active,
                u.is_subscribed,

                (
                    SELECT p.media_url
                    FROM playplay_posts p
                    WHERE
                        p.user_id = u.id
                        AND p.media_type = 'image'
                    ORDER BY p.created_at DESC
                    LIMIT 1
                ) AS latest_image,

                (
                    SELECT COUNT(*)
                    FROM playplay_posts p2
                    WHERE p2.user_id = u.id
                ) AS post_count,

                (
                    SELECT COUNT(*)
                    FROM playplay_follows f
                    WHERE f.following_id = u.id
                ) AS follower_count

            FROM playplay_users u

            WHERE
                u.account_status = 'active'
                AND
                (
                    u.is_online = 1
                    OR
                    u.last_active >= NOW() - INTERVAL {$ONLINE_MINUTES} MINUTE
                )

            ORDER BY
                CASE
                    WHEN u.id = ? THEN 0
                    ELSE 1
                END,
                u.last_active DESC,
                u.id DESC

            LIMIT 100
        ");

        $stmt->execute([
            $current_user_id
        ]);

        $users = $stmt->fetchAll();

        foreach ($users as &$user) {

            $user['avatar_url'] = media_url(
                $user['avatar_url'],
                $GLOBALS['DEFAULT_AVATAR']
            );

            $user['latest_image'] = media_url(
                $user['latest_image'],
                ''
            );
        }

        unset($user);

        echo json_encode([
            'success' => true,
            'count' => count($users),
            'users' => $users
        ]);

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'count' => 0,
            'users' => []
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH ONLINE USERS (HTML Page Load)
|--------------------------------------------------------------------------
*/

$online_users = [];

try {

    $stmt = $pdo->prepare("
        SELECT

            u.id,
            u.username,
            u.full_name,
            u.avatar_url,
            u.is_online,
            u.last_active,
            u.is_subscribed,

            (
                SELECT p.media_url
                FROM playplay_posts p
                WHERE
                    p.user_id = u.id
                    AND p.media_type = 'image'
                ORDER BY p.created_at DESC
                LIMIT 1
            ) AS latest_image,

            (
                SELECT COUNT(*)
                FROM playplay_posts p2
                WHERE p2.user_id = u.id
            ) AS post_count,

            (
                SELECT COUNT(*)
                FROM playplay_follows f
                WHERE f.following_id = u.id
            ) AS follower_count

        FROM playplay_users u

        WHERE
            u.account_status = 'active'
            AND
            (
                u.is_online = 1
                OR
                u.last_active >= NOW() - INTERVAL {$ONLINE_MINUTES} MINUTE
            )

        ORDER BY
            CASE
                WHEN u.id = ? THEN 0
                ELSE 1
            END,
            u.last_active DESC,
            u.id DESC

        LIMIT 100
    ");

    $stmt->execute([
        $current_user_id
    ]);

    $online_users = $stmt->fetchAll();

} catch (Throwable $e) {

    $online_users = [];
}

/*
|--------------------------------------------------------------------------
| RELATIONSHIPS
|--------------------------------------------------------------------------
*/

foreach ($online_users as &$u) {

    $u['is_following'] = 0;
    $u['is_fan'] = 0;

    if (
        $is_logged_in &&
        (int)$u['id'] !== $current_user_id
    ) {

        try {

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM playplay_follows
                WHERE
                    follower_id = ?
                    AND following_id = ?
            ");

            $stmt->execute([
                $current_user_id,
                (int)$u['id']
            ]);

            $u['is_following'] =
                (int)$stmt->fetchColumn();

        } catch (Throwable $e) {
            $u['is_following'] = 0;
        }


        try {

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM playplay_fans
                WHERE
                    user_id = ?
                    AND creator_id = ?
            ");

            $stmt->execute([
                $current_user_id,
                (int)$u['id']
            ]);

            $u['is_fan'] =
                (int)$stmt->fetchColumn();

        } catch (Throwable $e) {
            $u['is_fan'] = 0;
        }
    }
}

unset($u);

$online_count = count($online_users);

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
ONLINE USERS HUB : FREETIMEPLAY.COM
</title>

<script src="https://cdn.tailwindcss.com"></script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f9fafb;
}

.user-card {
    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.user-card:hover {
    transform: translateY(-3px);
}

.online-dot {
    box-shadow:
        0 0 0 3px rgba(16,185,129,.18);
}

.profile-avatar {
    object-fit: cover;
    background: #fff;
}

.media-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

@media(max-width:1023px) {

    #lhs-sidebar {
        display:none !important;
    }

    #lhs-toggle {
        display:none !important;
    }

}

@media(min-width:1024px) {

    #lhs-toggle {
        display:inline-flex !important;
    }

}

::-webkit-scrollbar {
    width:7px;
    height:7px;
}

::-webkit-scrollbar-track {
    background:#f1f5f9;
}

::-webkit-scrollbar-thumb {
    background:#bae6fd;
    border-radius:20px;
}

</style>

</head>

<body class="text-gray-900 font-sans antialiased pb-16">

<!-- HEADER -->

<header class="bg-white border-b border-gray-200 sticky top-0 z-50">

<div class="max-w-6xl mx-auto px-4 py-3">

<div class="flex items-center justify-between gap-3">

<div class="flex items-center gap-3 min-w-0">

<?php if ($is_logged_in): ?>

<button
    id="lhs-toggle"
    type="button"
    class="text-gray-700 hover:text-sky-500 items-center justify-center w-9 h-9 text-xl"
>
<i class="fa-solid fa-bars"></i>
</button>

<?php endif; ?>

<h1 class="text-xl font-bold text-sky-500 tracking-wide whitespace-nowrap">

<a href="/">
FREETIMEPLAY.COM
</a>

</h1>

</div>


<?php if ($is_logged_in): ?>

<div class="relative flex-1 max-w-md mx-4 hidden md:block">

<div class="relative">

<i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500"></i>

<input
    id="header-user-search"
    type="search"
    autocomplete="off"
    placeholder="Search users..."
    class="w-full border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500"
>

</div>

<div
    id="header-user-search-results"
    class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden z-[70] hidden"
></div>

</div>

<?php endif; ?>


<div class="flex items-center gap-2 shrink-0">

<?php if (!$is_logged_in): ?>

<a
    href="login.php"
    class="px-4 py-2 text-sm text-sky-600 border border-sky-500 rounded-lg"
>
Login
</a>

<a
    href="register.php"
    class="px-4 py-2 text-sm text-white bg-sky-500 rounded-lg"
>
Register
</a>

<?php else: ?>

<a
    href="profile.php"
    class="flex items-center gap-2"
>

<img
    src="<?= e(media_url($_SESSION['avatar_url'] ?? '', $DEFAULT_AVATAR)) ?>"
    class="w-8 h-8 rounded-full profile-avatar border border-sky-300"
    onerror="this.onerror=null;this.src='<?= e($DEFAULT_AVATAR) ?>';"
>

<span class="hidden sm:inline text-sm font-semibold">

Hello,
<?= e($_SESSION['username'] ?? '') ?>

</span>

</a>

<a
    href="logout.php"
    class="px-3 py-2 text-sm text-red-600 border border-red-300 rounded-lg"
>
Logout
</a>

<?php endif; ?>

</div>

</div>


<?php if ($is_logged_in): ?>

<div class="relative mt-3 md:hidden">

<i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500"></i>

<input
    id="header-user-search-mobile"
    type="search"
    autocomplete="off"
    placeholder="Search users..."
    class="w-full border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm"
>

<div
    id="header-user-search-results-mobile"
    class="absolute left-0 right-0 mt-1 bg-white border rounded-xl shadow-lg hidden z-[70]"
></div>

</div>

<?php endif; ?>

</div>

</header>


<!-- PAGE -->

<div class="max-w-6xl mx-auto min-h-screen flex">

<?php if ($is_logged_in): ?>

<?php include 'aside.php'; ?>


<main class="flex-1 max-w-4xl mx-auto w-full p-4 md:p-6">


<!-- BANNER -->

<div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600 rounded-2xl p-6 text-white shadow-md mb-6">

<div class="flex flex-col md:flex-row items-center justify-between gap-5">

<div>

<div class="flex items-center gap-2 mb-2">

<span class="relative flex h-3 w-3">

<span class="animate-ping absolute h-full w-full rounded-full bg-white opacity-75"></span>

<span class="relative rounded-full h-3 w-3 bg-white"></span>

</span>

<span class="text-xs font-bold uppercase tracking-widest">
LIVE CONNECTION
</span>

</div>

<h2 class="text-2xl md:text-3xl font-black">
Online Users
</h2>

<p class="text-emerald-100 text-xs mt-1">
Members currently active on FREETIMEPLAY.COM
</p>

</div>


<div class="bg-white/15 px-7 py-4 rounded-2xl border border-white/20 text-center">

<span
    id="online-count"
    class="block text-3xl font-extrabold"
>
<?= $online_count ?>
</span>

<span class="text-[10px] uppercase tracking-wider font-bold">
ACTIVE ONLINE
</span>

</div>

</div>

</div>


<!-- FILTER -->

<div class="flex gap-2 mb-6 border-b border-gray-200 pb-3 overflow-x-auto">

<button
    class="filter-tab px-4 py-2 text-xs font-bold rounded-xl bg-emerald-500 text-white whitespace-nowrap"
    data-filter="all"
>
<i class="fa-solid fa-users mr-1"></i>
All Online
</button>

<button
    class="filter-tab px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-gray-200 text-gray-600 whitespace-nowrap"
    data-filter="following"
>
<i class="fa-solid fa-user-check mr-1"></i>
Following
</button>

<button
    class="filter-tab px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-gray-200 text-gray-600 whitespace-nowrap"
    data-filter="creators"
>
<i class="fa-solid fa-image mr-1"></i>
Active Creators
</button>

</div>


<!-- GRID -->

<div
    id="online-users-grid"
    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"
>

<?php if (empty($online_users)): ?>

<div class="col-span-full">

<div class="bg-white border border-gray-200 rounded-2xl p-12 text-center">

<div class="w-16 h-16 mx-auto rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-2xl mb-4">

<i class="fa-solid fa-signal"></i>

</div>

<h3 class="font-bold text-gray-800 text-lg">
No Active Users Online
</h3>

<p class="text-xs text-gray-400 mt-2">
No users currently satisfy the online condition.
</p>

<button
    onclick="location.reload()"
    class="mt-5 px-5 py-2 bg-sky-500 text-white rounded-lg text-xs"
>
<i class="fa-solid fa-rotate mr-1"></i>
Refresh
</button>

</div>

</div>

<?php else: ?>


<?php foreach ($online_users as $u): ?>

<?php

$uId = (int)$u['id'];

$uName = e($u['username']);

$uFull = e(
    !empty($u['full_name'])
    ? $u['full_name']
    : $u['username']
);

$avatar = media_url(
    $u['avatar_url'] ?? '',
    $DEFAULT_AVATAR
);

$latestImage = media_url(
    $u['latest_image'] ?? '',
    ''
);

$postCount = (int)$u['post_count'];

$followerCount = (int)$u['follower_count'];

$isFollowing =
    (int)$u['is_following'] > 0;

$isFan =
    (int)$u['is_fan'] > 0;

$isCurrent =
    $uId === $current_user_id;

?>

<div
    class="user-card bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden"
    data-following="<?= $isFollowing ? '1' : '0' ?>"
    data-posts="<?= $postCount ?>"
>


<!-- IMAGE HEADER -->

<div class="h-36 bg-gray-900 relative overflow-hidden">

<?php if ($latestImage !== ''): ?>

<img
    src="<?= e($latestImage) ?>"
    class="media-image"
    loading="lazy"
    alt="<?= $uFull ?>"
    onerror="this.onerror=null;this.src='<?= e($DEFAULT_AVATAR) ?>';"
>

<?php else: ?>

<div class="w-full h-full bg-gradient-to-br from-emerald-600 to-sky-700 flex items-center justify-center">

<i class="fa-solid fa-image text-white/30 text-5xl"></i>

</div>

<?php endif; ?>


<!-- DARK OVERLAY -->

<div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent pointer-events-none"></div>


<!-- ONLINE -->

<div class="absolute top-3 right-3 bg-black/70 px-3 py-1.5 rounded-full flex items-center gap-2">

<span class="online-dot w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>

<span class="text-[10px] font-bold text-white uppercase">
Online
</span>

</div>


<!-- AVATAR -->

<div class="absolute -bottom-7 left-4">

<a href="profile.php?id=<?= $uId ?>">

<img
    src="<?= e($avatar) ?>"
    class="w-16 h-16 rounded-full profile-avatar border-4 border-white shadow-lg"
    loading="lazy"
    alt="<?= $uFull ?>"
    onerror="this.onerror=null;this.src='<?= e($DEFAULT_AVATAR) ?>';"
>

</a>

</div>

</div>


<!-- USER DETAILS -->

<div class="pt-9 px-4 pb-4">

<div class="flex items-start justify-between gap-2">

<div class="min-w-0">

<a
    href="profile.php?id=<?= $uId ?>"
    class="block font-bold text-gray-900 text-sm hover:text-sky-500 truncate"
>
<?= $uFull ?>

<?php if ($isCurrent): ?>

<span class="text-xs text-sky-500 font-normal">
(You)
</span>

<?php endif; ?>

</a>

<div class="text-xs text-gray-400 truncate mt-1">
@<?= $uName ?>
</div>

</div>


<?php if ((int)$u['is_subscribed'] === 1): ?>

<span
    title="Subscribed"
    class="shrink-0 w-6 h-6 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center"
>
<i class="fa-solid fa-check text-[10px]"></i>
</span>

<?php endif; ?>

</div>


<!-- STATS -->

<div class="grid grid-cols-2 gap-2 mt-4">

<div class="bg-gray-50 rounded-xl p-2.5 text-center">

<div class="font-bold text-gray-900 text-sm">
<?= $followerCount ?>
</div>

<div class="text-[10px] text-gray-400 uppercase">
Followers
</div>

</div>


<div class="bg-gray-50 rounded-xl p-2.5 text-center">

<div class="font-bold text-gray-900 text-sm">
<?= $postCount ?>
</div>

<div class="text-[10px] text-gray-400 uppercase">
Posts
</div>

</div>

</div>

</div>


<!-- ACTIONS -->

<div class="p-3 bg-gray-50 border-t border-gray-100">

<?php if (!$isCurrent): ?>

<div class="grid grid-cols-2 gap-2">

<button
    type="button"
    class="online-follow-btn text-xs font-semibold py-2.5 rounded-xl flex items-center justify-center gap-1.5
    <?= $isFollowing
        ? 'bg-sky-500 text-white'
        : 'border border-sky-500 text-sky-600 hover:bg-sky-50'
    ?>"
    data-user-id="<?= $uId ?>"
>

<i class="<?= $isFollowing ? 'fa-solid' : 'fa-regular' ?> fa-user"></i>

<span class="follow-label">
<?= $isFollowing ? 'FOLLOWING' : 'FOLLOW' ?>
</span>

</button>


<button
    type="button"
    class="online-fan-btn text-xs font-semibold py-2.5 rounded-xl flex items-center justify-center gap-1.5
    <?= $isFan
        ? 'bg-amber-500 text-white'
        : 'border border-amber-400 text-amber-600 hover:bg-amber-50'
    ?>"
    data-user-id="<?= $uId ?>"
>

<i class="<?= $isFan ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>

<span class="fan-label">
<?= $isFan ? 'FAN' : 'BECOME FAN' ?>
</span>

</button>

</div>


<div class="mt-2">

<a
    href="profile.php?id=<?= $uId ?>"
    class="w-full border border-gray-200 bg-white hover:bg-sky-50 text-gray-600 hover:text-sky-600 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-2"
>
<i class="fa-solid fa-user"></i>
View Profile
</a>

</div>

<?php else: ?>

<a
    href="profile.php"
    class="w-full py-2 text-center text-xs font-semibold text-sky-500"
>
<i class="fa-solid fa-circle-check mr-1"></i>
Your Profile
</a>

<?php endif; ?>

</div>

</div>

<?php endforeach; ?>

<?php endif; ?>

</div>

</main>

<?php else: ?>


<!-- LOGGED OUT -->

<main class="w-full flex items-center justify-center p-6">

<div class="text-center">

<div class="w-20 h-20 mx-auto rounded-full bg-sky-50 text-sky-500 flex items-center justify-center text-3xl mb-4">

<i class="fa-solid fa-users"></i>

</div>

<h2 class="text-3xl font-bold">
Online Users
</h2>

<p class="text-gray-500 mt-2 mb-6">
Login or register to view online members.
</p>

<a
    href="login.php"
    class="inline-block px-6 py-2.5 bg-sky-500 text-white rounded-lg"
>
Login
</a>

<a
    href="register.php"
    class="inline-block px-6 py-2.5 border border-sky-500 text-sky-600 rounded-lg ml-2"
>
Register
</a>

</div>

</main>

<?php endif; ?>

</div>


<script>

$(function () {

<?php if ($is_logged_in): ?>

/*
|--------------------------------------------------------------------------
| HEARTBEAT
|--------------------------------------------------------------------------
*/

function sendHeartbeat() {

    $.ajax({
        url: 'online.php',
        type: 'GET',
        data: {
            action: 'heartbeat'
        },
        dataType: 'json',
        cache: false
    });

}

sendHeartbeat();

setInterval(
    sendHeartbeat,
    60000
);


/*
|--------------------------------------------------------------------------
| VISIBILITY
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'visibilitychange',
    function () {

        if (!document.hidden) {
            sendHeartbeat();
        }

    }
);


/*
|--------------------------------------------------------------------------
| SIDEBAR
|--------------------------------------------------------------------------
*/

$('#lhs-toggle').on(
    'click',
    function () {

        if (window.innerWidth >= 1024) {
            $('#lhs-sidebar').toggleClass('hidden');
        }

    }
);

<?php endif; ?>


/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

$('.filter-tab').on(
    'click',
    function () {

        $('.filter-tab')
            .removeClass(
                'bg-emerald-500 text-white'
            )
            .addClass(
                'bg-white border border-gray-200 text-gray-600'
            );

        $(this)
            .removeClass(
                'bg-white border border-gray-200 text-gray-600'
            )
            .addClass(
                'bg-emerald-500 text-white'
            );

        const filter =
            $(this).data('filter');

        $('.user-card').each(
            function () {

                const card =
                    $(this);

                const following =
                    card.attr('data-following') === '1';

                const posts =
                    parseInt(
                        card.attr('data-posts') || 0
                    );

                if (filter === 'all') {

                    card.show();

                }
                else if (filter === 'following') {

                    card.toggle(following);

                }
                else if (filter === 'creators') {

                    card.toggle(posts > 0);

                }

            }
        );

    }
);


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

let searchTimer = null;

function escapeHtml(value) {

    return $('<div>')
        .text(value || '')
        .html();

}

function performSearch(query) {

    clearTimeout(searchTimer);

    const mobile =
        window.innerWidth < 768;

    const box =
        mobile
        ? $('#header-user-search-results-mobile')
        : $('#header-user-search-results');

    if (!query) {

        box.hide().empty();

        return;
    }

    searchTimer = setTimeout(
        function () {

            $.get(
                'online.php',
                {
                    action: 'search_users',
                    q: query
                },
                function (response) {

                    if (
                        response &&
                        response.success &&
                        response.users &&
                        response.users.length
                    ) {

                        let html = '';

                        response.users.forEach(
                            function (u) {

                                const avatar = u.avatar_url && u.avatar_url.trim() !== ''
                                    ? escapeHtml(u.avatar_url)
                                    : 'assets/images/default-avatar.png';

                                const online =
                                    parseInt(
                                        u.is_online || 0
                                    ) === 1;

                                html += `

                                <a
                                    href="profile.php?id=${u.id}"
                                    class="flex items-center gap-3 px-4 py-3 hover:bg-sky-50 border-b border-gray-100"
                                >

                                    <div class="relative">

                                        <img
                                            src="${avatar}"
                                            class="w-10 h-10 rounded-full object-cover border border-sky-100"
                                            onerror="this.onerror=null;this.src='assets/images/default-avatar.png';"
                                        >

                                        ${
                                            online
                                            ?
                                            '<span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white"></span>'
                                            :
                                            ''
                                        }

                                    </div>

                                    <div class="min-w-0">

                                        <div class="text-sm font-semibold truncate">
                                            @${escapeHtml(u.username)}
                                        </div>

                                        <div class="text-xs text-gray-500 truncate">
                                            ${escapeHtml(u.full_name)}
                                        </div>

                                    </div>

                                </a>

                                `;

                            }
                        );

                        box.html(html).show();

                    }
                    else {

                        box.html(
                            '<div class="px-4 py-4 text-sm text-gray-400">No users found.</div>'
                        ).show();

                    }

                },
                'json'
            );

        },
        250
    );
}


$(
    '#header-user-search, #header-user-search-mobile'
).on(
    'input',
    function () {

        performSearch(
            $(this).val().trim()
        );

    }
);


$(document).on(
    'click',
    function (e) {

        if (
            !$(e.target).closest(
                '#header-user-search,' +
                '#header-user-search-mobile,' +
                '#header-user-search-results,' +
                '#header-user-search-results-mobile'
            ).length
        ) {

            $(
                '#header-user-search-results,' +
                '#header-user-search-results-mobile'
            ).hide();

        }

    }
);


/*
|--------------------------------------------------------------------------
| FOLLOW
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.online-follow-btn',
    function () {

        const button = $(this);

        const userId =
            button.data('user-id');

        if (button.data('loading')) {
            return;
        }

        button.data(
            'loading',
            true
        );

        $.post(
            'toggle_follow.php',
            {
                user_id: userId
            },
            function (response) {

                if (
                    response &&
                    response.success
                ) {

                    const icon =
                        button.find('i');

                    const label =
                        button.find('.follow-label');

                    const card =
                        button.closest('.user-card');

                    if (response.following) {

                        button
                            .removeClass(
                                'border border-sky-500 text-sky-600 hover:bg-sky-50'
                            )
                            .addClass(
                                'bg-sky-500 text-white'
                            );

                        icon
                            .removeClass('fa-regular')
                            .addClass('fa-solid');

                        label.text('FOLLOWING');

                        card.attr(
                            'data-following',
                            '1'
                        );

                    }
                    else {

                        button
                            .removeClass(
                                'bg-sky-500 text-white'
                            )
                            .addClass(
                                'border border-sky-500 text-sky-600 hover:bg-sky-50'
                            );

                        icon
                            .removeClass('fa-solid')
                            .addClass('fa-regular');

                        label.text('FOLLOW');

                        card.attr(
                            'data-following',
                            '0'
                        );

                    }

                }

            },
            'json'
        )
        .always(
            function () {

                button.data(
                    'loading',
                    false
                );

            }
        );

    }
);


/*
|--------------------------------------------------------------------------
| FAN
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.online-fan-btn',
    function () {

        const button = $(this);

        const userId =
            button.data('user-id');

        if (button.data('loading')) {
            return;
        }

        button.data(
            'loading',
            true
        );

        $.post(
            'toggle_fan.php',
            {
                user_id: userId
            },
            function (response) {

                if (
                    response &&
                    response.success
                ) {

                    const icon =
                        button.find('i');

                    const label =
                        button.find('.fan-label');

                    if (response.is_fan) {

                        button
                            .removeClass(
                                'border border-amber-400 text-amber-600 hover:bg-amber-50'
                            )
                            .addClass(
                                'bg-amber-500 text-white'
                            );

                        icon
                            .removeClass('fa-regular')
                            .addClass('fa-solid');

                        label.text('FAN');

                    }
                    else {

                        button
                            .removeClass(
                                'bg-amber-500 text-white'
                            )
                            .addClass(
                                'border border-amber-400 text-amber-600 hover:bg-amber-50'
                            );

                        icon
                            .removeClass('fa-solid')
                            .addClass('fa-regular');

                        label.text('BECOME FAN');

                    }

                }

            },
            'json'
        )
        .always(
            function () {

                button.data(
                    'loading',
                    false
                );

            }
        );

    }
);


/*
|--------------------------------------------------------------------------
| REFRESH ONLINE COUNT
|--------------------------------------------------------------------------
*/

function refreshOnlineCount() {

    $.ajax({

        url: 'online.php',

        type: 'GET',

        data: {
            action: 'online_users'
        },

        dataType: 'json',

        cache: false,

        success: function (response) {

            if (
                response &&
                response.success
            ) {

                $('#online-count').text(
                    response.count
                );

            }

        }

    });

}

setInterval(
    refreshOnlineCount,
    30000
);

});

</script>

</body>
</html>