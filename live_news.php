<?php
session_start();
require_once 'db.php';

/*
|--------------------------------------------------------------------------
| AJAX USER SEARCH
|--------------------------------------------------------------------------
*/
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'search_users'
) {

    header('Content-Type: application/json; charset=utf-8');

    $query = isset($_GET['q'])
        ? trim($_GET['q'])
        : '';

    if (mb_strlen($query) < 1) {
        echo json_encode([
            'success' => true,
            'users'   => []
        ]);
        exit;
    }

    if (mb_strlen($query) > 50) {
        $query = mb_substr($query, 0, 50);
    }

    try {
        $currentUserId =
            isset($_SESSION['user_id'])
                ? (int)$_SESSION['user_id']
                : 0;

        if ($currentUserId > 0) {
            $stmt = $pdo->prepare("
                SELECT
                    id,
                    username,
                    full_name,
                    avatar_url,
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
                LIMIT 10
            ");

            $like = '%' . $query . '%';
            $usernameStart = $query . '%';

            $stmt->execute([
                $currentUserId,
                $like,
                $like,
                $query,
                $usernameStart,
                $usernameStart
            ]);
        } else {
            $stmt = $pdo->prepare("
                SELECT
                    id,
                    username,
                    full_name,
                    avatar_url,
                    is_subscribed
                FROM playplay_users
                WHERE
                    account_status = 'active'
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
                LIMIT 10
            ");

            $like = '%' . $query . '%';
            $usernameStart = $query . '%';

            $stmt->execute([
                $like,
                $like,
                $query,
                $usernameStart,
                $usernameStart
            ]);
        }

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'users'   => $users
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'users'   => [],
            'message' => 'Database error'
        ]);
    }

    exit;
}

$is_logged_in = isset($_SESSION['user_id']);
$is_subscribed = false;

/*
|--------------------------------------------------------------------------
| SIDEBAR STATS & COUNTS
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

if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM live_news
            WHERE user_id = ?
        ");
        $stmt->execute([(string)$_SESSION['user_id']]);
        $sidebar_stats['posts'] = (int)$stmt->fetchColumn();
        $sidebar_stats['uploads'] = $sidebar_stats['posts'];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE follower_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['following'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE following_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['followers'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_fans WHERE creator_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['fans'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE creator_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['subscribers'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        // Fallback gracefully
    }
}

if ($is_logged_in) {
    $stmt = $pdo->prepare("
        SELECT is_subscribed, avatar_url 
        FROM playplay_users 
        WHERE id = ? 
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['avatar_url'] = $user['avatar_url'];
        if ((int)$user['is_subscribed'] === 1) {
            $is_subscribed = true;
            $_SESSION['is_subscribed'] = 1;
        } else {
            $_SESSION['is_subscribed'] = 0;
        }
    }
}

/*
|--------------------------------------------------------------------------
| YOUTUBE VIDEO ID
|--------------------------------------------------------------------------
*/
function getYouTubeId($url, $type = '')
{
    if (!$url) {
        return '';
    }

    $url = trim($url);

    if (preg_match(
        '~(?:youtube\.com/watch\?v=|youtube\.com/embed/|youtube\.com/shorts/|youtu\.be/)([A-Za-z0-9_-]{6,})~i',
        $url,
        $m
    )) {
        return $m[1];
    }

    $query = parse_url($url, PHP_URL_QUERY);

    if ($query) {
        parse_str($query, $params);
        if (!empty($params['v'])) {
            return preg_replace(
                '/[^A-Za-z0-9_-]/',
                '',
                $params['v']
            );
        }
    }

    return '';
}

/*
|--------------------------------------------------------------------------
| YOUTUBE THUMBNAIL
|--------------------------------------------------------------------------
*/
function youtubeThumbnail($videoId)
{
    if (!$videoId) {
        return '';
    }

    return 'https://i.ytimg.com/vi/' .
        rawurlencode($videoId) .
        '/hqdefault.jpg';
}

/*
|--------------------------------------------------------------------------
| RENDER ONE LIVE NEWS POST
|--------------------------------------------------------------------------
*/
function renderPost($post, $index = 0)
{
    global $pdo, $_SESSION;

    $mediaUrl = $post['video_link'] ?? '';
    $postId = $post['id'] ?? 0;
    $userId = $_SESSION['user_id'] ?? 0;
    $creatorId = (int)($post['admin_user_id'] ?? 0);
    $mediaType = 'yt_video';

    $videoId = getYouTubeId($mediaUrl, $mediaType);
    if (!$videoId && !empty($post['video_unique_id'])) {
        $videoId = trim($post['video_unique_id']);
    }

    ob_start();
    ?>
    <article
        class="post-card bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6"
        data-media-type="<?= htmlspecialchars($mediaType) ?>"
        data-video-id="<?= htmlspecialchars($videoId) ?>"
        data-post-id="<?= (int)$postId ?>"
        data-user-id="<?= (int)$creatorId ?>"
    >
        <!-- POST HEADER -->
        <div class="flex items-center justify-between p-3">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-full bg-sky-100 text-sky-500 flex items-center justify-center"
                >
                    <i class="fa-solid fa-newspaper"></i>
                </div>
                <span class="font-semibold text-sm">
                    <?= htmlspecialchars($post['display_category'] ?: 'Live News') ?>
                </span>
            </div>
        </div>

        <!-- MEDIA / YOUTUBE PLAYER -->
        <?php
        $aspectClass = 'pb-[56.25%]';
        ?>
        <div
            class="video-wrapper relative w-full <?= $aspectClass ?> bg-black"
        >
            <div
                class="thumb-overlay"
                data-video-id="<?= htmlspecialchars($videoId) ?>"
            >
                <?php if ($videoId): ?>
                    <img
                        class="youtube-thumbnail"
                        src="<?= htmlspecialchars(youtubeThumbnail($videoId)) ?>"
                        alt="Thumbnail"
                        loading="<?= $index < 2 ? 'eager' : 'lazy' ?>"
                    >
                <?php endif; ?>

                <div class="thumbnail-play-button">
                    <i class="fa-solid fa-play"></i>
                </div>
            </div>

            <div class="video-container"></div>

            <div class="playing-badge">
                <i class="fa-solid fa-circle-play"></i>
                PLAYING
            </div>

            <button
                type="button"
                class="next-video-btn"
                aria-label="Next video"
            >
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        </div>

        <!-- POST FOOTER -->
        <div class="p-3">
            <!-- TITLE & CATEGORY -->
            <div class="text-sm font-semibold mb-1">
                <span class="text-gray-900">
                    <?= htmlspecialchars($post['video_title'] ?: $post['live_video_title']) ?>
                </span>
            </div>

            <?php if (!empty($post['added_date'])): ?>
                <div class="text-xs text-gray-400">
                    Added: <?= htmlspecialchars($post['added_date']) ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/*
|--------------------------------------------------------------------------
| AJAX LOAD MORE
|--------------------------------------------------------------------------
*/
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'load_more'
) {
    header('Content-Type: application/json; charset=utf-8');

    if (
        !$is_logged_in ||
        !$is_subscribed
    ) {
        echo json_encode([
            'success' => false,
            'html' => '',
            'has_more' => false
        ]);
        exit;
    }

    $offset =
        isset($_GET['offset'])
            ? max(
                0,
                (int)$_GET['offset']
            )
            : 0;

    $limit = 5;

    $stmt = $pdo->prepare("
        SELECT *
        FROM live_news
        ORDER BY added_date DESC, id DESC
        LIMIT :offset, :fetch_limit
    ");

    $stmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $stmt->bindValue(
        ':fetch_limit',
        $limit + 1,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $morePosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hasMore = count($morePosts) > $limit;

    if ($hasMore) {
        array_pop($morePosts);
    }

    $html = '';

    foreach ($morePosts as $i => $post) {
        $html .= renderPost(
            $post,
            $offset + $i
        );
    }

    echo json_encode([
        'success' => true,
        'html' => $html,
        'count' => count($morePosts),
        'has_more' => $hasMore,
        'next_offset' => $offset + count($morePosts)
    ]);

    exit;
}

/*
|--------------------------------------------------------------------------
| INITIAL POSTS FROM live_news
|--------------------------------------------------------------------------
*/
$posts = [];

if (
    $is_logged_in &&
    $is_subscribed
) {
    $initialLimit = 5;

    $stmt = $pdo->prepare("
        SELECT *
        FROM live_news
        ORDER BY added_date DESC, id DESC
        LIMIT :limit
    ");

    $stmt->bindValue(
        ':limit',
        $initialLimit,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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
        WILLIAM SOFTWARE SOLUTIONS : NEW SOFTWARE PRODUCT : FREETIMEPLAY.COM - Live News Dashboard : DESIGNED AND DEVELOPED BY RAVINDAR REDDY YAMPALLA, FOUNDER AND CEO, WILLIAM SOFTWARE SOLUTIONS
    </title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <style>
        .relationship-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            line-height: 1;
            min-height: 34px;
            padding: 5px 7px;
            border-radius: 8px;
            transition: all .18s ease;
            white-space: nowrap;
        }

        .relationship-btn:hover {
            background: #f0f9ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: #f9fafb;
        }

        .video-wrapper {
            position: relative;
            width: 100%;
            overflow: hidden;
            background: #000;
        }

        .thumb-overlay {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 10;
            cursor: pointer;
            background: #000;
            display: block;
        }

        .thumb-overlay img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .video-container {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 20;
        }

        .video-container iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .thumbnail-play-button {
            position: absolute;
            z-index: 15;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: rgba(0,0,0,.78);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            padding-left: 4px;
            transition: .2s;
        }

        .thumb-overlay:hover .thumbnail-play-button {
            background: #0ea5e9;
            transform: translate(-50%, -50%) scale(1.08);
        }

        .playing-badge {
            display: none;
            position: absolute;
            z-index: 50;
            top: 12px;
            left: 12px;
            padding: 5px 10px;
            border-radius: 999px;
            background: #0ea5e9;
            color: white;
            font-size: 11px;
            font-weight: 700;
            align-items: center;
            gap: 5px;
        }

        .post-card.is-playing .playing-badge {
            display: flex;
        }

        .next-video-btn {
            position: absolute;
            z-index: 50;
            right: 12px;
            bottom: 12px;
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 50%;
            background: rgba(0,0,0,.75);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .next-video-btn:hover {
            background: #0ea5e9;
        }

        #loading-spinner {
            min-height: 80px;
        }

        #header-user-search-results {
            display: none;
        }

        @media (max-width: 1023px) {
            #lhs-toggle { display: none !important; }
            #lhs-sidebar { display: none !important; }
        }
        @media (min-width: 1024px) {
            #lhs-toggle { display: inline-flex !important; }
        }
    </style>
</head>

<body class="text-gray-900 font-sans antialiased pb-16">

<!-- HEADER -->
<header class="bg-white border-b border-gray-200 sticky top-0 z-50">
    <div class="max-w-6xl mx-auto px-4 py-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <?php if ($is_logged_in && $is_subscribed): ?>
                    <button
                        id="lhs-toggle"
                        class="text-gray-700 hover:text-sky-500 items-center justify-center w-9 h-9 text-xl transition"
                        type="button"
                        aria-label="Toggle menu"
                    >
                        <i class="fa-solid fa-bars"></i>
                    </button>
                <?php endif; ?>

                <h1 class="text-xl font-bold text-sky-500 tracking-wide whitespace-nowrap">
                    <a href='/'>FREETIMEPLAY.COM</a>
                </h1>
            </div>

            <?php if ($is_logged_in): ?>
                <div class="relative flex-1 max-w-md mx-4 hidden md:block">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500 text-sm"></i>
                        <input
                            type="search"
                            id="header-user-search"
                            autocomplete="off"
                            placeholder="Search users..."
                            class="w-full bg-white border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 transition"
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
                    <a href="login.php" class="px-4 py-2 text-sm text-sky-600 border border-sky-500 rounded-lg">
                        Login
                    </a>
                    <a href="register.php" class="px-4 py-2 text-sm text-white bg-sky-500 rounded-lg">
                        Register
                    </a>
                <?php else: ?>
                    <a href="profile.php" class="flex items-center gap-3 hover:opacity-90 transition">
                        <img src="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>" class="w-8 h-8 rounded-full object-cover border border-sky-300 shadow-sm" alt="User Avatar">
                        <span class="hidden sm:inline text-sm font-semibold text-gray-700">
                            Hello, <?= htmlspecialchars($_SESSION['username'] ?? '') ?>
                        </span>
                    </a>
                    <a href="logout.php" class="px-3 py-2 text-sm text-red-600 border border-red-300 rounded-lg hover:bg-red-50 transition">
                        Logout
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_logged_in): ?>
            <div class="relative mt-3 w-full md:hidden">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500 text-sm"></i>
                    <input
                        type="search"
                        id="header-user-search-mobile"
                        autocomplete="off"
                        placeholder="Search users..."
                        class="w-full bg-white border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 transition"
                    >
                </div>
                <div
                    id="header-user-search-results-mobile"
                    class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden z-[70] hidden"
                ></div>
            </div>
        <?php endif; ?>
    </div>
</header>

<div class="max-w-6xl mx-auto min-h-screen flex">
<?php if ($is_logged_in && $is_subscribed): ?>
    <?php if (file_exists('aside.php')) { include 'aside.php'; } ?>

    <main class="flex-1 max-w-xl mx-auto w-full p-2 md:p-6">
        <div id="feed-container" class="space-y-6">
            <?php foreach ($posts as $index => $post): ?>
                <?= renderPost($post, $index) ?>
            <?php endforeach; ?>
        </div>

        <div id="loading-spinner" class="hidden flex flex-col items-center justify-center py-8 text-gray-400">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-sky-500"></i>
            <span class="text-xs mt-2">Loading more live news...</span>
        </div>

        <div id="end-message" class="hidden text-center text-xs text-gray-400 py-8">
            No more live news.
        </div>
    </main>

<?php elseif ($is_logged_in && !$is_subscribed): ?>
    <main class="w-full flex-1 flex items-center justify-center p-4 md:p-8">
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 md:p-8 text-center max-w-4xl w-full mx-auto">
            <div class="w-16 h-16 mx-auto rounded-full bg-sky-100 text-sky-500 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2 class="text-2xl font-bold mt-4 text-gray-900">Dashboard Locked</h2>
            <p class="text-sm text-gray-500 mt-2">Your subscription is inactive. Select a pass option below to unlock your feed.</p>
        </div>
    </main>

<?php else: ?>
    <main class="w-full flex items-center justify-center p-6">
        <div class="text-center">
            <h2 class="text-3xl font-bold">Welcome to FREETIMEPLAY.COM</h2>
            <p class="text-gray-500 mt-2 mb-6">Login or register to view the feed.</p>
            <a href="login.php" class="inline-block px-6 py-2 bg-sky-500 text-white rounded-lg">Login</a>
            <a href="register.php" class="inline-block px-6 py-2 border border-sky-500 text-sky-600 rounded-lg ml-2">Register</a>
        </div>
    </main>
<?php endif; ?>
</div>

<?php if ($is_logged_in && $is_subscribed): ?>
<script>
$(function () {
    let activeCard = null;
    let observer = null;
    let manualSelection = false;
    let offset = <?= count($posts) ?>;
    let loading = false;
    let hasMore = true;

    function syncSidebarForViewport() {
        const $sidebar = $('#lhs-sidebar');
        if (!$sidebar.length) return;
        if (window.innerWidth < 1024) {
            $sidebar.addClass('hidden');
        } else {
            $sidebar.removeClass('hidden');
        }
    }
    syncSidebarForViewport();
    $(window).on('resize', syncSidebarForViewport);

    $('#lhs-toggle').on('click', function () {
        if (window.innerWidth >= 1024) {
            $('#lhs-sidebar').toggleClass('hidden');
        }
    });

    function isVideo($card) {
        return true;
    }

    function getVideoId($card) {
        return String($card.attr('data-video-id') || '').trim();
    }

    function restoreThumbnail($card) {
        if (!$card || !$card.length) return;
        $card.find('.video-container').empty();
        $card.find('.thumb-overlay').css('display', 'block').show();
        $card.removeClass('is-playing');
    }

    function restoreAllThumbnails() {
        $('.post-card').each(function () {
            restoreThumbnail($(this));
        });
    }

    function getPlayerUrl(videoId) {
        let params = ['autoplay=1', 'mute=1', 'playsinline=1', 'rel=0', 'modestbranding=1'];
        return 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?' + params.join('&');
    }

    function playVideo($card, manual = false) {
        if (!$card || !$card.length) return;
        const videoId = getVideoId($card);
        if (!videoId) return;

        if (activeCard && activeCard[0] === $card[0] && $card.find('.video-container iframe').length) {
            return;
        }

        if (manual) {
            manualSelection = true;
        }

        $('.post-card').each(function () {
            const $other = $(this);
            if ($other[0] === $card[0]) return;
            restoreThumbnail($other);
        });

        activeCard = $card;
        const $container = $card.find('.video-container');
        const $thumbnail = $card.find('.thumb-overlay');

        const iframe = $('<iframe>', {
            src: getPlayerUrl(videoId),
            allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen',
            allowfullscreen: true,
            frameborder: '0',
            loading: 'eager',
            title: 'YouTube video player'
        });

        $container.empty().append(iframe);
        $thumbnail.hide();
        $card.addClass('is-playing');
    }

    $(document).on('click', '.thumb-overlay', function (e) {
        e.preventDefault();
        e.stopPropagation();
        playVideo($(this).closest('.post-card'), true);
    });

    $(document).on('click', '.next-video-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $current = $(this).closest('.post-card');
        const $next = $current.nextAll('.post-card').first();
        if (!$next.length) return;
        playVideo($next, true);
        $('html,body').animate({ scrollTop: $next.offset().top - 70 }, 350);
    });

    function getMostVisibleVideo() {
        let best = null;
        let bestValue = 0;

        $('.post-card').each(function () {
            const $card = $(this);
            const rect = this.getBoundingClientRect();
            const vh = window.innerHeight;

            if (rect.bottom <= 0 || rect.top >= vh) return;

            const visibleTop = Math.max(0, rect.top);
            const visibleBottom = Math.min(vh, rect.bottom);
            const visible = Math.max(0, visibleBottom - visibleTop);
            const ratio = visible / Math.max(1, rect.height);

            if (ratio > bestValue) {
                bestValue = ratio;
                best = $card;
            }
        });

        return { card: best, visibility: bestValue };
    }

    function initializeObserver() {
        if (observer) observer.disconnect();

        observer = new IntersectionObserver(function () {
            if (manualSelection) return;
            const result = getMostVisibleVideo();
            if (!result.card || result.visibility < 0.55) return;
            if (!activeCard || activeCard[0] !== result.card[0]) {
                playVideo(result.card, false);
            }
        }, {
            root: null,
            rootMargin: '-10% 0px -10% 0px',
            threshold: [0.30, 0.50, 0.55, 0.70, 0.85]
        });

        $('.post-card').each(function () {
            observer.observe(this);
        });
    }

    function prepareNewVideos() {
        $('.post-card').each(function () {
            const $card = $(this);
            const videoId = getVideoId($card);

            if (videoId && !$card.find('.thumb-overlay .youtube-thumbnail').length) {
                const $overlay = $card.find('.thumb-overlay');
                const $img = $('<img>', {
                    class: 'youtube-thumbnail',
                    src: 'https://i.ytimg.com/vi/' + encodeURIComponent(videoId) + '/hqdefault.jpg',
                    alt: 'YouTube video thumbnail',
                    loading: 'lazy'
                });
                $overlay.prepend($img);
            }

            if (!activeCard || activeCard[0] !== $card[0]) {
                restoreThumbnail($card);
            }
        });
    }

    function loadMorePosts() {
        if (loading || !hasMore) return;
        loading = true;
        $('#loading-spinner').removeClass('hidden');

        $.ajax({
            url: window.location.pathname,
            type: 'GET',
            dataType: 'json',
            cache: false,
            data: {
                action: 'load_more',
                offset: offset
            },
            success: function (response) {
                if (!response || !response.success) {
                    hasMore = false;
                    return;
                }

                if (response.html) {
                    $('#feed-container').append(response.html);
                }

                offset = parseInt(response.next_offset || offset, 10);
                hasMore = !!response.has_more;

                prepareNewVideos();
                initializeObserver();

                if (!hasMore) {
                    $('#end-message').removeClass('hidden');
                }
            },
            error: function () {
                console.error('Unable to load more posts.');
            },
            complete: function () {
                loading = false;
                $('#loading-spinner').addClass('hidden');
            }
        });
    }

    let scrollTimeout = null;
    $(window).on('scroll', function () {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(function () {
            manualSelection = false;
            const result = getMostVisibleVideo();
            if (result.card && result.visibility >= 0.55) {
                playVideo(result.card, false);
            }

            const scrollPosition = window.scrollY + window.innerHeight;
            const documentHeight = document.documentElement.scrollHeight;

            if (scrollPosition >= documentHeight - 700) {
                loadMorePosts();
            }
        }, 120);
    });

    prepareNewVideos();

    const $firstVideo = $('.post-card').first();
    if ($firstVideo.length) {
        playVideo($firstVideo, false);
    }

    initializeObserver();
});
</script>
<?php endif; ?>

</body>
</html>