<?php
/*
|--------------------------------------------------------------------------
| uploads.php
|--------------------------------------------------------------------------
| FREETIMEPLAY.COM
|--------------------------------------------------------------------------
| Logged-in user's uploaded VIDEOS and IMAGES only.
|
| IMPORTANT:
| - yt_video is NOT displayed
| - yt_short is NOT displayed
| - Only media_type = video is displayed as video
| - Only media_type = image is displayed as image
| - Only logged-in user's uploads are displayed
|--------------------------------------------------------------------------
*/

session_start();
require_once 'db.php';


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

$is_logged_in = isset($_SESSION['user_id']);

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| AJAX ACTIONS
|--------------------------------------------------------------------------
*/

if (isset($_POST['action'])) {

    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'];


/*
|--------------------------------------------------------------------------
| DELETE
|--------------------------------------------------------------------------
*/

    if ($action === 'delete') {

        $postId = (int)($_POST['post_id'] ?? 0);

        if ($postId <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid upload.'
            ]);
            exit;
        }

        try {

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    user_id,
                    media_type,
                    media_url
                FROM playplay_posts
                WHERE id = ?
                AND user_id = ?
                AND media_type IN ('video','image')
                LIMIT 1
            ");

            $stmt->execute([
                $postId,
                $user_id
            ]);

            $post = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$post) {

                echo json_encode([
                    'success' => false,
                    'message' => 'Unauthorized or upload not found.'
                ]);

                exit;
            }


            /*
            |--------------------------------------------------------------------------
            | DELETE LOCAL FILE
            |--------------------------------------------------------------------------
            */

            if (!empty($post['media_url'])) {

                $relativePath = ltrim(
                    $post['media_url'],
                    '/'
                );

                $filePath = __DIR__ . '/' . $relativePath;

                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | DELETE DATABASE RECORD
            |--------------------------------------------------------------------------
            */

            $deleteStmt = $pdo->prepare("
                DELETE FROM playplay_posts
                WHERE id = ?
                AND user_id = ?
                AND media_type IN ('video','image')
                LIMIT 1
            ");

            $deleteStmt->execute([
                $postId,
                $user_id
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Upload deleted successfully.'
            ]);

        } catch (Exception $e) {

            echo json_encode([
                'success' => false,
                'message' => 'Database error during deletion.'
            ]);
        }

        exit;
    }


/*
|--------------------------------------------------------------------------
| EDIT CAPTION
|--------------------------------------------------------------------------
*/

    if ($action === 'edit') {

        $postId = (int)($_POST['post_id'] ?? 0);

        $caption = trim(
            $_POST['caption'] ?? ''
        );

        if ($postId <= 0) {

            echo json_encode([
                'success' => false,
                'message' => 'Invalid upload.'
            ]);

            exit;
        }

        try {

            $stmt = $pdo->prepare("
                SELECT id
                FROM playplay_posts
                WHERE id = ?
                AND user_id = ?
                AND media_type IN ('video','image')
                LIMIT 1
            ");

            $stmt->execute([
                $postId,
                $user_id
            ]);

            $post = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$post) {

                echo json_encode([
                    'success' => false,
                    'message' => 'Unauthorized or upload not found.'
                ]);

                exit;
            }

            $updateStmt = $pdo->prepare("
                UPDATE playplay_posts
                SET caption = ?
                WHERE id = ?
                AND user_id = ?
                AND media_type IN ('video','image')
            ");

            $updateStmt->execute([
                $caption,
                $postId,
                $user_id
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Caption updated successfully.',
                'caption' => $caption
            ]);

        } catch (Exception $e) {

            echo json_encode([
                'success' => false,
                'message' => 'Database error during update.'
            ]);
        }

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| SIDEBAR COUNTS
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

    /*
    |--------------------------------------------------------------------------
    | ALL POSTS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_posts
        WHERE user_id = ?
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['posts'] =
        (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | LOCAL UPLOADS ONLY
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_posts
        WHERE user_id = ?
        AND media_type IN ('video','image')
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['uploads'] =
        (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | FOLLOWING
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE follower_id = ?
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['following'] =
        (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | FOLLOWERS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE following_id = ?
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['followers'] =
        (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | FANS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_fans
        WHERE creator_id = ?
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['fans'] =
        (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | SUBSCRIBERS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_subscriptions
        WHERE creator_id = ?
    ");

    $stmt->execute([$user_id]);

    $sidebar_stats['subscribers'] =
        (int)$stmt->fetchColumn();

} catch (Exception $e) {
}


/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

$currentUser = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            is_subscribed,
            avatar_url,
            username
        FROM playplay_users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$user_id]);

    $currentUser =
        $stmt->fetch(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $currentUser = [];
}

if ($currentUser) {

    $_SESSION['avatar_url'] =
        $currentUser['avatar_url'] ?? '';

    $_SESSION['username'] =
        $currentUser['username'] ?? '';
}


/*
|--------------------------------------------------------------------------
| FETCH UPLOADED VIDEOS ONLY
|--------------------------------------------------------------------------
|
| IMPORTANT:
| media_type = video
|
| yt_video and yt_short cannot appear here.
|--------------------------------------------------------------------------
*/

$videos = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.user_id,
            p.media_type,
            p.media_url,
            p.caption,
            p.likes_count,
            p.created_at,
            p.updated_at,
            u.username,
            u.avatar_url
        FROM playplay_posts p
        INNER JOIN playplay_users u
            ON p.user_id = u.id
        WHERE p.user_id = ?
        AND p.media_type = 'video'
        ORDER BY p.created_at DESC
    ");

    $stmt->execute([$user_id]);

    $videos =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $videos = [];
}


/*
|--------------------------------------------------------------------------
| FETCH UPLOADED IMAGES ONLY
|--------------------------------------------------------------------------
*/

$images = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.user_id,
            p.media_type,
            p.media_url,
            p.caption,
            p.likes_count,
            p.created_at,
            p.updated_at,
            u.username,
            u.avatar_url
        FROM playplay_posts p
        INNER JOIN playplay_users u
            ON p.user_id = u.id
        WHERE p.user_id = ?
        AND p.media_type = 'image'
        ORDER BY p.created_at DESC
    ");

    $stmt->execute([$user_id]);

    $images =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $images = [];
}


$video_count = count($videos);
$image_count = count($images);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Uploads - FREETIMEPLAY.COM</title>

<script src="https://cdn.tailwindcss.com"></script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

<style>

/*
|--------------------------------------------------------------------------
| GLOBAL
|--------------------------------------------------------------------------
*/

* {
    box-sizing: border-box;
}

html,
body {
    margin: 0;
    padding: 0;
}

body {
    background: #f8fafc;
    color: #111827;
}


/*
|--------------------------------------------------------------------------
| MAIN WRAPPER
|--------------------------------------------------------------------------
*/

#main-wrapper {
    min-width: 0;
}


/*
|--------------------------------------------------------------------------
| SIDEBAR DESKTOP
|--------------------------------------------------------------------------
*/

#lhs-sidebar {

    width: 240px;

    flex-shrink: 0;

    transition:
        width .25s ease,
        transform .25s ease;

    overflow: hidden;
}

#lhs-sidebar.sidebar-collapsed {

    width: 0 !important;

    overflow: hidden;
}

#lhs-sidebar.sidebar-collapsed > * {

    opacity: 0;

    pointer-events: none;
}


/*
|--------------------------------------------------------------------------
| HAMBURGER
|--------------------------------------------------------------------------
*/

#lhs-toggle {

    width: 40px;
    height: 40px;

    display: flex;

    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    border: none;

    background: transparent;

    color: #374151;

    cursor: pointer;

    border-radius: 8px;

    transition:
        background .2s ease,
        color .2s ease;
}

#lhs-toggle:hover {

    background: #e0f2fe;

    color: #0ea5e9;
}

#lhs-toggle i {

    font-size: 20px;
}


/*
|--------------------------------------------------------------------------
| TAB BUTTONS
|--------------------------------------------------------------------------
*/

.tab-btn {

    border: 2px solid #0ea5e9 !important;

    outline: none !important;

    text-decoration: none !important;

    box-shadow: none !important;

    background: #ffffff;

    color: #0ea5e9;

    border-radius: 9999px;

    padding: 9px 16px;

    transition:
        background .2s ease,
        color .2s ease,
        border-color .2s ease;
}

.tab-btn:hover {

    background: #e0f2fe;

    color: #0284c7;
}

.tab-btn.active {

    background: #0ea5e9;

    color: #ffffff;

    border-color: #0ea5e9 !important;

    box-shadow:
        0 4px 10px rgba(14,165,233,.18);
}

.tab-btn:focus {

    outline: none !important;

    box-shadow: none !important;
}


/*
|--------------------------------------------------------------------------
| COUNT CIRCLE
|--------------------------------------------------------------------------
*/

.tab-count {

    width: 27px;

    height: 27px;

    min-width: 27px;

    border-radius: 50%;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    background: #0ea5e9;

    color: #ffffff;

    font-size: 12px;

    font-weight: 800;

    line-height: 1;

    margin-left: 5px;
}


/*
|--------------------------------------------------------------------------
| ACTIVE COUNT
|--------------------------------------------------------------------------
*/

.tab-btn.active .tab-count {

    background: #ffffff;

    color: #0ea5e9;
}


/*
|--------------------------------------------------------------------------
| MEDIA PREVIEW
|--------------------------------------------------------------------------
*/

.media-preview-trigger {

    cursor: pointer;

    user-select: none;
}

.media-preview-trigger:hover {

    opacity: .94;
}

.upload-video-preview {

    background: #020617;
}


/*
|--------------------------------------------------------------------------
| MODAL
|--------------------------------------------------------------------------
*/

#media-preview-modal {

    background:
        rgba(0,0,0,.84);

    backdrop-filter:
        blur(6px);
}

#media-preview-content {

    max-width: 92vw;

    max-height: 88vh;
}

#media-preview-content img,
#media-preview-content video {

    max-width: 92vw;

    max-height: 82vh;

    object-fit: contain;
}


/*
|--------------------------------------------------------------------------
| MOBILE / TABLET
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Sidebar hidden.
| Hamburger remains visible.
|--------------------------------------------------------------------------
*/

@media (max-width: 1023px) {

    #lhs-toggle {

        display: flex !important;

        visibility: visible !important;

        opacity: 1 !important;

        position: relative;

        z-index: 100;
    }


    #lhs-sidebar {

        position: fixed;

        left: 0;

        top: 57px;

        bottom: 0;

        z-index: 90;

        width: 250px !important;

        background: #ffffff;

        box-shadow:
            5px 0 20px rgba(0,0,0,.15);

        transform:
            translateX(-100%);

        transition:
            transform .25s ease;

        overflow-y: auto;

        overflow-x: hidden;
    }


    /*
    |--------------------------------------------------------------------------
    | OPEN MOBILE SIDEBAR
    |--------------------------------------------------------------------------
    */

    #lhs-sidebar.sidebar-open {

        transform:
            translateX(0);
    }


    /*
    |--------------------------------------------------------------------------
    | DO NOT USE DESKTOP COLLAPSE ON MOBILE
    |--------------------------------------------------------------------------
    */

    #lhs-sidebar.sidebar-collapsed {

        width: 250px !important;

        transform:
            translateX(-100%);

        overflow-y: auto;
    }


    #lhs-sidebar.sidebar-collapsed.sidebar-open {

        transform:
            translateX(0);
    }


    #main-wrapper {

        width: 100%;

        max-width: 100%;
    }


    /*
    |--------------------------------------------------------------------------
    | MOBILE OVERLAY
    |--------------------------------------------------------------------------
    */

    #sidebar-overlay {

        display: none;

        position: fixed;

        inset: 57px 0 0 0;

        background:
            rgba(0,0,0,.35);

        z-index: 80;
    }

    #sidebar-overlay.active {

        display: block;
    }
}


/*
|--------------------------------------------------------------------------
| SMALL MOBILE
|--------------------------------------------------------------------------
*/

@media (max-width: 640px) {

    #media-preview-content {

        width: 96vw;
    }

    #media-preview-content img,
    #media-preview-content video {

        max-width: 96vw;

        max-height: 75vh;
    }

    .tab-btn {

        padding: 8px 12px;

        font-size: 12px;
    }

    .tab-count {

        width: 25px;

        height: 25px;

        min-width: 25px;

        font-size: 11px;
    }

    #lhs-toggle {

        width: 40px;

        height: 40px;
    }

    #lhs-toggle i {

        font-size: 20px;
    }
}

</style>

</head>


<body class="font-sans antialiased pb-10">


<!--
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
-->

<header
    class="bg-white border-b border-gray-200 sticky top-0 z-[100]"
>

    <div
        class="max-w-6xl mx-auto px-4 py-2.5 flex items-center justify-between"
    >

        <div
            class="flex items-center gap-2"
        >

            <!--
            |--------------------------------------------------------------------------
            | HAMBURGER
            |--------------------------------------------------------------------------
            | ALWAYS VISIBLE
            | Desktop = sidebar collapse
            | Mobile/tablet = sidebar open/close
            |--------------------------------------------------------------------------
            -->

            <button
                type="button"
                id="lhs-toggle"
                aria-label="Toggle sidebar"
                title="Toggle sidebar"
            >

                <i class="fa-solid fa-bars"></i>

            </button>


            <h1
                class="text-xl font-bold text-sky-500 tracking-wide"
            >

                <a href="/">
                    FREETIMEPLAY.COM
                </a>

            </h1>

        </div>


        <div
            class="flex items-center gap-2"
        >

            <a
                href="profile.php"
                class="flex items-center gap-3 hover:opacity-90 transition"
            >

                <?php
                $avatar =
                    $_SESSION['avatar_url']
                    ?? '';
                ?>

                <?php if (!empty($avatar)): ?>

                    <img
                        src="<?= htmlspecialchars($avatar) ?>"
                        class="w-8 h-8 rounded-full object-cover border border-sky-300 shadow-sm"
                        alt="User Avatar"
                    >

                <?php else: ?>

                    <div
                        class="w-8 h-8 rounded-full bg-sky-500 text-white flex items-center justify-center"
                    >

                        <i
                            class="fa-solid fa-user text-xs"
                        ></i>

                    </div>

                <?php endif; ?>


                <span
                    class="hidden sm:inline text-sm font-semibold text-gray-700"
                >

                    Hello,
                    <?= htmlspecialchars(
                        $_SESSION['username'] ?? ''
                    ) ?>

                </span>

            </a>


            <a
                href="logout.php"
                class="px-3 py-2 text-sm text-red-600 border border-red-300 rounded-lg hover:bg-red-50 transition"
            >

                Logout

            </a>

        </div>

    </div>

</header>


<!--
|--------------------------------------------------------------------------
| MOBILE SIDEBAR OVERLAY
|--------------------------------------------------------------------------
-->

<div id="sidebar-overlay"></div>


<!--
|--------------------------------------------------------------------------
| MAIN WRAPPER
|--------------------------------------------------------------------------
-->

<div
    id="main-wrapper"
    class="max-w-6xl mx-auto min-h-screen flex"
>


    <!--
    |--------------------------------------------------------------------------
    | SIDEBAR
    |--------------------------------------------------------------------------
    -->

    <aside
        id="lhs-sidebar"
        class="bg-white border-r border-gray-200"
    >

        <?php include 'aside.php'; ?>

    </aside>


    <!--
    |--------------------------------------------------------------------------
    | MAIN CONTENT
    |--------------------------------------------------------------------------
    -->

    <main
        class="flex-1 w-full min-w-0 p-4 md:p-6"
    >


        <!--
        |--------------------------------------------------------------------------
        | HEADER CARD
        |--------------------------------------------------------------------------
        -->

        <div
            class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 md:p-6 mb-6"
        >

            <div>

                <h2
                    class="text-2xl font-bold text-gray-900"
                >

                    My Uploads

                </h2>

                <p
                    class="text-xs text-gray-500 mt-1"
                >

                    Your uploaded videos and images.

                </p>

            </div>


            <!--
            |--------------------------------------------------------------------------
            | TABS
            |--------------------------------------------------------------------------
            -->

            <div
                class="flex flex-wrap items-center gap-3 mt-6"
            >


                <!-- VIDEOS -->

                <button
                    type="button"
                    class="tab-btn active flex items-center gap-1.5"
                    data-target="videos-tab"
                >

                    <i class="fa-solid fa-video"></i>

                    <span>
                        Videos
                    </span>

                    <span
                        id="video-count"
                        class="tab-count"
                    >
                        <?= $video_count ?>
                    </span>

                </button>


                <!-- IMAGES -->

                <button
                    type="button"
                    class="tab-btn flex items-center gap-1.5"
                    data-target="images-tab"
                >

                    <i class="fa-solid fa-image"></i>

                    <span>
                        Images
                    </span>

                    <span
                        id="image-count"
                        class="tab-count"
                    >
                        <?= $image_count ?>
                    </span>

                </button>

            </div>

        </div>


        <!--
        |--------------------------------------------------------------------------
        | VIDEOS TAB
        |--------------------------------------------------------------------------
        -->

        <div
            id="videos-tab"
            class="tab-content space-y-4"
        >

            <?php if (empty($videos)): ?>

                <div
                    class="bg-white border border-gray-200 rounded-xl p-10 text-center"
                >

                    <div
                        class="w-16 h-16 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center mx-auto mb-4"
                    >

                        <i
                            class="fa-solid fa-video text-xl"
                        ></i>

                    </div>

                    <h3
                        class="font-semibold text-gray-700"
                    >

                        No uploaded videos

                    </h3>

                    <p
                        class="text-xs text-gray-400 mt-1"
                    >

                        You have not uploaded any videos yet.

                    </p>

                </div>

            <?php else: ?>


                <?php foreach ($videos as $post): ?>

                    <div
                        class="upload-item bg-white border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row gap-4 items-start justify-between shadow-sm"
                        data-post-id="<?= (int)$post['id'] ?>"
                    >


                        <!-- VIDEO -->

                        <div
                            class="media-preview-trigger upload-video-preview w-full md:w-52 h-32 rounded-lg overflow-hidden relative flex-shrink-0"
                            data-media-type="video"
                            data-media-url="<?= htmlspecialchars(
                                $post['media_url'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            title="Click to preview"
                        >

                            <video
                                class="w-full h-full object-cover pointer-events-none"
                                preload="metadata"
                                muted
                                playsinline
                            >

                                <source
                                    src="<?= htmlspecialchars(
                                        $post['media_url'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >

                            </video>


                            <div
                                class="absolute inset-0 flex items-center justify-center bg-black/25 pointer-events-none"
                            >

                                <span
                                    class="w-12 h-12 rounded-full bg-black/60 text-white flex items-center justify-center shadow-lg"
                                >

                                    <i class="fa-solid fa-play"></i>

                                </span>

                            </div>


                            <div
                                class="absolute top-2 left-2 bg-sky-500 text-white text-[10px] font-bold px-2 py-1 rounded"
                            >

                                UPLOADED VIDEO

                            </div>

                        </div>


                        <!-- INFORMATION -->

                        <div
                            class="flex-1 w-full min-w-0"
                        >

                            <div
                                class="flex items-center justify-between gap-2"
                            >

                                <span
                                    class="text-xs text-gray-400"
                                >

                                    <?= htmlspecialchars(
                                        $post['created_at']
                                    ) ?>

                                </span>

                                <span
                                    class="text-xs font-semibold px-2 py-1 bg-sky-50 rounded text-sky-600 uppercase"
                                >

                                    Video

                                </span>

                            </div>


                            <p
                                class="text-sm text-gray-800 mt-3 caption-display break-words"
                            >

                                <?= !empty($post['caption'])
                                    ? htmlspecialchars(
                                        $post['caption']
                                    )
                                    : 'No caption'
                                ?>

                            </p>


                            <div
                                class="edit-form hidden mt-3"
                            >

                                <textarea
                                    class="w-full text-xs p-3 border border-gray-300 rounded-lg focus:outline-none focus:border-sky-500 resize-none"
                                    rows="3"
                                ><?= htmlspecialchars(
                                    $post['caption'] ?? ''
                                ) ?></textarea>


                                <div
                                    class="flex gap-2 mt-2 justify-end"
                                >

                                    <button
                                        type="button"
                                        class="cancel-edit-btn px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200"
                                    >
                                        Cancel
                                    </button>

                                    <button
                                        type="button"
                                        class="save-edit-btn px-3 py-1.5 bg-sky-500 text-white text-xs rounded-lg hover:bg-sky-600"
                                    >
                                        Save
                                    </button>

                                </div>

                            </div>

                        </div>


                        <!-- ACTIONS -->

                        <div
                            class="flex md:flex-col gap-2 justify-center w-full md:w-auto"
                        >

                            <button
                                type="button"
                                class="edit-upload-btn px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
                            >

                                <i class="fa-solid fa-pen-to-square"></i>

                                Edit

                            </button>


                            <button
                                type="button"
                                class="delete-upload-btn px-3 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
                            >

                                <i class="fa-solid fa-trash"></i>

                                Delete

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>


        <!--
        |--------------------------------------------------------------------------
        | IMAGES TAB
        |--------------------------------------------------------------------------
        -->

        <div
            id="images-tab"
            class="tab-content space-y-4 hidden"
        >

            <?php if (empty($images)): ?>

                <div
                    class="bg-white border border-gray-200 rounded-xl p-10 text-center"
                >

                    <div
                        class="w-16 h-16 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center mx-auto mb-4"
                    >

                        <i
                            class="fa-solid fa-image text-xl"
                        ></i>

                    </div>

                    <h3
                        class="font-semibold text-gray-700"
                    >

                        No uploaded images

                    </h3>

                    <p
                        class="text-xs text-gray-400 mt-1"
                    >

                        You have not uploaded any images yet.

                    </p>

                </div>

            <?php else: ?>


                <?php foreach ($images as $post): ?>

                    <div
                        class="upload-item bg-white border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row gap-4 items-start justify-between shadow-sm"
                        data-post-id="<?= (int)$post['id'] ?>"
                    >


                        <!-- IMAGE -->

                        <div
                            class="media-preview-trigger w-full md:w-52 h-32 bg-gray-100 rounded-lg overflow-hidden relative flex-shrink-0"
                            data-media-type="image"
                            data-media-url="<?= htmlspecialchars(
                                $post['media_url'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            title="Click to preview"
                        >

                            <img
                                src="<?= htmlspecialchars(
                                    $post['media_url'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                class="w-full h-full object-cover pointer-events-none"
                                alt="Uploaded image"
                            >


                            <div
                                class="absolute top-2 left-2 bg-sky-500 text-white text-[10px] font-bold px-2 py-1 rounded"
                            >

                                UPLOADED IMAGE

                            </div>

                        </div>


                        <!-- INFORMATION -->

                        <div
                            class="flex-1 w-full min-w-0"
                        >

                            <div
                                class="flex items-center justify-between gap-2"
                            >

                                <span
                                    class="text-xs text-gray-400"
                                >

                                    <?= htmlspecialchars(
                                        $post['created_at']
                                    ) ?>

                                </span>

                                <span
                                    class="text-xs font-semibold px-2 py-1 bg-sky-50 rounded text-sky-600 uppercase"
                                >

                                    Image

                                </span>

                            </div>


                            <p
                                class="text-sm text-gray-800 mt-3 caption-display break-words"
                            >

                                <?= !empty($post['caption'])
                                    ? htmlspecialchars(
                                        $post['caption']
                                    )
                                    : 'No caption'
                                ?>

                            </p>


                            <div
                                class="edit-form hidden mt-3"
                            >

                                <textarea
                                    class="w-full text-xs p-3 border border-gray-300 rounded-lg focus:outline-none focus:border-sky-500 resize-none"
                                    rows="3"
                                ><?= htmlspecialchars(
                                    $post['caption'] ?? ''
                                ) ?></textarea>


                                <div
                                    class="flex gap-2 mt-2 justify-end"
                                >

                                    <button
                                        type="button"
                                        class="cancel-edit-btn px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200"
                                    >
                                        Cancel
                                    </button>

                                    <button
                                        type="button"
                                        class="save-edit-btn px-3 py-1.5 bg-sky-500 text-white text-xs rounded-lg hover:bg-sky-600"
                                    >
                                        Save
                                    </button>

                                </div>

                            </div>

                        </div>


                        <!-- ACTIONS -->

                        <div
                            class="flex md:flex-col gap-2 justify-center w-full md:w-auto"
                        >

                            <button
                                type="button"
                                class="edit-upload-btn px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
                            >

                                <i class="fa-solid fa-pen-to-square"></i>

                                Edit

                            </button>


                            <button
                                type="button"
                                class="delete-upload-btn px-3 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
                            >

                                <i class="fa-solid fa-trash"></i>

                                Delete

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </main>

</div>


<!--
|--------------------------------------------------------------------------
| MEDIA PREVIEW MODAL
|--------------------------------------------------------------------------
-->

<div
    id="media-preview-modal"
    class="fixed inset-0 z-[100] hidden items-center justify-center p-4"
>

    <div
        id="media-preview-container"
        class="relative max-w-6xl w-full flex items-center justify-center"
    >

        <button
            type="button"
            id="close-media-modal"
            class="absolute -top-12 right-0 md:right-2 w-10 h-10 rounded-full bg-white text-gray-800 hover:bg-sky-500 hover:text-white transition shadow-lg z-20"
        >

            <i class="fa-solid fa-xmark text-lg"></i>

        </button>


        <div
            id="media-preview-content"
            class="relative flex items-center justify-center bg-black rounded-xl overflow-hidden shadow-2xl"
        ></div>

    </div>

</div>


<!--
|--------------------------------------------------------------------------
| DELETE MODAL
|--------------------------------------------------------------------------
-->

<div
    id="delete-upload-modal"
    class="fixed inset-0 z-[110] flex items-center justify-center bg-black/50 backdrop-blur-sm hidden"
>

    <div
        class="bg-white rounded-2xl p-6 max-w-sm w-full mx-4 shadow-xl border border-gray-100 text-center"
    >

        <div
            class="w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-xl mx-auto mb-3"
        >

            <i class="fa-solid fa-triangle-exclamation"></i>

        </div>


        <h3
            class="text-base font-bold text-gray-900 mb-1"
        >

            Delete Upload

        </h3>


        <p
            class="text-xs text-gray-500 mb-6"
        >

            Are you sure you want to delete this upload?
            This action cannot be undone.

        </p>


        <div
            class="flex gap-3"
        >

            <button
                type="button"
                id="cancel-delete-upload"
                class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition"
            >

                Cancel

            </button>


            <button
                type="button"
                id="confirm-delete-upload"
                class="flex-1 px-4 py-2 bg-red-500 hover:bg-red-600 text-white text-xs font-semibold rounded-lg transition shadow-sm"
            >

                Delete

            </button>

        </div>

    </div>

</div>


<script>

$(function () {


/*
|--------------------------------------------------------------------------
| SIDEBAR
|--------------------------------------------------------------------------
*/

    function isMobileTablet() {

        return window.innerWidth <= 1023;

    }


    $('#lhs-toggle').on('click', function(e) {

        e.preventDefault();

        e.stopPropagation();

        const $sidebar =
            $('#lhs-sidebar');

        if (isMobileTablet()) {

            $sidebar.toggleClass(
                'sidebar-open'
            );

            $('#sidebar-overlay')
                .toggleClass(
                    'active',
                    $sidebar.hasClass(
                        'sidebar-open'
                    )
                );

        } else {

            $sidebar.toggleClass(
                'sidebar-collapsed'
            );

        }

    });


/*
|--------------------------------------------------------------------------
| CLOSE MOBILE SIDEBAR WHEN CLICKING OVERLAY
|--------------------------------------------------------------------------
*/

    $('#sidebar-overlay').on(
        'click',
        function() {

            if (isMobileTablet()) {

                $('#lhs-sidebar')
                    .removeClass(
                        'sidebar-open'
                    );

                $(this)
                    .removeClass(
                        'active'
                    );

            }

        }
    );


/*
|--------------------------------------------------------------------------
| CLOSE MOBILE SIDEBAR AFTER WINDOW RESIZE
|--------------------------------------------------------------------------
*/

    $(window).on('resize', function() {

        if (!isMobileTablet()) {

            $('#sidebar-overlay')
                .removeClass('active');

            $('#lhs-sidebar')
                .removeClass(
                    'sidebar-open'
                );

        } else {

            $('#lhs-sidebar')
                .removeClass(
                    'sidebar-collapsed'
                );

        }

    });


/*
|--------------------------------------------------------------------------
| TABS
|--------------------------------------------------------------------------
*/

    $('.tab-btn').on('click', function() {

        const target =
            $(this).data('target');

        $('.tab-btn')
            .removeClass('active');

        $(this)
            .addClass('active');

        $('.tab-content')
            .addClass('hidden');

        $('#' + target)
            .removeClass('hidden');

    });


/*
|--------------------------------------------------------------------------
| MEDIA MODAL
|--------------------------------------------------------------------------
*/

    function openMediaModal(
        mediaType,
        mediaUrl
    ) {

        const $modal =
            $('#media-preview-modal');

        const $content =
            $('#media-preview-content');

        $content.empty();


        if (mediaType === 'video') {

            const video =
                $('<video/>', {

                    controls: true,

                    autoplay: true,

                    playsinline: true

                });

            video.attr(
                'src',
                mediaUrl
            );

            video.attr(
                'controlsList',
                'nodownload'
            );

            video.addClass(
                'max-w-full max-h-[82vh] rounded-lg'
            );

            $content.append(video);

        } else if (mediaType === 'image') {

            const image =
                $('<img/>', {

                    src: mediaUrl,

                    alt: 'Uploaded image'

                });

            image.addClass(
                'max-w-full max-h-[82vh] object-contain rounded-lg'
            );

            $content.append(image);

        }

        $modal
            .removeClass('hidden')
            .addClass('flex');

        $('body').css(
            'overflow',
            'hidden'
        );

    }


/*
|--------------------------------------------------------------------------
| MEDIA CLICK
|--------------------------------------------------------------------------
*/

    $(document).on(
        'click',
        '.media-preview-trigger',
        function(e) {

            e.preventDefault();

            e.stopPropagation();

            const mediaType =
                $(this).attr(
                    'data-media-type'
                );

            const mediaUrl =
                $(this).attr(
                    'data-media-url'
                );

            openMediaModal(
                mediaType,
                mediaUrl
            );

        }
    );


/*
|--------------------------------------------------------------------------
| CLOSE MEDIA
|--------------------------------------------------------------------------
*/

    function closeMediaModal() {

        const $modal =
            $('#media-preview-modal');

        const $content =
            $('#media-preview-content');

        $content
            .find('video')
            .each(function() {

                try {

                    this.pause();

                    this.currentTime = 0;

                } catch(e) {}

            });

        $content.empty();

        $modal
            .addClass('hidden')
            .removeClass('flex');

        $('body').css(
            'overflow',
            ''
        );

    }


    $('#close-media-modal').on(
        'click',
        function() {

            closeMediaModal();

        }
    );


    $('#media-preview-modal').on(
        'click',
        function(e) {

            if (e.target === this) {

                closeMediaModal();

            }

        }
    );


/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

    $(document).on(
        'click',
        '.edit-upload-btn',
        function() {

            const $item =
                $(this).closest(
                    '.upload-item'
                );

            $item
                .find('.caption-display')
                .addClass('hidden');

            $item
                .find('.edit-form')
                .removeClass('hidden');

            $(this).hide();

        }
    );


/*
|--------------------------------------------------------------------------
| CANCEL EDIT
|--------------------------------------------------------------------------
*/

    $(document).on(
        'click',
        '.cancel-edit-btn',
        function() {

            const $item =
                $(this).closest(
                    '.upload-item'
                );

            $item
                .find('.caption-display')
                .removeClass('hidden');

            $item
                .find('.edit-form')
                .addClass('hidden');

            $item
                .find('.edit-upload-btn')
                .show();

        }
    );


/*
|--------------------------------------------------------------------------
| SAVE EDIT
|--------------------------------------------------------------------------
*/

    $(document).on(
        'click',
        '.save-edit-btn',
        function() {

            const $button =
                $(this);

            const $item =
                $button.closest(
                    '.upload-item'
                );

            const postId =
                $item.attr(
                    'data-post-id'
                );

            const newCaption =
                $item
                    .find('textarea')
                    .val()
                    .trim();

            $button
                .prop(
                    'disabled',
                    true
                )
                .text(
                    'Saving...'
                );

            $.ajax({

                url: 'uploads.php',

                type: 'POST',

                dataType: 'json',

                data: {

                    action: 'edit',

                    post_id: postId,

                    caption: newCaption

                },

                success: function(response) {

                    if (response.success) {

                        $item
                            .find(
                                '.caption-display'
                            )
                            .text(
                                response.caption ||
                                'No caption'
                            )
                            .removeClass(
                                'hidden'
                            );

                        $item
                            .find(
                                '.edit-form'
                            )
                            .addClass(
                                'hidden'
                            );

                        $item
                            .find(
                                '.edit-upload-btn'
                            )
                            .show();

                    } else {

                        alert(
                            response.message ||
                            'Failed to update caption.'
                        );

                    }

                },

                error: function() {

                    alert(
                        'Server connection error.'
                    );

                },

                complete: function() {

                    $button
                        .prop(
                            'disabled',
                            false
                        )
                        .text(
                            'Save'
                        );

                }

            });

        }
    );


/*
|--------------------------------------------------------------------------
| DELETE
|--------------------------------------------------------------------------
*/

    let currentUploadItem = null;

    let currentUploadId = null;


    $(document).on(
        'click',
        '.delete-upload-btn',
        function() {

            currentUploadItem =
                $(this).closest(
                    '.upload-item'
                );

            currentUploadId =
                currentUploadItem.attr(
                    'data-post-id'
                );

            $('#delete-upload-modal')
                .removeClass(
                    'hidden'
                );

        }
    );


/*
|--------------------------------------------------------------------------
| CANCEL DELETE
|--------------------------------------------------------------------------
*/

    $('#cancel-delete-upload').on(
        'click',
        function() {

            $('#delete-upload-modal')
                .addClass(
                    'hidden'
                );

            currentUploadItem = null;

            currentUploadId = null;

        }
    );


/*
|--------------------------------------------------------------------------
| DELETE CONFIRM
|--------------------------------------------------------------------------
*/

    $('#confirm-delete-upload').on(
        'click',
        function() {

            if (
                !currentUploadId ||
                !currentUploadItem
            ) {
                return;
            }

            const $button =
                $(this);

            $button
                .prop(
                    'disabled',
                    true
                )
                .text(
                    'Deleting...'
                );

            $.ajax({

                url: 'uploads.php',

                type: 'POST',

                dataType: 'json',

                data: {

                    action: 'delete',

                    post_id:
                        currentUploadId

                },

                success: function(response) {

                    if (response.success) {

                        const $item =
                            currentUploadItem;

                        const wasVideo =
                            $item.closest(
                                '#videos-tab'
                            ).length > 0;

                        const wasImage =
                            $item.closest(
                                '#images-tab'
                            ).length > 0;

                        $item.fadeOut(
                            250,
                            function() {

                                $(this).remove();


                                /*
                                |--------------------------------------------------------------------------
                                | VIDEO COUNT
                                |--------------------------------------------------------------------------
                                */

                                if (wasVideo) {

                                    const count =
                                        $('#videos-tab .upload-item')
                                        .length;

                                    $('#video-count')
                                        .text(
                                            count
                                        );

                                }


                                /*
                                |--------------------------------------------------------------------------
                                | IMAGE COUNT
                                |--------------------------------------------------------------------------
                                */

                                if (wasImage) {

                                    const count =
                                        $('#images-tab .upload-item')
                                        .length;

                                    $('#image-count')
                                        .text(
                                            count
                                        );

                                }


                                /*
                                |--------------------------------------------------------------------------
                                | EMPTY VIDEO
                                |--------------------------------------------------------------------------
                                */

                                if (
                                    $('#videos-tab .upload-item')
                                    .length === 0
                                ) {

                                    $('#videos-tab')
                                        .html(

                                            '<div class="bg-white border border-gray-200 rounded-xl p-10 text-center">' +

                                            '<div class="w-16 h-16 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center mx-auto mb-4">' +

                                            '<i class="fa-solid fa-video text-xl"></i>' +

                                            '</div>' +

                                            '<h3 class="font-semibold text-gray-700">No uploaded videos</h3>' +

                                            '<p class="text-xs text-gray-400 mt-1">You have not uploaded any videos yet.</p>' +

                                            '</div>'

                                        );

                                }


                                /*
                                |--------------------------------------------------------------------------
                                | EMPTY IMAGE
                                |--------------------------------------------------------------------------
                                */

                                if (
                                    $('#images-tab .upload-item')
                                    .length === 0
                                ) {

                                    $('#images-tab')
                                        .html(

                                            '<div class="bg-white border border-gray-200 rounded-xl p-10 text-center">' +

                                            '<div class="w-16 h-16 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center mx-auto mb-4">' +

                                            '<i class="fa-solid fa-image text-xl"></i>' +

                                            '</div>' +

                                            '<h3 class="font-semibold text-gray-700">No uploaded images</h3>' +

                                            '<p class="text-xs text-gray-400 mt-1">You have not uploaded any images yet.</p>' +

                                            '</div>'

                                        );

                                }

                            }
                        );

                    } else {

                        alert(
                            response.message ||
                            'Failed to delete upload.'
                        );

                    }

                },

                error: function() {

                    alert(
                        'Server connection error.'
                    );

                },

                complete: function() {

                    $('#delete-upload-modal')
                        .addClass(
                            'hidden'
                        );

                    currentUploadItem = null;

                    currentUploadId = null;

                    $button
                        .prop(
                            'disabled',
                            false
                        )
                        .text(
                            'Delete'
                        );

                }

            });

        }
    );


/*
|--------------------------------------------------------------------------
| ESCAPE KEY
|--------------------------------------------------------------------------
*/

    $(document).on(
        'keydown',
        function(e) {

            if (e.key === 'Escape') {

                closeMediaModal();

                $('#delete-upload-modal')
                    .addClass(
                        'hidden'
                    );

                if (isMobileTablet()) {

                    $('#lhs-sidebar')
                        .removeClass(
                            'sidebar-open'
                        );

                    $('#sidebar-overlay')
                        .removeClass(
                            'active'
                        );

                }

                currentUploadItem = null;

                currentUploadId = null;

            }

        }
    );

});

</script>

</body>
</html>