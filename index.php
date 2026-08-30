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

    /*
    |--------------------------------------------------------------------------
    | Minimum 2 characters
    |--------------------------------------------------------------------------
    */

    if (mb_strlen($query) < 1) {

        echo json_encode([
            'success' => true,
            'users'   => []
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Maximum query length
    |--------------------------------------------------------------------------
    */

    if (mb_strlen($query) > 50) {

        $query = mb_substr($query, 0, 50);

    }


    try {

        /*
        |--------------------------------------------------------------------------
        | Search username and full name
        |--------------------------------------------------------------------------
        |
        | Searches:
        |   username
        |   full_name
        |
        | Excludes current logged-in user.
        |
        */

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


            $like =
                '%' . $query . '%';

            $usernameStart =
                $query . '%';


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


            $like =
                '%' . $query . '%';

            $usernameStart =
                $query . '%';


            $stmt->execute([
                $like,
                $like,
                $query,
                $usernameStart,
                $usernameStart
            ]);

        }


        $users =
            $stmt->fetchAll(PDO::FETCH_ASSOC);


        /*
        |--------------------------------------------------------------------------
        | Return JSON
        |--------------------------------------------------------------------------
        */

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
/*
|--------------------------------------------------------------------------
| SIDEBAR STATS
|--------------------------------------------------------------------------
*/



/*
|--------------------------------------------------------------------------
| 1. TOTAL POSTS
|--------------------------------------------------------------------------
| Counts ALL posts belonging to the logged-in user:
|
|   image
|   video
|   yt_video
|   yt_short
|   and any other media_type
|
*/
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM playplay_posts
    WHERE user_id = ?
");

$stmt->execute([(int)$_SESSION['user_id']]);

$sidebar_stats['posts'] = (int)$stmt->fetchColumn();


/*
|--------------------------------------------------------------------------
| 2. TOTAL UPLOADS
|--------------------------------------------------------------------------
| Counts ONLY files actually uploaded by the user:
|
|   image
|   video
|
| YouTube videos and YouTube Shorts are NOT uploads.
*/
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM playplay_posts
    WHERE user_id = ?
    AND media_type IN ('image', 'video')
");

$stmt->execute([(int)$_SESSION['user_id']]);

$sidebar_stats['uploads'] = (int)$stmt->fetchColumn();

        // 2. Following Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE follower_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['following'] = (int)$stmt->fetchColumn();

        // 3. Followers Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE following_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['followers'] = (int)$stmt->fetchColumn();

        // 4. Fans Count (checking playplay_fans table or playplay_follows depending on implementation)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_fans WHERE creator_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['fans'] = (int)$stmt->fetchColumn();

        // 5. Subscribers Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE creator_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $sidebar_stats['subscribers'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        // Fallback gracefully if tables are structured differently
    }
}

if ($is_logged_in) {
    // Add avatar_url to your existing SELECT query
    $stmt = $pdo->prepare("
        SELECT is_subscribed, avatar_url 
        FROM playplay_users 
        WHERE id = ? 
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Store avatar in session so it's globally available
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
| RENDER ONE POST
|--------------------------------------------------------------------------
*/

function renderPost($post, $index = 0)
{
    global $pdo, $_SESSION;

    $mediaType = $post['media_type'] ?? '';
    $mediaUrl = $post['media_url'] ?? '';
    $postId = $post['id'] ?? 0;
    $userId = $_SESSION['user_id'] ?? 0;

    /*
    |--------------------------------------------------------------------------
    | POST CREATOR ID
    |--------------------------------------------------------------------------
    */

    $creatorId = (int)($post['user_id'] ?? 0);


    /*
    |--------------------------------------------------------------------------
    | Fetch existing comments for this post
    |--------------------------------------------------------------------------
    */

    $commentsStmt = $pdo->prepare("
        SELECT c.*, u.username, u.avatar_url
        FROM playplay_comments c
        JOIN playplay_users u ON c.user_id = u.id
        WHERE c.post_id = ?
        ORDER BY c.created_at DESC
        LIMIT 5
    ");

    $commentsStmt->execute([$postId]);

    $comments = $commentsStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


    /*
    |--------------------------------------------------------------------------
    | Check if the current user already liked this post
    |--------------------------------------------------------------------------
    */

    $hasLiked = false;

    if ($userId && $postId) {

        $check = $pdo->prepare("
            SELECT id
            FROM playplay_likes
            WHERE user_id = ?
            AND post_id = ?
        ");

        $check->execute([
            $userId,
            $postId
        ]);

        $hasLiked =
            $check->rowCount() > 0;

    }


    /*
    |--------------------------------------------------------------------------
    | LINK STATUS AND COUNT
    |--------------------------------------------------------------------------
    */

    $hasLinked = false;

    $linkCount = 0;

    if ($postId) {

        try {

            $linkCountStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM playplay_post_links
                WHERE post_id = ?
            ");

            $linkCountStmt->execute([
                $postId
            ]);

            $linkCount =
                (int)$linkCountStmt->fetchColumn();

        } catch (Exception $e) {

            $linkCount = 0;

        }

    }


    if ($userId && $postId) {

        try {

            $linkCheck = $pdo->prepare("
                SELECT id
                FROM playplay_post_links
                WHERE user_id = ?
                AND post_id = ?
                LIMIT 1
            ");

            $linkCheck->execute([
                $userId,
                $postId
            ]);

            $hasLinked =
                $linkCheck->rowCount() > 0;

        } catch (Exception $e) {

            $hasLinked = false;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | FAN STATUS AND COUNT
    |--------------------------------------------------------------------------
    */

    $hasFan = false;

    $fanCount = 0;

    if ($creatorId) {

        try {

            $fanCountStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM playplay_fans
                WHERE creator_id = ?
            ");

            $fanCountStmt->execute([
                $creatorId
            ]);

            $fanCount =
                (int)$fanCountStmt->fetchColumn();

        } catch (Exception $e) {

            $fanCount = 0;

        }

    }


    if (
        $userId &&
        $creatorId &&
        $userId != $creatorId
    ) {

        try {

            $fanCheck = $pdo->prepare("
                SELECT id
                FROM playplay_fans
                WHERE user_id = ?
                AND creator_id = ?
                LIMIT 1
            ");

            $fanCheck->execute([
                $userId,
                $creatorId
            ]);

            $hasFan =
                $fanCheck->rowCount() > 0;

        } catch (Exception $e) {

            $hasFan = false;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | FOLLOW STATUS
    |--------------------------------------------------------------------------
    */

    $isFollowing = false;

    if (
        $userId &&
        $creatorId &&
        $userId != $creatorId
    ) {

        try {

            $followCheck = $pdo->prepare("
                SELECT id
                FROM playplay_follows
                WHERE follower_id = ?
                AND following_id = ?
                LIMIT 1
            ");

            $followCheck->execute([
                $userId,
                $creatorId
            ]);

            $isFollowing =
                $followCheck->rowCount() > 0;

        } catch (Exception $e) {

            $isFollowing = false;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | SUBSCRIBE STATUS
    |--------------------------------------------------------------------------
    */

    $isSubscribedToCreator = false;

    if (
        $userId &&
        $creatorId &&
        $userId != $creatorId
    ) {

        try {

            $subscribeCheck = $pdo->prepare("
                SELECT id
                FROM playplay_subscriptions
                WHERE subscriber_id = ?
                AND creator_id = ?
                LIMIT 1
            ");

            $subscribeCheck->execute([
                $userId,
                $creatorId
            ]);

            $isSubscribedToCreator =
                $subscribeCheck->rowCount() > 0;

        } catch (Exception $e) {

            $isSubscribedToCreator = false;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | YOUTUBE VIDEO ID
    |--------------------------------------------------------------------------
    */

    $videoId = '';

    if (
        $mediaType === 'yt_video' ||
        $mediaType === 'yt_short'
    ) {

        $videoId = getYouTubeId(
            $mediaUrl,
            $mediaType
        );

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


        <div class="flex items-center justify-between p-3">

            <div class="flex items-center gap-3">

                <?php if (!empty($_SESSION['avatar_url'])): ?>

                    <img
                        src="<?= htmlspecialchars($_SESSION['avatar_url']) ?>"
                        class="w-6 h-6 rounded-full object-cover mt-0.5"
                    >

                <?php else: ?>

                    <div
                        class="w-9 h-9 rounded-full bg-sky-100 text-sky-500 flex items-center justify-center"
                    >
                        <i class="fa-solid fa-user"></i>
                    </div>

                <?php endif; ?>


                <span class="font-semibold text-sm">

                    <?= htmlspecialchars(
                        $post['username'] ?? ''
                    ) ?>

                </span>

            </div>


            <?php if (
                $userId &&
                $creatorId &&
                $userId != $creatorId
            ): ?>

                <div class="flex items-center gap-2">

                    <button
    type="button"
    class="follow-btn text-xs font-semibold px-3 py-1.5 rounded-lg transition bg-sky-500 text-white hover:bg-sky-600"
    data-user-id="<?= (int)$creatorId ?>"
    title="<?= $isFollowing ? 'Unfollow' : 'Follow' ?>"
>
                        <i
                            class="<?= $isFollowing ? 'fa-solid' : 'fa-regular' ?> fa-user"
                        ></i>

                        <span class="follow-label">

                            <?= $isFollowing
                                ? 'FOLLOWING'
                                : 'FOLLOW'
                            ?>

                        </span>

                    </button>


                    <button
    type="button"
    class="subscribe-btn text-xs font-semibold px-3 py-1.5 rounded-lg transition bg-sky-500 text-white hover:bg-sky-600"
    data-user-id="<?= (int)$creatorId ?>"
    title="<?= $isSubscribedToCreator ? 'Unsubscribe' : 'Subscribe' ?>"
>
               

                        <i
                            class="<?= $isSubscribedToCreator ? 'fa-solid' : 'fa-regular' ?> fa-bell"
                        ></i>

                        <span class="subscribe-label">

                            <?= $isSubscribedToCreator
                                ? 'SUBSCRIBED'
                                : 'SUBSCRIBE'
                            ?>

                        </span>

                    </button>

                </div>

            <?php endif; ?>

        </div>


        <?php if ($mediaType === 'image'): ?>

            <div class="w-full bg-black">

                <img
                    src="<?= htmlspecialchars($mediaUrl) ?>"
                    class="w-full max-h-[600px] object-cover"
                    loading="lazy"
                    alt="Post"
                >

            </div>

        <?php elseif ($mediaType === 'video'): ?>

            <div class="w-full bg-black">

                <video
                    class="w-full max-h-[600px] object-contain"
                    controls
                    preload="metadata"
                    playsinline
                >
                    <source
                        src="<?= htmlspecialchars($mediaUrl) ?>"
                    >
                    Your browser does not support video playback.
                </video>

            </div>

        <?php elseif (
            $mediaType === 'yt_video' ||
            $mediaType === 'yt_short'
        ): ?>

            <?php

            $aspectClass =
                ($mediaType === 'yt_short')
                    ? 'pb-[177.77%]'
                    : 'pb-[56.25%]';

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

        <?php endif; ?>


        <div class="p-3">


            <div class="flex items-center gap-4 mb-2 flex-wrap">


                <button
                    type="button"
                    class="like-btn text-2xl transition <?= $hasLiked ? 'text-sky-500' : 'text-gray-700 hover:text-sky-500' ?>"
                    data-post-id="<?= (int)$postId ?>"
                >

                    <i
                        class="<?= $hasLiked ? 'fa-solid' : 'fa-regular' ?> fa-heart"
                    ></i>

                </button>


                <button
                    type="button"
                    class="comment-toggle-btn text-2xl text-gray-700 hover:text-sky-500 transition"
                    title="Toggle Comments"
                >

                    <i class="fa-regular fa-comment"></i>

                </button>


                <button
                    type="button"
                    class="link-btn text-2xl transition <?= $hasLinked ? 'text-sky-500' : 'text-gray-700 hover:text-sky-500' ?>"
                    data-post-id="<?= (int)$postId ?>"
                    title="<?= $hasLinked ? 'Remove Link' : 'Link' ?>"
                >

                    <i
                        class="<?= $hasLinked ? 'fa-solid' : 'fa-solid' ?> fa-link"
                    ></i>

                </button>


                <?php if (
                    $creatorId &&
                    $userId != $creatorId
                ): ?>

                    <button
                        type="button"
                        class="fan-btn text-2xl transition <?= $hasFan ? 'text-pink-500' : 'text-gray-700 hover:text-pink-500' ?>"
                        data-user-id="<?= (int)$creatorId ?>"
                        title="<?= $hasFan ? 'Remove Fan' : 'Become a Fan' ?>"
                    >

                        <i
                            class="<?= $hasFan ? 'fa-solid' : 'fa-regular' ?> fa-star"
                        ></i>

                    </button>

                <?php endif; ?>

            </div>


            <div
                class="flex items-center gap-4 text-sm font-semibold"
            >

                <div>

                    <span class="like-count">

                        <?= (int)(
                            $post['likes_count'] ?? 0
                        ) ?>

                    </span>

                    likes

                </div>


                <div class="text-gray-500">

                    <span class="link-count">

                        <?= (int)$linkCount ?>

                    </span>

                    links

                </div>


                <div class="text-gray-500">

                    <span class="fan-count">

                        <?= (int)$fanCount ?>

                    </span>

                    fans

                </div>

            </div>


            <?php if (!empty($post['caption'])): ?>

                <p class="text-sm mt-1">

                    <span
                        class="font-semibold text-sky-600 mr-1"
                    >

                        <?= htmlspecialchars(
                            $post['username'] ?? ''
                        ) ?>

                    </span>

                    <?= htmlspecialchars(
                        $post['caption']
                    ) ?>

                </p>

            <?php endif; ?>


            <div
                class="comments-section mt-4 pt-3 border-t border-gray-100 hidden"
            >

                <div
                    class="comments-list space-y-3 max-h-48 overflow-y-auto pr-1"
                >

                    <?php if (empty($comments)): ?>

                        <p
                            class="text-xs text-gray-400 no-comments-msg"
                        >

                            No comments yet. Be the first!

                        </p>

                    <?php else: ?>

                        <?php foreach (
                            $comments as $comment
                        ): ?>

                            <div
                                class="flex items-start gap-2 text-xs group comment-item"
                                data-comment-id="<?= (int)$comment['id'] ?>"
                            >

                                <img
                                    src="<?= htmlspecialchars(
                                        $comment['avatar_url']
                                        ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80'
                                    ) ?>"
                                    class="w-6 h-6 rounded-full object-cover mt-0.5"
                                >


                                <div
                                    class="bg-gray-50 rounded-lg p-2 flex-1 border border-gray-100 relative"
                                >

                                    <div
                                        class="flex justify-between items-center"
                                    >

                                        <span
                                            class="font-semibold text-sky-600"
                                        >

                                            <?= htmlspecialchars(
                                                $comment['username']
                                            ) ?>

                                        </span>


                                        <?php if (
                                            (int)$comment['user_id']
                                            ===
                                            (int)$userId
                                        ): ?>

                                            <div
                                                class="flex items-center gap-2 opacity-80 hover:opacity-100"
                                            >

                                                <button
                                                    type="button"
                                                    class="edit-comment-btn text-gray-400 hover:text-sky-600 transition"
                                                    title="Edit"
                                                >

                                                    <i
                                                        class="fa-solid fa-pen-to-square text-[11px]"
                                                    ></i>

                                                </button>


                                                <button
                                                    type="button"
                                                    class="delete-comment-btn text-gray-400 hover:text-red-500 transition"
                                                    title="Delete"
                                                >

                                                    <i
                                                        class="fa-solid fa-trash text-[11px]"
                                                    ></i>

                                                </button>

                                            </div>

                                        <?php endif; ?>

                                    </div>


                                    <p
                                        class="text-gray-700 mt-1 comment-text-content"
                                    >

                                        <?= htmlspecialchars(
                                            $comment['comment_text']
                                        ) ?>

                                    </p>


                                    <div
                                        class="edit-form-container hidden mt-2"
                                    >

                                        <input
                                            type="text"
                                            value="<?= htmlspecialchars($comment['comment_text']) ?>"
                                            class="edit-input w-full text-xs px-2 py-1 border border-gray-300 rounded focus:outline-none focus:border-sky-500"
                                        >


                                        <div
                                            class="flex gap-1 mt-1 justify-end"
                                        >

                                            <button
                                                type="button"
                                                class="cancel-edit-btn text-[10px] px-2 py-0.5 bg-gray-200 text-gray-700 rounded hover:bg-gray-300"
                                            >

                                                Cancel

                                            </button>


                                            <button
                                                type="button"
                                                class="save-edit-btn text-[10px] px-2 py-0.5 bg-sky-500 text-white rounded hover:bg-sky-600"
                                            >

                                                Save

                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>


                <form
                    class="add-comment-form mt-3 flex gap-2"
                >

                    <input
                        type="text"
                        name="comment_text"
                        placeholder="Write a comment..."
                        required
                        class="flex-1 text-xs px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-sky-500"
                    >


                    <button
                        type="submit"
                        class="bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition"
                    >

                        Post

                    </button>

                </form>

            </div>

        </div>

    </article>

    <?php

    return ob_get_clean();
}
/*
|--------------------------------------------------------------------------
| AJAX LOAD MORE
|--------------------------------------------------------------------------
|
| index.php itself now loads additional posts.
|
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


    /*
    |--------------------------------------------------------------------------
    | Fetch one extra row to determine has_more
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            p.*,
            u.username,
            u.avatar_url
        FROM playplay_posts p
        JOIN playplay_users u
            ON p.user_id = u.id
        ORDER BY p.created_at DESC, p.id DESC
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


    $morePosts =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    $hasMore =
        count($morePosts) > $limit;


    if ($hasMore) {

        array_pop($morePosts);

    }


    $html = '';

    foreach (
        $morePosts as $i => $post
    ) {

        /*
        |--------------------------------------------------------------------------
        | Index is deliberately high so lazy thumbnails remain lazy.
        |--------------------------------------------------------------------------
        */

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
        'next_offset' =>
            $offset + count($morePosts)
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| INITIAL POSTS
|--------------------------------------------------------------------------
*/

$posts = [];

if (
    $is_logged_in &&
    $is_subscribed
) {

    $initialLimit = 5;


    $stmt = $pdo->prepare("
        SELECT
            p.*,
            u.username,
            u.avatar_url
        FROM playplay_posts p
        JOIN playplay_users u
            ON p.user_id = u.id
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT :limit
    ");


    $stmt->bindValue(
        ':limit',
        $initialLimit,
        PDO::PARAM_INT
    );

    $stmt->execute();


    $posts =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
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
        WILLIAM SOFTWARE SOLUTIONS : NEW SOFTWARE PRODUCT : FREETIMEPLAY.COM - Dashboard : DESIGNED AND DEVELOPED BY RAVINDAR REDDY YAMPALLA, FOUNDER AND CEO, WILLIAM SOFTWARE SOLUTIONS [ WILL BE ESTABLISHED AFTER 5-10 YEARS ]
    </title>


    <script src="https://cdn.tailwindcss.com"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >


    <style>
    
    /* ================================================================
   ADD THIS CSS INSIDE YOUR EXISTING <style> SECTION
   ================================================================ */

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

.relationship-btn .relationship-count {
    font-size: 11px;
    color: #9ca3af;
    font-weight: 600;
}

.relationship-btn.is-active {
    font-weight: 700;
}

.relationship-btn:disabled {
    opacity: .55;
    cursor: wait;
}

@media (max-width: 640px) {
    .relationship-btn {
        font-size: 12px;
        gap: 4px;
        padding-left: 5px;
        padding-right: 5px;
    }
}


        * {
            box-sizing: border-box;
        }


        body {
            background: #f9fafb;
        }


        /*
        |--------------------------------------------------------------------------
        | VIDEO WRAPPER
        |--------------------------------------------------------------------------
        */

        .video-wrapper {
            position: relative;
            width: 100%;
            overflow: hidden;
            background: #000;
        }


        /*
        |--------------------------------------------------------------------------
        | THUMBNAIL
        |--------------------------------------------------------------------------
        */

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


        /*
        |--------------------------------------------------------------------------
        | VIDEO CONTAINER
        |--------------------------------------------------------------------------
        */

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


        /*
        |--------------------------------------------------------------------------
        | PLAY BUTTON
        |--------------------------------------------------------------------------
        */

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


        .thumb-overlay:hover
        .thumbnail-play-button {
            background: #0ea5e9;
            transform:
                translate(-50%, -50%)
                scale(1.08);
        }


        /*
        |--------------------------------------------------------------------------
        | PLAYING BADGE
        |--------------------------------------------------------------------------
        */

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


        .post-card.is-playing
        .playing-badge {
            display: flex;
        }


        /*
        |--------------------------------------------------------------------------
        | NEXT BUTTON
        |--------------------------------------------------------------------------
        */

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


        /*
        |--------------------------------------------------------------------------
        | LOADER
        |--------------------------------------------------------------------------
        */

        #loading-spinner {
            min-height: 80px;
        }


        @media (max-width: 768px) {

            .thumbnail-play-button {
                width: 58px;
                height: 58px;
                font-size: 22px;
            }

        }


        /* Header user search results popup styling */
        .user-search-results-box {
            display: none;
        }

    </style>

</head>


<body
    class="text-gray-900 font-sans antialiased pb-16"
>


<header
    class="bg-white border-b border-gray-200 sticky top-0 z-50"
>

    <div class="max-w-6xl mx-auto px-4 py-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">

                <?php if (
                    $is_logged_in &&
                    $is_subscribed
                ): ?>

                    <button
                        id="lhs-toggle"
                        class="text-gray-700 hover:text-sky-500 inline-flex items-center justify-center w-9 h-9 text-xl transition"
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
                <div class="hidden lg:block relative flex-1 max-w-md mx-4">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500 text-sm"></i>
                        <input
                            type="search"
                            class="user-search-input w-full bg-white border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 transition"
                            autocomplete="off"
                            placeholder="Search users..."
                        >
                    </div>
                    <div
                        class="user-search-results-box absolute left-0 right-0 top-full mt-2 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden z-[70]"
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

                    <a href="profile.php" class="flex items-center hover:opacity-90 transition" title="View Profile">
                        <img src="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>" class="w-9 h-9 rounded-full object-cover border border-sky-300 shadow-sm" alt="User Avatar">
                    </a>

                    <a
                        href="logout.php"
                        class="w-9 h-9 flex items-center justify-center text-red-600 border border-red-300 rounded-lg hover:bg-red-50 transition"
                        title="Logout"
                    >
                        <i class="fa-solid fa-power-off text-sm"></i>
                    </a>

                <?php endif; ?>

            </div>
        </div>

        <?php if ($is_logged_in): ?>
            <div class="block lg:hidden relative mt-3 w-full">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-500 text-sm"></i>
                    <input
                        type="search"
                        class="user-search-input w-full bg-white border border-sky-200 rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 transition"
                        autocomplete="off"
                        placeholder="Search users..."
                    >
                </div>
                <div
                    class="user-search-results-box absolute left-0 right-0 top-full mt-2 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden z-[70]"
                ></div>
            </div>
        <?php endif; ?>
    </div>

</header>


<div
    class="max-w-6xl mx-auto min-h-screen flex"
>


<?php if (
    $is_logged_in &&
    $is_subscribed
): ?>


    <?php if (
    $is_logged_in &&
    $is_subscribed
): ?>

    <?php include 'aside.php'; ?>

<?php endif; ?>
    <main
        class="flex-1 max-w-xl mx-auto w-full p-2 md:p-6"
    >
     

        <div
            id="feed-container"
            class="space-y-6"
        >

            <?php foreach (
                $posts as $index => $post
            ): ?>

                <?= renderPost(
                    $post,
                    $index
                ) ?>

            <?php endforeach; ?>

        </div>


        <div
            id="loading-spinner"
            class="hidden flex flex-col items-center justify-center py-8 text-gray-400"
        >

            <i
                class="fa-solid fa-spinner fa-spin text-2xl text-sky-500"
            ></i>

            <span class="text-xs mt-2">
                Loading more videos...
            </span>

        </div>


        <div
            id="end-message"
            class="hidden text-center text-xs text-gray-400 py-8"
        >
            No more posts.
        </div>

    </main>

<?php elseif (
    $is_logged_in &&
    !$is_subscribed
): ?>


    <main
        class="w-full flex-1 flex items-center justify-center p-4 md:p-8"
    >

        <div
            class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 md:p-8 text-center max-w-4xl w-full mx-auto"
        >

            <div
                class="w-16 h-16 mx-auto rounded-full bg-sky-100 text-sky-500 flex items-center justify-center text-2xl"
            >
                <i class="fa-solid fa-lock"></i>
            </div>


            <h2 class="text-2xl font-bold mt-4 text-gray-900">
                Dashboard Locked
            </h2>


            <p class="text-sm text-gray-500 mt-2">
                Your subscription is inactive. Select a pass option below to unlock your feed statically and instantly.
            </p>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-left mt-8">
    
    <div class="border border-gray-200 rounded-xl p-5 hover:border-sky-500 transition flex flex-col justify-between bg-white shadow-sm">
        <div>
            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Starter</span>
            <div class="text-3xl font-bold my-2 text-gray-900">₹1</div>
            <p class="text-xs text-gray-400 mb-4">Valid for 24 Hours</p>
        </div>
       <form action="verify_payment.php" method="POST">
    <input type="hidden" name="plan" value="1_day">
    <button type="submit" class="w-full bg-sky-500 hover:bg-sky-600 text-white font-semibold py-2.5 rounded-lg text-sm transition shadow-sm">
        Buy 1 Day Pass
    </button>
</form>
    </div>

    <div class="border-2 border-sky-500 bg-sky-50/10 rounded-xl p-5 relative flex flex-col justify-between shadow-sm">
        <span class="absolute -top-3 right-4 bg-sky-500 text-white text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow-sm">Popular</span>
        <div>
            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Standard</span>
            <div class="text-3xl font-bold my-2 text-gray-900">₹30</div>
            <p class="text-xs text-gray-400 mb-4">Valid for 30 Days</p>
        </div>
        <form action="verify_payment.php" method="POST">
            <input type="hidden" name="plan" value="1_month">
            <button type="submit" class="w-full bg-sky-500 hover:bg-sky-600 text-white font-semibold py-2.5 rounded-lg text-sm transition shadow-sm">
                Buy 30 Days Pass
            </button>
        </form>
    </div>

    <div class="border border-gray-200 rounded-xl p-5 hover:border-sky-500 transition flex flex-col justify-between bg-white shadow-sm">
        <div>
            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Annual</span>
            <div class="text-3xl font-bold my-2 text-gray-900">₹365</div>
            <p class="text-xs text-gray-400 mb-4">Valid for 365 Days</p>
        </div>
        <form action="verify_payment.php" method="POST">
            <input type="hidden" name="plan" value="1_year">
            <button type="submit" class="w-full bg-sky-500 hover:bg-sky-600 text-white font-semibold py-2.5 rounded-lg text-sm transition shadow-sm">
                Buy 365 Days Pass
            </button>
        </form>
    </div>

</div>

        </div>

    </main>

<?php else: ?>


    <main
        class="w-full flex items-center justify-center p-6"
    >

        <div class="text-center">

            <h2 class="text-3xl font-bold">
                Welcome to FREETIMEPLAY.COM
            </h2>


            <p class="text-gray-500 mt-2 mb-6">
                Login or register to view the feed.
            </p>


            <a
                href="login.php"
                class="inline-block px-6 py-2 bg-sky-500 text-white rounded-lg"
            >
                Login
            </a>


            <a
                href="register.php"
                class="inline-block px-6 py-2 border border-sky-500 text-sky-600 rounded-lg ml-2"
            >
                Register
            </a>

        </div>

    </main>


<?php endif; ?>

</div>


<?php if (
    $is_logged_in &&
    $is_subscribed
): ?>

<script>

$(function () {

    /*
    |--------------------------------------------------------------------------
    | STATE
    |--------------------------------------------------------------------------
    */

    let activeCard = null;

    let observer = null;

    let manualSelection = false;

    let offset =
        <?= count($posts) ?>;

    let loading = false;

    let hasMore = true;


    /*
    |--------------------------------------------------------------------------
    | INITIAL SIDEBAR SETUP (Hidden by default on mobile load)
    |--------------------------------------------------------------------------
    */
    function initSidebarState() {
        const $sidebar = $('#lhs-sidebar');
        if ($sidebar.length) {
            if (window.innerWidth < 1024) {
                $sidebar.addClass('hidden');
            }
        }
    }
    initSidebarState();

    $('#lhs-toggle').on('click', function () {
        const $sidebar = $('#lhs-sidebar');
        if ($sidebar.length) {
            $sidebar.toggleClass('hidden');
        }
    });


    /*
    |--------------------------------------------------------------------------
    | HEADER USER SEARCH
    |--------------------------------------------------------------------------
    */

    let headerUserSearchTimer = null;
    let headerUserSearchRequest = null;

    function escapeSearchHtml(value) {
        return $('<div>').text(value || '').html();
    }

    function renderHeaderUserResults($resultsBox, users) {
        if (!users || !users.length) {
            $resultsBox.html(
                '<div class="px-4 py-3 text-sm text-gray-400">No users found.</div>'
            ).show();
            return;
        }

        let html = '';

        users.forEach(function (user) {
            const username = escapeSearchHtml(user.username);
            const fullName = escapeSearchHtml(user.full_name || '');
            const avatar = escapeSearchHtml(user.avatar_url || '');
            const profileUrl = 'profile.php?id=' + encodeURIComponent(user.id);

            html +=
                '<a href="' + profileUrl + '" class="flex items-center gap-3 px-4 py-3 hover:bg-sky-50 transition border-b border-gray-100 last:border-b-0">' +
                    (avatar
                        ? '<img src="' + avatar + '" class="w-9 h-9 rounded-full object-cover border border-sky-100" alt="">'
                        : '<div class="w-9 h-9 rounded-full bg-sky-100 text-sky-500 flex items-center justify-center"><i class="fa-solid fa-user"></i></div>'
                    ) +
                    '<div class="min-w-0">' +
                        '<div class="text-sm font-semibold text-gray-800 truncate">@' + username + '</div>' +
                        (fullName
                            ? '<div class="text-xs text-gray-500 truncate">' + fullName + '</div>'
                            : ''
                        ) +
                    '</div>' +
                '</a>';
        });

        $resultsBox.html(html).show();
    }

    $(document).on('input', '.user-search-input', function () {
        const $input = $(this);
        const query = $input.val().trim();
        const $resultsBox = $input.closest('div.relative').siblings('.user-search-results-box');

        clearTimeout(headerUserSearchTimer);

        if (headerUserSearchRequest) {
            headerUserSearchRequest.abort();
        }

        if (!query) {
            $('.user-search-results-box').hide().empty();
            return;
        }

        headerUserSearchTimer = setTimeout(function () {
            headerUserSearchRequest = $.ajax({
                url: window.location.pathname,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'search_users',
                    q: query
                },
                success: function (response) {
                    if (response && response.success) {
                        renderHeaderUserResults($resultsBox, response.users || []);
                    }
                },
                error: function (xhr, status) {
                    if (status !== 'abort') {
                        $resultsBox.hide().empty();
                    }
                }
            });
        }, 250);
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.user-search-input, .user-search-results-box').length) {
            $('.user-search-results-box').hide();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | IS VIDEO
    |--------------------------------------------------------------------------
    */

    function isVideo($card) {

        const type =
            String(
                $card.attr(
                    'data-media-type'
                ) || ''
            );


        return (
            type === 'yt_video' ||
            type === 'yt_short'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | GET VIDEO ID
    |--------------------------------------------------------------------------
    */

    function getVideoId($card) {

        return String(
            $card.attr(
                'data-video-id'
            ) || ''
        ).trim();

    }


    /*
    |--------------------------------------------------------------------------
    | RESTORE THUMBNAIL
    |--------------------------------------------------------------------------
    |
    | This function NEVER removes the thumbnail.
    |
    */

    function restoreThumbnail($card) {

        if (!$card || !$card.length) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Remove only iframe
        |--------------------------------------------------------------------------
        */

        $card
            .find('.video-container')
            .empty();


        /*
        |--------------------------------------------------------------------------
        | Show thumbnail
        |--------------------------------------------------------------------------
        */

        $card
            .find('.thumb-overlay')
            .css('display', 'block')
            .show();


        /*
        |--------------------------------------------------------------------------
        | Remove playing state
        |--------------------------------------------------------------------------
        */

        $card.removeClass(
            'is-playing'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | RESTORE ALL
    |--------------------------------------------------------------------------
    */

    function restoreAllThumbnails() {

        $('.post-card').each(
            function () {

                const $card =
                    $(this);


                if (isVideo($card)) {

                    restoreThumbnail(
                        $card
                    );

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | YOUTUBE URL
    |--------------------------------------------------------------------------
    */

    function getPlayerUrl(
        videoId,
        type
    ) {

        let params = [
            'autoplay=1',
            'mute=0',
            'playsinline=1',
            'rel=0',
            'modestbranding=1'
        ];


        if (type === 'yt_short') {

            params.push(
                'loop=1'
            );

            params.push(
                'playlist=' +
                encodeURIComponent(
                    videoId
                )
            );

        }


        return (
            'https://www.youtube.com/embed/' +
            encodeURIComponent(
                videoId
            ) +
            '?' +
            params.join('&')
        );

    }


    /*
    |--------------------------------------------------------------------------
    | PLAY ONE VIDEO
    |--------------------------------------------------------------------------
    */

    function playVideo(
        $card,
        manual = false
    ) {

        if (
            !$card ||
            !$card.length ||
            !isVideo($card)
        ) {
            return;
        }


        const videoId =
            getVideoId($card);


        if (!videoId) {
            return;
        }


        const type =
            String(
                $card.attr(
                    'data-media-type'
                )
            );


        /*
        |--------------------------------------------------------------------------
        | Already current
        |--------------------------------------------------------------------------
        */

        if (
            activeCard &&
            activeCard[0] ===
            $card[0] &&
            $card.find(
                '.video-container iframe'
            ).length
        ) {

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | Manual selection
        |--------------------------------------------------------------------------
        */

        if (manual) {

            manualSelection = true;

        }


        /*
        |--------------------------------------------------------------------------
        | REMOVE IFRAME FROM EVERY OTHER VIDEO
        |--------------------------------------------------------------------------
        |
        | Their thumbnails are restored.
        |
        |--------------------------------------------------------------------------
        */

        $('.post-card').each(
            function () {

                const $other =
                    $(this);


                if (
                    $other[0] ===
                    $card[0]
                ) {
                    return;
                }


                if (
                    isVideo(
                        $other
                    )
                ) {

                    restoreThumbnail(
                        $other
                    );

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | ACTIVE CARD
        |--------------------------------------------------------------------------
        */

        activeCard =
            $card;


        const $container =
            $card.find(
                '.video-container'
            );


        const $thumbnail =
            $card.find(
                '.thumb-overlay'
            );


        /*
        |--------------------------------------------------------------------------
        | CREATE IFRAME
        |--------------------------------------------------------------------------
        */

        const iframe =
            $('<iframe>', {

                src:
                    getPlayerUrl(
                        videoId,
                        type
                    ),

                allow:
                    'autoplay; encrypted-media; picture-in-picture; fullscreen',

                allowfullscreen:
                    true,

                frameborder:
                    '0',

                loading:
                    'eager',

                title:
                    'YouTube video player'

            });


        /*
        |--------------------------------------------------------------------------
        | CURRENT ONLY
        |--------------------------------------------------------------------------
        */

        $container
            .empty()
            .append(iframe);


        /*
        |--------------------------------------------------------------------------
        | CURRENT THUMBNAIL HIDDEN
        |--------------------------------------------------------------------------
        */

        $thumbnail.hide();


        /*
        |--------------------------------------------------------------------------
        | PLAYING
        |--------------------------------------------------------------------------
        */

        $card.addClass(
            'is-playing'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | THUMBNAIL CLICK & WRAPPER CLICK INTERACTION
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '.thumb-overlay, .video-wrapper',
        function (e) {
            if ($(e.target).closest('.next-video-btn').length || $(e.target).closest('iframe').length) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const $card =
                $(this).closest(
                    '.post-card'
                );


            playVideo(
                $card,
                true
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | NEXT VIDEO
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '.next-video-btn',
        function (e) {

            e.preventDefault();

            e.stopPropagation();


            const $current =
                $(this).closest(
                    '.post-card'
                );


            const $next =
                $current
                    .nextAll(
                        '.post-card'
                    )
                    .filter(
                        function () {

                            return isVideo(
                                $(this)
                            );

                        }
                    )
                    .first();


            if (!$next.length) {

                return;

            }


            playVideo(
                $next,
                true
            );


            $('html,body').animate({

                scrollTop:
                    $next.offset().top - 70

            }, 350);

        }
    );


    /*
    |--------------------------------------------------------------------------
    | MOST VISIBLE VIDEO
    |--------------------------------------------------------------------------
    */

    function getMostVisibleVideo() {

        let best = null;

        let bestValue = 0;


        $('.post-card').each(
            function () {

                const $card =
                    $(this);


                if (!isVideo($card)) {
                    return;
                }


                const rect =
                    this.getBoundingClientRect();


                const vh =
                    window.innerHeight;


                if (
                    rect.bottom <= 0 ||
                    rect.top >= vh
                ) {

                    return;

                }


                const visibleTop =
                    Math.max(
                        0,
                        rect.top
                    );


                const visibleBottom =
                    Math.min(
                        vh,
                        rect.bottom
                    );


                const visible =
                    Math.max(
                        0,
                        visibleBottom -
                        visibleTop
                    );


                const ratio =
                    visible /
                    Math.max(
                        1,
                        rect.height
                    );


                if (
                    ratio > bestValue
                ) {

                    bestValue =
                        ratio;

                    best =
                        $card;

                }

            }
        );


        return {
            card: best,
            visibility: bestValue
        };

    }


    /*
    |--------------------------------------------------------------------------
    | OBSERVER
    |--------------------------------------------------------------------------
    */

    function initializeObserver() {

        if (observer) {

            observer.disconnect();

        }


        observer =
            new IntersectionObserver(
                function () {

                    if (
                        manualSelection
                    ) {

                        return;

                    }


                    const result =
                        getMostVisibleVideo();


                    if (
                        !result.card ||
                        result.visibility < 0.55
                    ) {

                        return;

                    }


                    if (
                        !activeCard ||
                        activeCard[0] !==
                        result.card[0]
                    ) {

                        playVideo(
                            result.card,
                            false
                        );

                    }

                },
                {
                    root: null,

                    rootMargin:
                        '-10% 0px -10% 0px',

                    threshold: [
                        0.30,
                        0.50,
                        0.55,
                        0.70,
                        0.85
                    ]
                }
            );


        /*
        |--------------------------------------------------------------------------
        | OBSERVE EVERY VIDEO INCLUDING NEWLY LOADED VIDEOS
        |--------------------------------------------------------------------------
        */

        $('.post-card').each(
            function () {

                if (
                    isVideo(
                        $(this)
                    )
                ) {

                    observer.observe(
                        this
                    );

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | GUARANTEE THUMBNAILS FOR NEW POSTS
    |--------------------------------------------------------------------------
    |
    | This is especially important after loading posts 6-10,
    | 11-15, 16-20, etc.
    |
    |--------------------------------------------------------------------------
    */

    function prepareNewVideos() {

        $('.post-card').each(
            function () {

                const $card =
                    $(this);


                if (!isVideo($card)) {
                    return;
                }


                const videoId =
                    getVideoId($card);


                /*
                |--------------------------------------------------------------------------
                | If thumbnail does not exist, create it.
                |--------------------------------------------------------------------------
                */

                if (
                    videoId &&
                    !$card.find(
                        '.thumb-overlay .youtube-thumbnail'
                    ).length
                ) {

                    const $overlay =
                        $card.find(
                            '.thumb-overlay'
                        );


                    const $img =
                        $('<img>', {

                            class:
                                'youtube-thumbnail',

                            src:
                                'https://i.ytimg.com/vi/' +
                                encodeURIComponent(
                                    videoId
                                ) +
                                '/hqdefault.jpg',

                            alt:
                                'YouTube video thumbnail',

                            loading:
                                'lazy'

                        });


                    $overlay
                        .prepend(
                            $img
                        );

                }


                /*
                |--------------------------------------------------------------------------
                | Every newly loaded video starts as thumbnail.
                |--------------------------------------------------------------------------
                */

                if (
                    !activeCard ||
                    activeCard[0] !==
                    $card[0]
                ) {

                    restoreThumbnail(
                        $card
                    );

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | LOAD MORE
    |--------------------------------------------------------------------------
    */

    function loadMorePosts() {

        if (
            loading ||
            !hasMore
        ) {

            return;

        }


        loading = true;


        $('#loading-spinner')
            .removeClass(
                'hidden'
            );


        $.ajax({

            url:
                'index.php',

            type:
                'GET',

            dataType:
                'json',

            cache:
                false,

            data: {

                action:
                    'load_more',

                offset:
                    offset

            },

            success:
                function (response) {

                    if (
                        !response ||
                        !response.success
                    ) {

                        hasMore =
                            false;

                        return;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | APPEND HTML
                    |--------------------------------------------------------------------------
                    */

                    if (
                        response.html
                    ) {

                        $('#feed-container')
                            .append(
                                response.html
                            );

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE OFFSET
                    |--------------------------------------------------------------------------
                    */

                    offset =
                        parseInt(
                            response.next_offset ||
                            offset,
                            10
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | HAS MORE
                    |--------------------------------------------------------------------------
                    */

                    hasMore =
                        !!response.has_more;


                    /*
                    |--------------------------------------------------------------------------
                    | CRITICAL:
                    |
                    | Prepare thumbnails BEFORE observer.
                    |--------------------------------------------------------------------------
                    */

                    prepareNewVideos();


                    /*
                    |--------------------------------------------------------------------------
                    | Reconnect observer so newly loaded
                    | videos participate in automatic playback.
                    |--------------------------------------------------------------------------
                    */

                    initializeObserver();


                    if (!hasMore) {

                        $('#end-message')
                            .removeClass(
                                'hidden'
                            );

                    }

                },

            error:
                function () {

                    console.error(
                        'Unable to load more posts.'
                    );

                },

            complete:
                function () {

                    loading =
                        false;


                    $('#loading-spinner')
                        .addClass(
                            'hidden'
                        );

                }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | INFINITE SCROLL
    |--------------------------------------------------------------------------
    */

    let scrollTimeout = null;


    $(window).on(
        'scroll',
        function () {

            clearTimeout(
                scrollTimeout
            );


            scrollTimeout =
                setTimeout(
                    function () {

                        /*
                        |--------------------------------------------------------------------------
                        | Automatic video switching
                        |--------------------------------------------------------------------------
                        */

                        manualSelection =
                            false;


                        const result =
                            getMostVisibleVideo();


                        if (
                            result.card &&
                            result.visibility >= 0.55
                        ) {

                            playVideo(
                                result.card,
                                false
                            );

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | LOAD MORE BEFORE BOTTOM
                        |--------------------------------------------------------------------------
                        |
                        | 700px before bottom means the next 5
                        | are already ready before the user reaches
                        | the end of the current batch.
                        |
                        |--------------------------------------------------------------------------
                        */

                        const scrollPosition =
                            window.scrollY +
                            window.innerHeight;


                        const documentHeight =
                            document.documentElement
                                .scrollHeight;


                        if (
                            scrollPosition >=
                            documentHeight - 700
                        ) {

                            loadMorePosts();

                        }

                    },
                    120
                );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | INITIALIZE ALL EXISTING THUMBNAILS
    |--------------------------------------------------------------------------
    */

    prepareNewVideos();


    /*
    |--------------------------------------------------------------------------
    | FIRST VIDEO ONLY
    |--------------------------------------------------------------------------
    */

    const $firstVideo =
        $('.post-card')
            .filter(
                function () {

                    return isVideo(
                        $(this)
                    );

                }
            )
            .first();


    if ($firstVideo.length) {

        playVideo(
            $firstVideo,
            false
        );

    }


    /*
    |--------------------------------------------------------------------------
    | OBSERVER
    |--------------------------------------------------------------------------
    */

    initializeObserver();


    /*
    |--------------------------------------------------------------------------
    | VISIBILITY CHANGE
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'visibilitychange',
        function () {

            if (
                document.hidden
            ) {

                /*
                |--------------------------------------------------------------------------
                | Stop iframe and restore every thumbnail.
                |--------------------------------------------------------------------------
                */

                restoreAllThumbnails();

                activeCard =
                    null;

            } else {

                manualSelection =
                    false;


                setTimeout(
                    function () {

                        const result =
                            getMostVisibleVideo();


                        if (
                            result.card &&
                            result.visibility >= 0.55
                        ) {

                            playVideo(
                                result.card,
                                false
                            );

                        }

                    },
                    250
                );

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | RESIZE
    |--------------------------------------------------------------------------
    */

    $(window).on(
        'resize',
        function () {

            if (
                manualSelection
            ) {

                return;

            }


            const result =
                getMostVisibleVideo();


            if (
                result.card &&
                result.visibility >= 0.55
            ) {

                playVideo(
                    result.card,
                    false
                );

            }

        }
    );

});




/*
    |--------------------------------------------------------------------------
    | LIKE BUTTON LOGIC
    |--------------------------------------------------------------------------
    */
    $(document).on('click', '.like-btn', function() {
        const $btn = $(this);
        const postId = $btn.data('post-id');
        const $icon = $btn.find('i');
        const $countSpan = $btn.closest('.p-3').find('.like-count');

        if ($btn.data('loading')) return;
        $btn.data('loading', true);

        $.ajax({
            url: 'toggle_like.php',
            type: 'POST',
            dataType: 'json',
            data: { post_id: postId },
            success: function(response) {
                if (response.success) {
                    $countSpan.text(response.likes_count);
                    if (response.liked) {
                        $icon.removeClass('fa-regular').addClass('fa-solid');
                        $btn.removeClass('text-gray-700').addClass('text-sky-500');
                    } else {
                        $icon.removeClass('fa-solid').addClass('fa-regular');
                        $btn.removeClass('text-sky-500').addClass('text-gray-700');
                    }
                }
            },
            complete: function() {
                $btn.data('loading', false);
            }
        });
    });


/*
    |--------------------------------------------------------------------------
    | COMMENTS TOGGLE & SUBMISSION
    |--------------------------------------------------------------------------
    */
   /*
    |--------------------------------------------------------------------------
    | COMMENTS TOGGLE & SUBMISSION
    |--------------------------------------------------------------------------
    */
    $(document).on('click', '.comment-toggle-btn', function() {
        const $card = $(this).closest('.post-card');
        $card.find('.comments-section').toggleClass('hidden');
    });

    $(document).on('submit', '.add-comment-form', function(e) {
        e.preventDefault();
        const $form = $(this);
        const $card = $form.closest('.post-card');
        const postId = $card.attr('data-post-id');
        const $input = $form.find('input[name="comment_text"]');
        const commentText = $input.val().trim();
        const $commentsList = $card.find('.comments-list');

        if (!commentText || !postId) return;

        $.ajax({
            url: './add_comment.php',
            type: 'POST',
            dataType: 'json',
            data: {
                post_id: postId,
                comment_text: commentText
            },
            // Inside the add-comment-form submit success block:
success: function(response) {
            if (response.success) {
                $card.find('.no-comments-msg').remove();
                
                // Directly read the avatar from the server response
                const userAvatar = response.comment.avatar_url;
                
                const newCommentHtml = `
                    <div class="flex items-start gap-2 text-xs group comment-item" data-comment-id="${response.comment.id}">
                        <img src="${userAvatar}" class="w-6 h-6 rounded-full object-cover mt-0.5">
                        <div class="bg-gray-50 rounded-lg p-2 flex-1 border border-gray-100 relative">
                            <div class="flex justify-between items-center">
                                <span class="font-semibold text-sky-600">${response.comment.username}</span>
                                <div class="flex items-center gap-2 opacity-80 hover:opacity-100">
                                    <button type="button" class="edit-comment-btn text-gray-400 hover:text-sky-600 transition" title="Edit"><i class="fa-solid fa-pen-to-square text-[11px]"></i></button>
                                    <button type="button" class="delete-comment-btn text-gray-400 hover:text-red-500 transition" title="Delete"><i class="fa-solid fa-trash text-[11px]"></i></button>
                                </div>
                            </div>
                            <p class="text-gray-700 mt-1 comment-text-content">${response.comment.comment_text}</p>
                            <div class="edit-form-container hidden mt-2">
                                <input type="text" value="${response.comment.comment_text}" class="edit-input w-full text-xs px-2 py-1 border border-gray-300 rounded focus:outline-none focus:border-sky-500">
                                <div class="flex gap-1 mt-1 justify-end">
                                    <button type="button" class="cancel-edit-btn text-[10px] px-2 py-0.5 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">Cancel</button>
                                    <button type="button" class="save-edit-btn text-[10px] px-2 py-0.5 bg-sky-500 text-white rounded hover:bg-sky-600">Save</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                $commentsList.prepend(newCommentHtml);
                $input.val('');
            } else {
                alert(response.message || 'Failed to post comment.');
            }
        },
            error: function(xhr, status, error) {
                console.error("AJAX Error Status:", status);
                console.error("Error Thrown:", error);
                console.error("Server Response Text:", xhr.responseText);
                alert('Error connecting to server. Check console for details.');
            }
        });
    });
    /*
    |--------------------------------------------------------------------------
    | EDIT & DELETE COMMENT LOGIC
    |--------------------------------------------------------------------------
    */
    // 1. Trigger Edit Mode
    $(document).on('click', '.edit-comment-btn', function() {
        const $commentItem = $(this).closest('.comment-item');
        $commentItem.find('.comment-text-content').addClass('hidden');
        $commentItem.find('.edit-form-container').removeClass('hidden');
    });

    // 2. Cancel Edit Mode
    $(document).on('click', '.cancel-edit-btn', function() {
        const $commentItem = $(this).closest('.comment-item');
        $commentItem.find('.comment-text-content').removeClass('hidden');
        $commentItem.find('.edit-form-container').addClass('hidden');
    });

    // 3. Save Edited Comment via AJAX
    $(document).on('click', '.save-edit-btn', function() {
        const $commentItem = $(this).closest('.comment-item');
        const commentId = $commentItem.attr('data-comment-id');
        const newText = $commentItem.find('.edit-input').val().trim();

        if (!newText) return;

        $.ajax({
            url: 'comment_action.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'edit',
                comment_id: commentId,
                comment_text: newText
            },
            success: function(response) {
                if (response.success) {
                    $commentItem.find('.comment-text-content').text(response.comment_text).removeClass('hidden');
                    $commentItem.find('.edit-form-container').addClass('hidden');
                } else {
                    alert(response.message || 'Failed to update comment.');
                }
            },
            error: function() {
                alert('Server connection error.');
            }
        });
    });

    // 4. Delete Comment via AJAX
   /*
|--------------------------------------------------------------------------
| DELETE COMMENT MODAL LOGIC
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| DELETE COMMENT MODAL LOGIC (FIXED & DYNAMIC)
|--------------------------------------------------------------------------
*/
let commentToDeleteItem = null;
let commentToDeleteId = null;

// 1. When delete icon is clicked, extract comment text, slice first few characters, and open modal
$(document).on('click', '.delete-comment-btn', function(e) {
    e.preventDefault();
    
    commentToDeleteItem = $(this).closest('.comment-item');
    commentToDeleteId = commentToDeleteItem.attr('data-comment-id');
    
    // Get full comment text and slice the first 50 characters for preview
    let fullText = commentToDeleteItem.find('.comment-text-content').text().trim();
    let previewText = fullText.length > 50 ? fullText.substring(0, 50) + '...' : fullText;
    
    // Set text inside the modal preview paragraph
    $('#modal-comment-preview').text('"' + previewText + '"');
    
    // Show modal
    $('#delete-modal').removeClass('hidden');
});

// 2. Cancel Button clicked
$(document).on('click', '#cancel-delete-btn', function() {
    $('#delete-modal').addClass('hidden');
    commentToDeleteItem = null;
    commentToDeleteId = null;
});

// 3. Confirm Delete Button clicked
$(document).on('click', '#confirm-delete-btn', function() {
    if (!commentToDeleteId || !commentToDeleteItem) return;

    $.ajax({
        url: 'comment_action.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'delete',
            comment_id: commentToDeleteId
        },
        success: function(response) {
            if (response.success) {
                commentToDeleteItem.fadeOut(300, function() {
                    $(this).remove();
                });
            } else {
                alert(response.message || 'Failed to delete comment.');
            }
        },
        error: function() {
            alert('Server connection error.');
        },
        complete: function() {
            // Hide modal and reset variables
            $('#delete-modal').addClass('hidden');
            commentToDeleteItem = null;
            commentToDeleteId = null;
        }
    });
});
</script>

<?php endif; ?>

<div id="delete-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl p-6 max-w-sm w-full mx-4 shadow-xl border border-gray-100 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-xl mx-auto mb-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="text-base font-bold text-gray-900 mb-1">Delete Comment</h3>
        <p class="text-xs text-gray-500 mb-6 px-2 italic bg-gray-50 py-2 rounded border border-gray-100" id="modal-comment-preview"></p>
        <div class="flex gap-3">
            <button type="button" id="cancel-delete-btn" class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">Cancel</button>
            <button type="button" id="confirm-delete-btn" class="flex-1 px-4 py-2 bg-red-500 hover:bg-red-600 text-white text-xs font-semibold rounded-lg transition shadow-sm">Delete</button>
        </div>
    </div>
</div>

<script>
    
    

/* ================================================================
   ADD THIS JS INSIDE YOUR EXISTING $(function(){ ... }) AREA
   ================================================================ */

$(document).on('click', '.relationship-btn', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $btn = $(this);

    if ($btn.data('loading')) {
        return;
    }

    const $card = $btn.closest('.post-card');
    const postId = parseInt($card.attr('data-post-id') || '0', 10);
    const actionUrl = $btn.attr('data-action-url');

    if (!postId || !actionUrl) {
        return;
    }

    $btn.data('loading', true).prop('disabled', true);

    $.ajax({
        url: actionUrl,
        type: 'POST',
        dataType: 'json',
        data: {
            post_id: postId
        },
        success: function (response) {
            if (!response || !response.success) {
                alert((response && response.message) || 'Unable to update this option.');
                return;
            }

            const active = !!response.active;
            const $icon = $btn.find('i');

            $btn.find('.relationship-count').text(
                parseInt(response.count || 0, 10)
            );

            if ($btn.hasClass('follow-btn')) {
                $icon.toggleClass('fa-solid', active)
                     .toggleClass('fa-regular', !active);
                $btn.toggleClass('is-active text-sky-500', active)
                    .toggleClass('text-gray-700', !active);
                $btn.attr('title', active ? 'Unfollow' : 'Follow');
            }

            if ($btn.hasClass('fan-btn')) {
                $icon.toggleClass('fa-solid', active)
                     .toggleClass('fa-regular', !active);
                $btn.toggleClass('is-active text-pink-500', active)
                    .toggleClass('text-gray-700', !active);
                $btn.attr('title', active ? 'Remove Fan' : 'Become a Fan');
            }

            if ($btn.hasClass('hardcore-btn')) {
                $icon.toggleClass('fa-solid', active)
                     .toggleClass('fa-regular', !active);
                $btn.toggleClass('is-active text-red-500', active)
                    .toggleClass('text-gray-700', !active);
                $btn.attr('title', active ? 'Remove Hard Core' : 'Hard Core');
            }

            $btn.find('.relationship-label').text(
                $btn.hasClass('follow-btn')
                    ? (active ? 'Following' : 'Follow')
                    : $btn.hasClass('fan-btn')
                        ? (active ? 'Fan' : 'Fan')
                        : (active ? 'Hard Core' : 'Hard Core')
            );
        },
        error: function (xhr) {
            console.error('Relationship AJAX error:', xhr.responseText);
            alert('Server connection error.');
        },
        complete: function () {
            $btn.data('loading', false).prop('disabled', false);
        }
    });
});

</script>

<script>
    
   
</script>

<script>
    
    $(document).on('click','.link-btn',function(){const b=$(this),id=b.data('post-id');if(b.data('loading'))return;b.data('loading',true);$.post('toggle_link.php',{post_id:id},function(r){if(r.success){b.find('.link-count').text(r.link_count);b.toggleClass('text-violet-600',!!r.linked);}else alert(r.message||'Unable to update link.');},'json').always(()=>b.data('loading',false));});
/*
|--------------------------------------------------------------------------
| FOLLOW BUTTON TOGGLE (Sky Blue Theme)
|--------------------------------------------------------------------------
*/
$(document).on('click', '.follow-btn', function (e) {
    e.preventDefault();
    const $btn = $(this);
    const userId = $btn.attr('data-user-id');
    const $label = $btn.find('.follow-label');
    const $icon = $btn.find('i');

    if ($btn.data('loading')) return;
    $btn.data('loading', true);

    $.post('toggle_follow.php', { user_id: userId }, function (r) {
        if (r.success) {
            if (r.following) {
                // Active: Sky Blue background, white text
                $btn.removeClass('border border-sky-500 text-sky-600 hover:bg-sky-50')
                    .addClass('bg-sky-500 text-white');
                $icon.removeClass('fa-regular').addClass('fa-solid');
                $label.text('FOLLOWING');
            } else {
                // Inactive: Sky Blue outline
                $btn.removeClass('bg-sky-500 text-white')
                    .addClass('border border-sky-500 text-sky-600 hover:bg-sky-50');
                $icon.removeClass('fa-solid').addClass('fa-regular');
                $label.text('FOLLOW');
            }
        } else {
            alert(r.message || 'Unable to update follow status.');
        }
    }, 'json').always(() => $btn.data('loading', false));
});

/*
|--------------------------------------------------------------------------
| SUBSCRIBE BUTTON TOGGLE (Sky Blue Theme)
|--------------------------------------------------------------------------
*/
$(document).on('click', '.subscribe-btn', function (e) {
    e.preventDefault();
    const $btn = $(this);
    const userId = $btn.attr('data-user-id');
    const $label = $btn.find('.subscribe-label');
    const $icon = $btn.find('i');

    if ($btn.data('loading')) return;
    $btn.data('loading', true);

    $.post('toggle_subscribe.php', { user_id: userId }, function (r) {
        if (r.success) {
            if (r.subscribed) {
                // Active: Sky Blue background, white text
                $btn.removeClass('border border-sky-500 text-sky-600 hover:bg-sky-50')
                    .addClass('bg-sky-500 text-white');
                $icon.removeClass('fa-regular').addClass('fa-solid');
                $label.text('SUBSCRIBED');
            } else {
                // Inactive: Sky Blue outline
                $btn.removeClass('bg-sky-500 text-white')
                    .addClass('border border-sky-500 text-sky-600 hover:bg-sky-50');
                $icon.removeClass('fa-solid').addClass('fa-regular');
                $label.text('SUBSCRIBE');
            }
        } else {
            alert(r.message || 'Unable to update subscription status.');
        }
    }, 'json').always(() => $btn.data('loading', false));
});
</script>

<script>
/*
|--------------------------------------------------------------------------
| UNIFIED FAN BUTTON HANDLER
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| FIXED FAN BUTTON HANDLER (Sends post_id to match backend)
|--------------------------------------------------------------------------
*/
$(document).on('click', '.fan-btn', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $btn = $(this);
    const $card = $btn.closest('.post-card');
    const postId = $card.attr('data-post-id'); // Grab post_id from the card
    const $countSpan = $card.find('.fan-count');
    const $icon = $btn.find('i');

    if ($btn.data('loading')) return;
    $btn.data('loading', true);

    $.ajax({
        url: 'toggle_fan.php',
        type: 'POST',
        dataType: 'json',
        data: { post_id: postId }, // Sending post_id as required by toggle_fan.php
        success: function (response) {
            if (response.success) {
                // Update the fan count text next to the fan button
                $countSpan.text(response.fans_count);

                // Toggle active/inactive styles based on response.is_fan
                if (response.is_fan) {
                    $icon.removeClass('fa-regular').addClass('fa-solid');
                    $btn.removeClass('text-gray-700').addClass('text-amber-500');
                    $btn.attr('title', 'Remove Fan');
                } else {
                    $icon.removeClass('fa-solid').addClass('fa-regular');
                    $btn.removeClass('text-amber-500').addClass('text-gray-700');
                    $btn.attr('title', 'Become a Fan');
                }
            } else {
                alert(response.message || 'Unable to update fan status.');
            }
        },
        error: function () {
            alert('Server connection error.');
        },
        complete: function () {
            $btn.data('loading', false);
        }
    });
});
</script>

<script>

$(function () {


    /*
    |--------------------------------------------------------------------------
    | OPEN MODAL
    |--------------------------------------------------------------------------
    */

  


    /*
    |--------------------------------------------------------------------------
    | CLOSE MODAL
    |--------------------------------------------------------------------------
    */

    function closeCreatePostModal() {

        $('#create-post-modal')
            .addClass('hidden')
            .removeClass('flex');


        $('#create-post-form')[0].reset();


        $('#youtube-url-field')
            .addClass('hidden');


        $('#image-upload-field')
            .removeClass('hidden');


        $('#create-post-error')
            .addClass('hidden')
            .text('');


        $('#create-post-success')
            .addClass('hidden')
            .text('');


        $('#caption-count')
            .text('0');

    }


    $('#close-create-post').on(
        'click',
        closeCreatePostModal
    );


    $('#cancel-create-post').on(
        'click',
        closeCreatePostModal
    );


    /*
    |--------------------------------------------------------------------------
    | MEDIA TYPE CHANGE
    |--------------------------------------------------------------------------
    */

    $('#create-media-type').on(
        'change',
        function () {

            const type =
                $(this).val();


            if (type === 'image') {

                $('#image-upload-field')
                    .removeClass('hidden');

                $('#youtube-url-field')
                    .addClass('hidden');

            } else {

                $('#image-upload-field')
                    .addClass('hidden');

                $('#youtube-url-field')
                    .removeClass('hidden');

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | VIDEO DURATION CHECK - MAXIMUM 5 MINUTES
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'change',
        '#create-video-file',
        function () {

            const input = this;
            const file =
                input.files && input.files[0]
                    ? input.files[0]
                    : null;

            const $info =
                $('#video-duration-info');

            $(input).removeAttr('data-duration');
            $info.addClass('hidden').text('');

            if (!file) {
                return;
            }

            const video =
                document.createElement('video');

            video.preload = 'metadata';

            video.onloadedmetadata =
                function () {

                    const duration =
                        Number(video.duration);

                    URL.revokeObjectURL(video.src);

                    if (
                        !Number.isFinite(duration) ||
                        duration <= 0 ||
                        duration > 300
                    ) {

                        $(input).val('');

                        $info
                            .removeClass('hidden')
                            .text(
                                'Video duration cannot exceed 5 minutes.'
                            );

                        return;
                    }

                    $(input).attr(
                        'data-duration',
                        duration
                    );

                    const minutes =
                        Math.floor(duration / 60);

                    const seconds =
                        Math.floor(duration % 60);

                    $info
                        .removeClass('hidden')
                        .text(
                            'Video accepted: ' +
                            minutes +
                            ' minute(s) ' +
                            seconds +
                            ' second(s).'
                        );
                };

            video.onerror =
                function () {

                    URL.revokeObjectURL(video.src);
                    $(input).val('');

                    $info
                        .removeClass('hidden')
                        .text(
                            'Unable to read this video file.'
                        );
                };

            video.src =
                URL.createObjectURL(file);
        }
    );


    /*
    |--------------------------------------------------------------------------
    | CAPTION COUNTER
    |--------------------------------------------------------------------------
    */

    $('#create-caption').on(
        'input',
        function () {

            $('#caption-count')
                .text(
                    $(this).val().length
                );

        }
    );




    /*
    |--------------------------------------------------------------------------
    | CLOSE WHEN CLICKING OUTSIDE
    |--------------------------------------------------------------------------
    */

    $('#create-post-modal').on(
        'click',
        function (e) {

            if (
                e.target === this
            ) {

                closeCreatePostModal();

            }

        }
    );


});

</script>
<div
    id="create-post-modal"
    class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4"
>

    <div
        class="bg-white w-full max-w-lg rounded-2xl shadow-xl overflow-hidden"
    >

        <div
            class="flex items-center justify-between px-5 py-4 border-b border-gray-200"
        >

            <h2
                class="text-lg font-bold text-gray-900"
            >
                Create Post
            </h2>

            <button
                type="button"
                id="close-create-post"
                class="w-8 h-8 rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition"
            >

                <i class="fa-solid fa-xmark"></i>

            </button>

        </div>


        <form
            id="create-post-form"
            enctype="multipart/form-data"
        >

            <div class="p-5 space-y-4">


                <div>

                    <label
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        Post Type
                    </label>


                    <select
                        name="media_type"
                        id="create-media-type"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-sky-500"
                    >

                        <option value="image">
                            Image
                        </option>

                        <option value="yt_video">
                            YouTube Video
                        </option>

                        <option value="yt_short">
                            YouTube Short
                        </option>

                        <option value="video">
                            Upload Video (Maximum 5 Minutes)
                        </option>

                    </select>

                </div>


                <div
                    id="image-upload-field"
                >

                    <label
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        Select Image
                    </label>


                    <input
                        type="file"
                        name="media_file"
                        id="create-media-file"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                        class="w-full text-sm border border-gray-300 rounded-lg p-2"
                    >


                    <p
                        class="text-xs text-gray-400 mt-1"
                    >
                        JPG, PNG, GIF or WEBP. Maximum 10 MB.
                    </p>

                </div>


                <div id="video-upload-field" class="hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Select Video</label>
                    <input type="file" name="video_file" id="create-video-file"
                        accept="video/mp4,video/webm,video/ogg,video/quicktime"
                        class="w-full text-sm border border-gray-300 rounded-lg p-2">
                    <p class="text-xs text-gray-400 mt-1">
                        MP4, WEBM, OGG or MOV. Maximum duration: 5 minutes.
                    </p>
                    <div id="video-duration-info" class="hidden mt-2 text-xs rounded-lg p-3"></div>
                </div>

                <div
                    id="youtube-url-field"
                    class="hidden"
                >

                    <label
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        YouTube URL
                    </label>


                    <input
                        type="url"
                        name="media_url"
                        id="create-media-url"
                        placeholder="https://www.youtube.com/watch?v=..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-sky-500"
                    >

                </div>


                <div>

                    <label
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        Caption
                    </label>


                    <textarea
                        name="caption"
                        id="create-caption"
                        rows="4"
                        maxlength="5000"
                        placeholder="Write something about your post..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm resize-none focus:outline-none focus:border-sky-500"
                    ></textarea>


                    <div
                        class="text-right text-xs text-gray-400 mt-1"
                    >

                        <span id="caption-count">
                            0
                        </span>
                        / 5000

                    </div>

                </div>


                <div
                    id="create-post-error"
                    class="hidden bg-red-50 border border-red-200 text-red-600 text-sm rounded-lg p-3"
                ></div>


                <div
                    id="create-post-success"
                    class="hidden bg-green-50 border border-green-200 text-green-600 text-sm rounded-lg p-3"
                ></div>

            </div>


            <div
                class="flex items-center gap-3 px-5 py-4 border-t border-gray-200 bg-gray-50"
            >

                <button
                    type="button"
                    id="cancel-create-post"
                    class="flex-1 bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 font-semibold py-2.5 rounded-lg text-sm transition"
                >
                    Cancel
                </button>


        <button
    type="submit" 
    id="create-post-submit"
    class="w-full flex items-center justify-center gap-3 p-3 rounded-lg bg-sky-500 hover:bg-sky-600 text-white font-semibold transition"
>
    <i id="create-post-spinner" class="fa-solid fa-spinner fa-spin hidden"></i>
    <span id="create-post-submit-text">Create Post</span>
</button>

            </div>

        </form>

    </div>

</div>

<script>

$(function () {

    /*
    |--------------------------------------------------------------------------
    | OPEN CREATE POST MODAL
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '#open-create-post, .open-create-post-btn',
        function (e) {

            e.preventDefault();
            e.stopPropagation();

            const $modal =
                $('#create-post-modal');

            if (!$modal.length) {

                console.error(
                    'Create post modal not found.'
                );

                return;
            }

            $modal
                .removeClass('hidden')
                .addClass('flex');

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CLOSE MODAL
    |--------------------------------------------------------------------------
    */

    function closeCreatePostModal() {

        const form =
            $('#create-post-form')[0];

        if (form) {
            form.reset();
        }


        $('#create-post-modal')
            .addClass('hidden')
            .removeClass('flex');


        $('#youtube-url-field')
            .addClass('hidden');


        $('#image-upload-field')
            .removeClass('hidden');


        $('#create-post-error')
            .addClass('hidden')
            .text('');


        $('#create-post-success')
            .addClass('hidden')
            .text('');


        $('#caption-count')
            .text('0');


        $('#create-post-submit')
            .prop('disabled', false)
            .removeClass('opacity-70');


        $('#create-post-submit-text')
            .text('Create Post');


        $('#create-post-spinner')
            .addClass('hidden');

    }


    /*
    |--------------------------------------------------------------------------
    | CLOSE BUTTON
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '#close-create-post',
        function (e) {

            e.preventDefault();

            closeCreatePostModal();

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CANCEL BUTTON
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '#cancel-create-post',
        function (e) {

            e.preventDefault();

            closeCreatePostModal();

        }
    );


    /*
    |--------------------------------------------------------------------------
    | MEDIA TYPE CHANGE
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'change',
        '#create-media-type',
        function () {

            const type =
                $(this).val();


            $('#image-upload-field').addClass('hidden');
            $('#video-upload-field').addClass('hidden');
            $('#youtube-url-field').addClass('hidden');

            $('#create-media-file').prop('required', false);
            $('#create-video-file').prop('required', false);
            $('#create-media-url').prop('required', false);

            if (type === 'image') {

                $('#image-upload-field').removeClass('hidden');
                $('#create-media-file').prop('required', true);

            } else if (type === 'video') {

                $('#video-upload-field').removeClass('hidden');
                $('#create-video-file').prop('required', true);

            } else {

                $('#youtube-url-field').removeClass('hidden');
                $('#create-media-url').prop('required', true);

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CAPTION COUNTER
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'input',
        '#create-caption',
        function () {

            $('#caption-count')
                .text(
                    $(this).val().length
                );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CREATE POST FORM
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'submit',
        '#create-post-form',
        function (e) {

            e.preventDefault();


            const form =
                this;

            const $form =
                $(form);

            const $button =
                $('#create-post-submit');

            const $buttonText =
                $('#create-post-submit-text');

            const $spinner =
                $('#create-post-spinner');

            const $error =
                $('#create-post-error');

            const $success =
                $('#create-post-success');


            const mediaType =
                $('#create-media-type').val();


            /*
            |--------------------------------------------------------------------------
            | CLEAR MESSAGES
            |--------------------------------------------------------------------------
            */

            $error
                .addClass('hidden')
                .text('');

            $success
                .addClass('hidden')
                .text('');


            /*
            |--------------------------------------------------------------------------
            | IMAGE VALIDATION
            |--------------------------------------------------------------------------
            */

            if (mediaType === 'image') {

                const fileInput =
                    $('#create-media-file')[0];

                const file =
                    fileInput &&
                    fileInput.files
                        ? fileInput.files[0]
                        : null;


                if (!file) {

                    $error
                        .removeClass('hidden')
                        .text(
                            'Please select an image.'
                        );

                    return;

                }


                if (
                    file.size >
                    10 * 1024 * 1024
                ) {

                    $error
                        .removeClass('hidden')
                        .text(
                            'Image size cannot exceed 10 MB.'
                        );

                    return;

                }

            }


            /*
            |--------------------------------------------------------------------------
            | UPLOADED VIDEO VALIDATION - MAXIMUM 5 MINUTES
            |--------------------------------------------------------------------------
            */

            if (mediaType === 'video') {

                const videoInput =
                    $('#create-video-file')[0];

                const videoFile =
                    videoInput && videoInput.files
                        ? videoInput.files[0]
                        : null;

                const duration =
                    parseFloat(
                        $('#create-video-file')
                            .attr('data-duration') || '0'
                    );

                if (!videoFile) {

                    $error.removeClass('hidden')
                        .text('Please select a video.');

                    return;
                }

                if (
                    !Number.isFinite(duration) ||
                    duration <= 0 ||
                    duration > 300
                ) {

                    $error.removeClass('hidden')
                        .text(
                            'Video duration must be verified and cannot exceed 5 minutes.'
                        );

                    return;
                }
            }


            /*
            |--------------------------------------------------------------------------
            | YOUTUBE VALIDATION
            |--------------------------------------------------------------------------
            */

            if (
                mediaType === 'yt_video' ||
                mediaType === 'yt_short'
            ) {

                const url =
                    $.trim(
                        $('#create-media-url').val()
                    );


                if (!url) {

                    $error
                        .removeClass('hidden')
                        .text(
                            'Please enter a YouTube URL.'
                        );

                    return;

                }

            }


            /*
            |--------------------------------------------------------------------------
            | FORM DATA
            |--------------------------------------------------------------------------
            */

            const formData =
                new FormData(form);


            /*
            |--------------------------------------------------------------------------
            | LOADING
            |--------------------------------------------------------------------------
            */

            $button
                .prop('disabled', true)
                .addClass('opacity-70');


            $buttonText
                .text('Creating...');


            $spinner
                .removeClass('hidden');


            /*
            |--------------------------------------------------------------------------
            | AJAX
            |--------------------------------------------------------------------------
            */

            $.ajax({

                url:
                    'create_post.php',

                type:
                    'POST',

                data:
                    formData,

                processData:
                    false,

                contentType:
                    false,

                dataType:
                    'json',


                success:
                    function (response) {

                        console.log(
                            'Create post response:',
                            response
                        );


                        if (
                            response &&
                            response.success
                        ) {

                            $success
                                .removeClass('hidden')
                                .text(
                                    response.message ||
                                    'Post created successfully.'
                                );


                            /*
                            |--------------------------------------------------------------------------
                            | Close and reload
                            |--------------------------------------------------------------------------
                            */

                            setTimeout(
                                function () {

                                    closeCreatePostModal();

                                    window.location.reload();

                                },
                                700
                            );

                        } else {

                            $error
                                .removeClass('hidden')
                                .text(
                                    response &&
                                    response.message
                                        ? response.message
                                        : 'Unable to create post.'
                                );

                        }

                    },


                error:
                    function (xhr) {

                        console.error(
                            'Create post AJAX error:',
                            xhr.status,
                            xhr.statusText
                        );

                        console.error(
                            'Server response:',
                            xhr.responseText
                        );


                        let message =
                            'Server connection error. Please try again.';


                        /*
                        |--------------------------------------------------------------------------
                        | Try to read JSON error from PHP
                        |--------------------------------------------------------------------------
                        */

                        try {

                            const response =
                                JSON.parse(
                                    xhr.responseText
                                );


                            if (
                                response &&
                                response.message
                            ) {

                                message =
                                    response.message;

                            }

                        } catch (e) {

                            /*
                            | Server did not return JSON.
                            */

                        }


                        $error
                            .removeClass('hidden')
                            .text(message);

                    },


                complete:
                    function () {

                        $button
                            .prop('disabled', false)
                            .removeClass('opacity-70');


                        $buttonText
                            .text('Create Post');


                        $spinner
                            .addClass('hidden');

                    }

            });

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CLOSE WHEN CLICKING OUTSIDE
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        '#create-post-modal',
        function (e) {

            if (
                e.target === this
            ) {

                closeCreatePostModal();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | ESCAPE KEY
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'keydown',
        function (e) {

            if (
                e.key === 'Escape' &&
                !$('#create-post-modal')
                    .hasClass('hidden')
            ) {

                closeCreatePostModal();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | INITIAL MEDIA TYPE
    |--------------------------------------------------------------------------
    */

    $('#create-media-type')
        .trigger('change');

});

</script>
</body>

</html>