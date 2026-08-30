<?php
/**
 * ============================================================
 * FREETIMEPLAY.COM
 * followers.php
 *
 * COMPLETE FOLLOWERS HUB
 * ============================================================
 *
 * FEATURES
 * ------------------------------------------------------------
 * 1. Display users following the logged-in user
 * 2. Follow / Unfollow back
 * 3. Fan / Remove Fan
 * 4. Subscribe / Unsubscribe
 * 5. Message button
 * 6. Live DOM counter updates
 * 7. Desktop user search
 * 8. Mobile user search
 * 9. Online filter
 * 10. Active creator filter
 * 11. Responsive layout
 * 12. Graceful database error handling
 * 13. Avatar fallback
 * 14. AJAX loading protection
 *
 * ============================================================
 */

session_start();

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['user_id']) ||
    empty($_SESSION['user_id'])
) {
    header('Location: login.php');
    exit;
}

$current_user_id = (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/db.php';


/*
|--------------------------------------------------------------------------
| DEFAULT AVATAR
|--------------------------------------------------------------------------
*/

$DEFAULT_AVATAR = 'assets/images/default-avatar.png';


/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| MEDIA URL
|--------------------------------------------------------------------------
*/

function media_url($url, $default = '')
{
    $url = trim((string) $url);

    if ($url === '') {
        return $default;
    }

    if (
        preg_match(
            '~^https?://~i',
            $url
        )
    ) {
        return $url;
    }

    if (
        strpos(
            $url,
            'data:image/'
        ) === 0
    ) {
        return $url;
    }

    if (
        strpos(
            $url,
            '//'
        ) === 0
    ) {
        return 'https:' . $url;
    }

    if ($url[0] === '/') {
        return $url;
    }

    if (
        stripos(
            $url,
            'uploads/'
        ) === 0
    ) {
        return '/' . $url;
    }

    if (
        stripos(
            $url,
            'assets/'
        ) === 0
    ) {
        return '/' . $url;
    }

    return '/' . ltrim(
        $url,
        '/'
    );
}


/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPER
|--------------------------------------------------------------------------
*/

function json_response($data)
{
    header(
        'Content-Type: application/json; charset=utf-8'
    );

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| AJAX USER SEARCH
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'search_users'
) {

    $query = trim(
        $_GET['q'] ?? ''
    );

    if ($query === '') {

        json_response([
            'success' => true,
            'users'   => []
        ]);
    }

    if (
        function_exists('mb_substr')
    ) {
        $query = mb_substr(
            $query,
            0,
            50
        );
    } else {
        $query = substr(
            $query,
            0,
            50
        );
    }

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

        $users = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        foreach (
            $users as &$searchUser
        ) {

            $searchUser['avatar_url'] =
                media_url(
                    $searchUser['avatar_url'] ?? '',
                    $DEFAULT_AVATAR
                );

            $searchUser['is_online'] =
                (int) (
                    $searchUser['is_online'] ?? 0
                );

            $searchUser['id'] =
                (int) $searchUser['id'];
        }

        unset($searchUser);

        json_response([
            'success' => true,
            'users'   => $users
        ]);

    } catch (Throwable $e) {

        error_log(
            'FREETIMEPLAY followers search error: ' .
            $e->getMessage()
        );

        json_response([
            'success' => false,
            'users'   => []
        ]);
    }
}


/*
|--------------------------------------------------------------------------
| SIDEBAR STATS
|--------------------------------------------------------------------------
*/

$sidebar_stats = [
    'posts'       => 0,
    'uploads'     => 0,
    'following'   => 0,
    'followers'   => 0,
    'fans'        => 0,
    'subscribers' => 0
];


try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_posts
        WHERE user_id = ?
    ");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['posts'] = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_posts
        WHERE
            user_id = ?
            AND media_type IN ('image', 'video')
    ");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['uploads'] = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE follower_id = ?
    ");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['following'] = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE following_id = ?
    ");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['followers'] = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_fans
        WHERE fan_of_user_id = ?
    ");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['fans'] = (int) $stmt->fetchColumn();


    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM playplay_subscriptions
            WHERE subscribed_to_id = ?
        ");
        $stmt->execute([$current_user_id]);
        $sidebar_stats['subscribers'] = (int) $stmt->fetchColumn();
    } catch (Throwable $subscriptionError) {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM playplay_subscriptions
                WHERE creator_id = ?
            ");
            $stmt->execute([$current_user_id]);
            $sidebar_stats['subscribers'] = (int) $stmt->fetchColumn();
        } catch (Throwable $subscriptionError2) {
            $sidebar_stats['subscribers'] = 0;
        }
    }

} catch (Throwable $e) {
    error_log('FREETIMEPLAY followers sidebar error: ' . $e->getMessage());
}


/*
|--------------------------------------------------------------------------
| FETCH FOLLOWER USERS
|--------------------------------------------------------------------------
*/

$follower_users = [];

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
                ORDER BY
                    p.created_at DESC
                LIMIT 1
            ) AS latest_image,

            (
                SELECT COUNT(*)
                FROM playplay_posts p2
                WHERE
                    p2.user_id = u.id
            ) AS post_count,

            (
                SELECT COUNT(*)
                FROM playplay_follows f2
                WHERE
                    f2.following_id = u.id
            ) AS follower_count,

            /* Check if logged-in user follows this follower back */
            (
                SELECT COUNT(*)
                FROM playplay_follows f_back
                WHERE
                    f_back.follower_id = ?
                    AND f_back.following_id = u.id
            ) AS is_following_back,

            /* Check if logged-in user is a fan of this follower */
            (
                SELECT COUNT(*)
                FROM playplay_fans pf
                WHERE
                    pf.user_id = ?
                    AND pf.fan_of_user_id = u.id
            ) AS is_fan,

            /* Check if logged-in user is subscribed to this follower */
            (
                SELECT COUNT(*)
                FROM playplay_subscriptions ps
                WHERE
                    ps.subscriber_id = ?
                    AND ps.subscribed_to_id = u.id
            ) AS is_subscribed_to

        FROM playplay_follows f

        INNER JOIN playplay_users u
            ON u.id = f.follower_id

        WHERE
            f.following_id = ?
            AND u.account_status = 'active'

        ORDER BY
            f.created_at DESC
    ");

    $stmt->execute([
        $current_user_id,
        $current_user_id,
        $current_user_id,
        $current_user_id
    ]);

    $follower_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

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
                    ORDER BY
                        p.created_at DESC
                    LIMIT 1
                ) AS latest_image,

                (
                    SELECT COUNT(*)
                    FROM playplay_posts p2
                    WHERE
                        p2.user_id = u.id
                ) AS post_count,

                (
                    SELECT COUNT(*)
                    FROM playplay_follows f2
                    WHERE
                        f2.following_id = u.id
                ) AS follower_count,

                (
                    SELECT COUNT(*)
                    FROM playplay_follows f_back
                    WHERE
                        f_back.follower_id = ?
                        AND f_back.following_id = u.id
                ) AS is_following_back,

                (
                    SELECT COUNT(*)
                    FROM playplay_fans pf
                    WHERE
                        pf.user_id = ?
                        AND pf.fan_of_user_id = u.id
                ) AS is_fan,

                (
                    SELECT COUNT(*)
                    FROM playplay_subscriptions ps
                    WHERE
                        ps.subscriber_id = ?
                        AND ps.creator_id = u.id
                ) AS is_subscribed_to

            FROM playplay_follows f

            INNER JOIN playplay_users u
                ON u.id = f.follower_id

            WHERE
                f.following_id = ?
                AND u.account_status = 'active'

            ORDER BY
                f.created_at DESC
        ");

        $stmt->execute([
            $current_user_id,
            $current_user_id,
            $current_user_id,
            $current_user_id
        ]);

        $follower_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Throwable $e2) {
        error_log('FREETIMEPLAY followers users error: ' . $e2->getMessage());
        $follower_users = [];
    }
}


/*
|--------------------------------------------------------------------------
| NORMALIZE USER DATA
|--------------------------------------------------------------------------
*/

foreach ($follower_users as &$u) {
    $u['id']                 = (int) ($u['id'] ?? 0);
    $u['username']           = trim((string) ($u['username'] ?? ''));
    $u['full_name']          = trim((string) ($u['full_name'] ?? ''));
    $u['avatar_url']         = media_url($u['avatar_url'] ?? '', $DEFAULT_AVATAR);
    $u['latest_image']       = media_url($u['latest_image'] ?? '', '');
    $u['post_count']         = (int) ($u['post_count'] ?? 0);
    $u['follower_count']     = (int) ($u['follower_count'] ?? 0);
    $u['is_online']          = (int) ($u['is_online'] ?? 0);
    $u['is_following_back']  = (int) ($u['is_following_back'] ?? 0) > 0 ? 1 : 0;
    $u['is_fan']             = (int) ($u['is_fan'] ?? 0) > 0 ? 1 : 0;
    $u['is_subscribed_to']   = (int) ($u['is_subscribed_to'] ?? 0) > 0 ? 1 : 0;
}
unset($u);

$followers_count = count($follower_users);

?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Followers Hub : FREETIMEPLAY.COM</title>

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
* { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body { margin: 0; background: #f0f9ff; color: #0f172a; }
.user-card { transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
.user-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(14,165,233,.12); border-color: #7dd3fc; }
.action-btn { transition: all .18s ease; }
.action-btn:hover { transform: translateY(-1px); }
.action-btn:active { transform: translateY(0); }
.action-btn:disabled { cursor: not-allowed; opacity: .65; transform: none; }
.online-dot { box-shadow: 0 0 0 3px rgba(52,211,153,.18); }
.profile-avatar { object-fit: cover; background: #fff; }
.media-image { width: 100%; height: 100%; object-fit: cover; display: block; }
.search-result-item { transition: background .15s ease; }
.search-result-item:hover { background: #f0f9ff; }
::-webkit-scrollbar { width: 7px; height: 7px; }
::-webkit-scrollbar-track { background: #f1f5f9; }
::-webkit-scrollbar-thumb { background: #38bdf8; border-radius: 20px; }
@media(min-width:1024px) { #lhs-toggle { display: inline-flex !important; } }
@media(max-width:1023px) { #lhs-sidebar { display: none !important; } #lhs-toggle { display: none !important; } }
.button-spinner { display: none; }
.action-btn.loading .button-spinner { display: inline-block; }
.action-btn.loading .button-icon { display: none; }
.no-filter-results { display: none; }
</style>
</head>

<body class="text-gray-900 font-sans antialiased pb-16">

<!-- HEADER -->
<header class="bg-white border-b border-sky-200 sticky top-0 z-50">
<div class="max-w-6xl mx-auto px-4 py-3">
<div class="flex items-center justify-between gap-3">
<div class="flex items-center gap-3 min-w-0">
<button id="lhs-toggle" type="button" aria-label="Toggle sidebar" class="text-gray-700 hover:text-sky-500 items-center justify-center w-9 h-9 text-xl transition">
<i class="fa-solid fa-bars"></i>
</button>
<h1 class="text-xl font-bold text-sky-500 tracking-wide whitespace-nowrap">
<a href="index.php">FREETIMEPLAY.COM</a>
</h1>
</div>

<!-- DESKTOP SEARCH -->
<div class="relative flex-1 max-w-md mx-4 hidden md:block">
<div class="relative">
<i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500"></i>
<input id="header-user-search" type="search" autocomplete="off" placeholder="Search users..." class="w-full bg-white border border-sky-300 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 transition">
</div>
<div id="header-user-search-results" class="absolute left-0 right-0 mt-1 bg-white border border-sky-200 rounded-xl shadow-xl overflow-hidden z-[70] hidden"></div>
</div>

<!-- RIGHT -->
<div class="flex items-center gap-2 shrink-0">
<a href="profile.php" class="flex items-center gap-2 hover:opacity-90 transition">
<img src="<?= e(media_url($_SESSION['avatar_url'] ?? '', $DEFAULT_AVATAR)) ?>" class="w-8 h-8 rounded-full profile-avatar border border-sky-300 shadow-sm" alt="Profile" onerror="this.onerror=null; this.src='<?= e($DEFAULT_AVATAR) ?>';">
<span class="hidden sm:inline text-sm font-semibold text-gray-700">Hello, <?= e($_SESSION['username'] ?? '') ?></span>
</a>
<a href="logout.php" class="px-3 py-2 text-sm text-red-600 border border-red-300 bg-white rounded-lg hover:bg-red-50 transition">Logout</a>
</div>
</div>

<!-- MOBILE SEARCH -->
<div class="relative mt-3 md:hidden">
<i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500"></i>
<input id="header-user-search-mobile" type="search" autocomplete="off" placeholder="Search users..." class="w-full bg-white border border-sky-300 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
<div id="header-user-search-results-mobile" class="absolute left-0 right-0 mt-1 bg-white border border-sky-200 rounded-xl shadow-xl overflow-hidden hidden z-[70]"></div>
</div>
</div>
</header>

<!-- MAIN LAYOUT -->
<div class="max-w-6xl mx-auto min-h-screen flex">
<div id="lhs-sidebar"><?php include __DIR__ . '/aside.php'; ?></div>

<main class="flex-1 max-w-5xl mx-auto w-full p-4 md:p-6">

<!-- HERO -->
<div class="bg-gradient-to-r from-sky-500 via-sky-600 to-blue-600 rounded-2xl p-6 text-white shadow-md mb-6 border border-sky-400">
<div class="flex flex-col md:flex-row items-center justify-between gap-5">
<div>
<div class="flex items-center gap-2 mb-2">
<span class="relative flex h-3 w-3">
<span class="animate-ping absolute h-full w-full rounded-full bg-white opacity-75"></span>
<span class="relative rounded-full h-3 w-3 bg-white"></span>
</span>
<span class="text-xs font-bold uppercase tracking-widest text-sky-100">CONNECTIONS HUB</span>
</div>
<h2 class="text-2xl md:text-3xl font-black">Followers</h2>
<p class="text-sky-100 text-xs mt-1">People who are following you on FREETIMEPLAY.COM</p>
</div>
<div class="bg-white/15 px-7 py-4 rounded-2xl border border-white/20 text-center backdrop-blur-sm">
<span id="followers-count-display" class="block text-3xl font-extrabold"><?= $followers_count ?></span>
<span class="text-[10px] uppercase tracking-wider font-bold">TOTAL FOLLOWERS</span>
</div>
</div>
</div>

<!-- FILTER TABS -->
<div class="flex gap-2 mb-6 border-b border-sky-200 pb-3 overflow-x-auto">
<button type="button" class="filter-tab px-4 py-2 text-xs font-bold rounded-xl bg-sky-500 text-white whitespace-nowrap shadow-sm" data-filter="all">
<i class="fa-solid fa-user-group mr-1"></i> All Followers
</button>
<button type="button" class="filter-tab px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-sky-200 text-gray-600 hover:bg-sky-50 whitespace-nowrap" data-filter="online">
<i class="fa-solid fa-circle text-emerald-500 text-[8px] mr-1"></i> Online Now
</button>
<button type="button" class="filter-tab px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-sky-200 text-gray-600 hover:bg-sky-50 whitespace-nowrap" data-filter="creators">
<i class="fa-solid fa-image mr-1"></i> Active Creators
</button>
</div>

<!-- USERS GRID -->
<div id="followers-users-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
<?php if (empty($follower_users)): ?>
<div class="col-span-full">
<div class="bg-white border border-sky-200 rounded-2xl p-12 text-center shadow-sm">
<div class="w-20 h-20 mx-auto rounded-full bg-sky-50 text-sky-500 flex items-center justify-center text-3xl mb-5 border border-sky-100">
<i class="fa-solid fa-user-group"></i>
</div>
<h3 class="font-bold text-gray-800 text-lg">No Followers Yet</h3>
<p class="text-xs text-gray-500 mt-2 max-w-md mx-auto">You don't have any followers yet. Share your profile or create engaging posts to attract followers.</p>
<a href="index.php" class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 bg-sky-500 hover:bg-sky-600 text-white rounded-xl text-xs font-semibold shadow-sm transition">
<i class="fa-solid fa-compass"></i> Explore Now
</a>
</div>
</div>
<?php else: ?>
<?php foreach ($follower_users as $u): ?>
<?php
$uId           = (int) $u['id'];
$uName         = trim($u['username'] ?? '');
$uFull         = trim($u['full_name'] ?? '');
if ($uFull === '') {
    $uFull = $uName !== '' ? $uName : 'FREETIMEPLAY User';
}
$avatar        = media_url($u['avatar_url'] ?? '', $DEFAULT_AVATAR);
$latestImage   = media_url($u['latest_image'] ?? '', '');
$postCount     = (int) ($u['post_count'] ?? 0);
$followerCount = (int) ($u['follower_count'] ?? 0);
$isOnline      = (int) ($u['is_online'] ?? 0) === 1;
$isFollowing   = (int) ($u['is_following_back'] ?? 0) === 1;
$isFan         = (int) ($u['is_fan'] ?? 0) > 0;
$isSubscribed  = (int) ($u['is_subscribed_to'] ?? 0) > 0;
?>
<div class="user-card bg-white border border-sky-200 rounded-2xl shadow-sm overflow-hidden" data-online="<?= $isOnline ? '1' : '0' ?>" data-posts="<?= $postCount ?>" data-user-id="<?= $uId ?>">
<!-- COVER -->
<div class="h-36 bg-gray-900 relative overflow-hidden">
<?php if ($latestImage !== ''): ?>
<img src="<?= e($latestImage) ?>" class="media-image" loading="lazy" alt="<?= e($uFull) ?>" onerror="this.onerror=null; this.src='<?= e($DEFAULT_AVATAR) ?>';">
<?php else: ?>
<div class="w-full h-full bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center">
<i class="fa-solid fa-image text-white/30 text-5xl"></i>
</div>
<?php endif; ?>
<div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent pointer-events-none"></div>
<?php if ($isOnline): ?>
<div class="absolute top-3 right-3 bg-black/70 px-3 py-1.5 rounded-full flex items-center gap-2">
<span class="online-dot w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
<span class="text-[10px] font-bold text-white uppercase">Online</span>
</div>
<?php endif; ?>
<div class="absolute -bottom-7 left-4">
<a href="profile.php?id=<?= $uId ?>">
<img src="<?= e($avatar) ?>" class="w-16 h-16 rounded-full profile-avatar border-4 border-white shadow-lg" loading="lazy" alt="<?= e($uFull) ?>" onerror="this.onerror=null; this.src='<?= e($DEFAULT_AVATAR) ?>';">
</a>
</div>
</div>

<!-- USER DETAILS -->
<div class="pt-9 px-4 pb-4">
<div class="flex items-start justify-between gap-2">
<div class="min-w-0">
<a href="profile.php?id=<?= $uId ?>" class="block font-bold text-gray-900 text-sm hover:text-sky-500 truncate"><?= e($uFull) ?></a>
<?php if ($uName !== ''): ?>
<div class="text-xs text-sky-600 truncate mt-1">@<?= e($uName) ?></div>
<?php endif; ?>
</div>
<?php if ((int) ($u['is_subscribed'] ?? 0) === 1): ?>
<span title="Subscribed creator" class="shrink-0 w-6 h-6 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center border border-sky-200">
<i class="fa-solid fa-check text-[10px]"></i>
</span>
<?php endif; ?>
</div>

<!-- COUNTS -->
<div class="grid grid-cols-2 gap-2 mt-4">
<div class="bg-sky-50/50 rounded-xl p-2.5 text-center border border-sky-100">
<div class="card-follower-count font-bold text-gray-900 text-sm" data-user-id="<?= $uId ?>"><?= $followerCount ?></div>
<div class="text-[10px] text-gray-500 uppercase font-medium">Followers</div>
</div>
<div class="bg-sky-50/50 rounded-xl p-2.5 text-center border border-sky-100">
<div class="font-bold text-gray-900 text-sm"><?= $postCount ?></div>
<div class="text-[10px] text-gray-500 uppercase font-medium">Posts</div>
</div>
</div>
</div>

<!-- ACTIONS -->
<div class="p-3 bg-sky-50/30 border-t border-sky-100">
<div class="grid grid-cols-2 gap-2">
<!-- FOLLOW BACK / UNFOLLOW -->
<button type="button" class="action-btn followers-follow-btn text-xs font-semibold py-2.5 rounded-xl flex items-center justify-center gap-1.5 <?= $isFollowing ? 'bg-sky-500 text-white' : 'border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white' ?>" data-user-id="<?= $uId ?>">
<i class="button-icon fa-solid <?= $isFollowing ? 'fa-user' : 'fa-user-plus' ?>"></i>
<i class="button-spinner fa-solid fa-spinner fa-spin"></i>
<span class="follow-label"><?= $isFollowing ? 'FOLLOWING' : 'FOLLOW BACK' ?></span>
</button>

<!-- FAN -->
<button type="button" class="action-btn followers-fan-btn text-xs font-semibold py-2.5 rounded-xl flex items-center justify-center gap-1.5 <?= $isFan ? 'bg-amber-500 text-white' : 'border border-amber-400 text-amber-600 hover:bg-amber-50 bg-white' ?>" data-user-id="<?= $uId ?>">
<i class="button-icon <?= $isFan ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>
<i class="button-spinner fa-solid fa-spinner fa-spin"></i>
<span class="fan-label"><?= $isFan ? 'FAN' : 'BECOME FAN' ?></span>
</button>
</div>

<div class="grid grid-cols-2 gap-2 mt-2">
<!-- SUBSCRIBE -->
<button type="button" class="action-btn followers-subscribe-btn text-xs font-semibold py-2.5 rounded-xl flex items-center justify-center gap-1.5 <?= $isSubscribed ? 'bg-sky-600 text-white' : 'border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white' ?>" data-user-id="<?= $uId ?>">
<i class="button-icon <?= $isSubscribed ? 'fa-solid' : 'fa-regular' ?> fa-bell"></i>
<i class="button-spinner fa-solid fa-spinner fa-spin"></i>
<span class="subscribe-label"><?= $isSubscribed ? 'SUBSCRIBED' : 'SUBSCRIBE' ?></span>
</button>

<!-- MESSAGE -->
<a href="profile.php?id=<?= $uId ?>&message=1" class="action-btn border border-sky-300 bg-white text-sky-600 hover:bg-sky-50 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5">
<i class="fa-regular fa-comment-dots"></i> MESSAGE
</a>
</div>

<div class="mt-2">
<a href="profile.php?id=<?= $uId ?>" class="w-full border border-sky-200 bg-white hover:bg-sky-50 text-gray-600 hover:text-sky-600 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-2 transition">
<i class="fa-solid fa-user"></i> View Profile
</a>
</div>
</div>
</div>
<?php endforeach; ?>

<!-- FILTER NO RESULTS -->
<div id="filter-no-results" class="no-filter-results col-span-full">
<div class="bg-white border border-sky-200 rounded-2xl p-10 text-center shadow-sm">
<div class="w-16 h-16 mx-auto rounded-full bg-sky-50 text-sky-500 flex items-center justify-center text-2xl mb-4">
<i class="fa-solid fa-filter"></i>
</div>
<h3 class="font-bold text-gray-800">No Users Found</h3>
<p id="filter-no-results-text" class="text-xs text-gray-500 mt-2">No users match this filter.</p>
</div>
</div>
<?php endif; ?>
</div>

</main>
</div>

<!-- JAVASCRIPT -->
<script>
$(function () {
    $('#lhs-toggle').on('click', function () {
        if (window.innerWidth >= 1024) {
            $('#lhs-sidebar').toggleClass('hidden');
        }
    });

    // FILTER TABS
    $('.filter-tab').on('click', function () {
        $('.filter-tab').removeClass('bg-sky-500 text-white shadow-sm').addClass('bg-white border border-sky-200 text-gray-600');
        $(this).removeClass('bg-white border border-sky-200 text-gray-600').addClass('bg-sky-500 text-white shadow-sm');

        const filter = $(this).data('filter');
        let visibleCount = 0;

        $('.user-card').each(function () {
            const card = $(this);
            const isOnline = card.attr('data-online') === '1';
            const posts = parseInt(card.attr('data-posts') || '0', 10);
            let show = true;

            if (filter === 'online') {
                show = isOnline;
            } else if (filter === 'creators') {
                show = posts > 0;
            }

            if (show) {
                card.show();
                visibleCount++;
            } else {
                card.hide();
            }
        });

        if (visibleCount === 0 && $('.user-card').length > 0) {
            $('#filter-no-results').show();
        } else {
            $('#filter-no-results').hide();
        }
    });

    // SEARCH
    let searchTimer = null;
    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }

    function performSearch(query, isMobile) {
        clearTimeout(searchTimer);
        const box = isMobile ? $('#header-user-search-results-mobile') : $('#header-user-search-results');
        const altBox = isMobile ? $('#header-user-search-results') : $('#header-user-search-results-mobile');
        altBox.hide().empty();

        if (!query) {
            box.hide().empty();
            return;
        }

        searchTimer = setTimeout(function () {
            $.ajax({
                url: 'followers.php',
                type: 'GET',
                dataType: 'json',
                data: { action: 'search_users', q: query },
                success: function (response) {
                    if (response && response.success && Array.isArray(response.users) && response.users.length) {
                        let html = '';
                        response.users.forEach(function (u) {
                            const avatar = u.avatar_url && String(u.avatar_url).trim() !== '' ? escapeHtml(u.avatar_url) : 'assets/images/default-avatar.png';
                            const online = parseInt(u.is_online || 0, 10) === 1;
                            const username = escapeHtml(u.username || '');
                            const fullName = escapeHtml(u.full_name || '');
                            const userId = parseInt(u.id || 0, 10);

                            if (!userId) return;

                            html += `
                            <a href="profile.php?id=${userId}" class="search-result-item flex items-center gap-3 px-4 py-3 border-b border-sky-100">
                                <div class="relative shrink-0">
                                    <img src="${avatar}" class="w-10 h-10 rounded-full object-cover border border-sky-200 bg-white" alt="${fullName}" onerror="this.onerror=null; this.src='assets/images/default-avatar.png';">
                                    ${online ? '<span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white"></span>' : ''}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold truncate text-gray-800">@${username}</div>
                                    <div class="text-xs text-sky-600 truncate">${fullName}</div>
                                </div>
                                <div class="text-sky-400 text-xs"><i class="fa-solid fa-chevron-right"></i></div>
                            </a>`;
                        });
                        box.html(html).show();
                    } else {
                        box.html('<div class="px-4 py-4 text-sm text-gray-400 text-center">No users found.</div>').show();
                    }
                },
                error: function () {
                    box.html('<div class="px-4 py-4 text-sm text-gray-400 text-center">Search unavailable.</div>').show();
                }
            });
        }, 250);
    }

    $('#header-user-search').on('input', function () { performSearch($(this).val().trim(), false); });
    $('#header-user-search-mobile').on('input', function () { performSearch($(this).val().trim(), true); });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('#header-user-search, #header-user-search-mobile, #header-user-search-results, #header-user-search-results-mobile').length) {
            $('#header-user-search-results, #header-user-search-results-mobile').hide();
        }
    });

    // COUNTER HELPERS
    function getSidebarCounter(type) {
        const selectors = {
            following: '#lhs-sidebar a[href*="following.php"] span.rounded-full, #lhs-sidebar a[href*="following"] span',
            followers: '#lhs-sidebar a[href*="followers.php"] span.rounded-full, #lhs-sidebar a[href*="followers"] span',
            fans: '#lhs-sidebar a[href*="fans.php"] span.rounded-full, #lhs-sidebar a[href*="fans"] span',
            subscribers: '#lhs-sidebar a[href*="subscribers.php"] span.rounded-full, #lhs-sidebar a[href*="subscribers"] span'
        };
        if (!selectors[type]) return 0;
        const element = $(selectors[type]).last();
        if (!element.length) return 0;
        const value = parseInt(element.text(), 10);
        return isNaN(value) ? 0 : value;
    }

    function updateSidebarCount(type, count) {
        const selectors = {
            following: '#lhs-sidebar a[href*="following.php"] span.rounded-full, #lhs-sidebar a[href*="following"] span',
            followers: '#lhs-sidebar a[href*="followers.php"] span.rounded-full, #lhs-sidebar a[href*="followers"] span',
            fans: '#lhs-sidebar a[href*="fans.php"] span.rounded-full, #lhs-sidebar a[href*="fans"] span',
            subscribers: '#lhs-sidebar a[href*="subscribers.php"] span.rounded-full, #lhs-sidebar a[href*="subscribers"] span'
        };
        if (!selectors[type]) return;
        const elements = $(selectors[type]);
        if (elements.length) {
            elements.last().text(Math.max(0, parseInt(count || 0, 10)));
        }
    }

    function getHeroFollowersCount() {
        const value = parseInt($('#followers-count-display').text(), 10);
        return isNaN(value) ? 0 : value;
    }

    function updateHeroFollowersCount(count) {
        $('#followers-count-display').text(Math.max(0, parseInt(count || 0, 10)));
    }

    function showActionError(message) { console.error('FREETIMEPLAY:', message); }

    // FOLLOW BACK / UNFOLLOW
    $(document).on('click', '.followers-follow-btn', function () {
        const button = $(this);
        const userId = parseInt(button.attr('data-user-id'), 10);
        if (!userId || button.data('loading')) return;

        button.data('loading', true).addClass('loading').prop('disabled', true);

        $.ajax({
            url: 'toggle_follow.php',
            type: 'POST',
            dataType: 'json',
            data: { user_id: userId },
            success: function (response) {
                if (!response || !response.success) {
                    showActionError('Follow operation failed.');
                    return;
                }

                const isFollowing = response.following === true || response.following === 1 || response.following === '1';
                $('.followers-follow-btn[data-user-id="' + userId + '"]').each(function () {
                    const btn = $(this);
                    if (isFollowing) {
                        btn.removeClass('border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white').addClass('bg-sky-500 text-white');
                        btn.find('i.button-icon').removeClass('fa-user-plus').addClass('fa-user');
                        btn.find('.follow-label').text('FOLLOWING');
                    } else {
                        btn.removeClass('bg-sky-500 text-white').addClass('border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white');
                        btn.find('i.button-icon').removeClass('fa-user').addClass('fa-user-plus');
                        btn.find('.follow-label').text('FOLLOW BACK');
                    }
                });
            },
            error: function (xhr) {
                showActionError('Unable to update following.');
            },
            complete: function () {
                button.data('loading', false).removeClass('loading').prop('disabled', false);
            }
        });
    });

    // FAN TOGGLE
    $(document).on('click', '.followers-fan-btn', function () {
        const button = $(this);
        const userId = parseInt(button.attr('data-user-id'), 10);
        if (!userId || button.data('loading')) return;

        button.data('loading', true).addClass('loading').prop('disabled', true);

        $.ajax({
            url: 'toggle_fan.php',
            type: 'POST',
            dataType: 'json',
            data: { user_id: userId },
            success: function (response) {
                if (!response || !response.success) return;
                let fanCount = getSidebarCounter('fans');
                const isFan = response.is_fan === true || response.is_fan === 1 || response.is_fan === '1';

                if (isFan) {
                    button.removeClass('border border-amber-400 text-amber-600 hover:bg-amber-50 bg-white').addClass('bg-amber-500 text-white');
                    button.find('i.button-icon').removeClass('fa-regular').addClass('fa-solid');
                    button.find('.fan-label').text('FAN');
                    fanCount++;
                } else {
                    button.removeClass('bg-amber-500 text-white').addClass('border border-amber-400 text-amber-600 hover:bg-amber-50 bg-white');
                    button.find('i.button-icon').removeClass('fa-solid').addClass('fa-regular');
                    button.find('.fan-label').text('BECOME FAN');
                    if (fanCount > 0) fanCount--;
                }
                updateSidebarCount('fans', fanCount);
            },
            complete: function () {
                button.data('loading', false).removeClass('loading').prop('disabled', false);
            }
        });
    });

    // SUBSCRIPTION TOGGLE
    $(document).on('click', '.followers-subscribe-btn', function () {
        const button = $(this);
        const userId = parseInt(button.attr('data-user-id'), 10);
        if (!userId || button.data('loading')) return;

        button.data('loading', true).addClass('loading').prop('disabled', true);

        $.ajax({
            url: 'toggle_subscription.php',
            type: 'POST',
            dataType: 'json',
            data: { user_id: userId },
            success: function (response) {
                if (!response || !response.success) return;
                let subscriberCount = getSidebarCounter('subscribers');
                const isSubscribed = response.subscribed === true || response.subscribed === 1 || response.subscribed === '1' || response.is_subscribed === true || response.is_subscribed === 1 || response.is_subscribed === '1';

                if (isSubscribed) {
                    button.removeClass('border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white').addClass('bg-sky-600 text-white');
                    button.find('i.button-icon').removeClass('fa-regular').addClass('fa-solid');
                    button.find('.subscribe-label').text('SUBSCRIBED');
                    subscriberCount++;
                } else {
                    button.removeClass('bg-sky-600 text-white').addClass('border border-sky-400 text-sky-600 hover:bg-sky-50 bg-white');
                    button.find('i.button-icon').removeClass('fa-solid').addClass('fa-regular');
                    button.find('.subscribe-label').text('SUBSCRIBE');
                    if (subscriberCount > 0) subscriberCount--;
                }
                updateSidebarCount('subscribers', subscriberCount);
            },
            complete: function () {
                button.data('loading', false).removeClass('loading').prop('disabled', false);
            }
        });
    });
});
</script>

</body>
</html>