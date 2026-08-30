<?php
/**
 * ================================================================
 * FREETIMEPLAY.COM
 * profile.php
 *
 * Complete profile page
 *
 * FEATURES
 * ----------------------------------------------------------------
 * - Profile display & sidebar statistics aggregation
 * - Profile editing & avatar upload/URL handling
 * - Follow / Unfollow / Fan / Subscribe management
 * - Direct messaging history, send, edit, and delete
 * ================================================================
 */

session_start();

require_once __DIR__ . '/db.php';


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$loggedInUserId  = (int) $_SESSION['user_id'];
$current_user_id = $loggedInUserId; // Alias for sidebar compatibility

$successMsg = '';
$errorMsg   = '';


/*
|--------------------------------------------------------------------------
| SIDEBAR STATS & FOLLOWING USERS INITIALIZATION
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
    /* POSTS */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_posts WHERE user_id = ?");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['posts'] = (int) $stmt->fetchColumn();

    /* UPLOADS */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_posts WHERE user_id = ? AND media_type IN ('image', 'video')");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['uploads'] = (int) $stmt->fetchColumn();

    /* FOLLOWING */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE follower_id = ?");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['following'] = (int) $stmt->fetchColumn();

    /* FOLLOWERS */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_follows WHERE following_id = ?");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['followers'] = (int) $stmt->fetchColumn();

    /* FANS */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_fans WHERE fan_of_user_id = ?");
    $stmt->execute([$current_user_id]);
    $sidebar_stats['fans'] = (int) $stmt->fetchColumn();

    /* SUBSCRIBERS */
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE subscribed_to_id = ?");
        $stmt->execute([$current_user_id]);
        $sidebar_stats['subscribers'] = (int) $stmt->fetchColumn();
    } catch (Throwable $subscriptionError) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE creator_id = ?");
            $stmt->execute([$current_user_id]);
            $sidebar_stats['subscribers'] = (int) $stmt->fetchColumn();
        } catch (Throwable $subscriptionError2) {
            $sidebar_stats['subscribers'] = 0;
        }
    }
} catch (Throwable $e) {
    error_log('FREETIMEPLAY following sidebar error: ' . $e->getMessage());
}


/*
|--------------------------------------------------------------------------
| FETCH FOLLOWING USERS
|--------------------------------------------------------------------------
*/

$following_users = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id, u.username, u.full_name, u.avatar_url, u.is_online, u.last_active, u.is_subscribed,
            (SELECT p.media_url FROM playplay_posts p WHERE p.user_id = u.id AND p.media_type = 'image' ORDER BY p.created_at DESC LIMIT 1) AS latest_image,
            (SELECT COUNT(*) FROM playplay_posts p2 WHERE p2.user_id = u.id) AS post_count,
            (SELECT COUNT(*) FROM playplay_follows f2 WHERE f2.following_id = u.id) AS follower_count,
            (SELECT COUNT(*) FROM playplay_fans pf WHERE pf.user_id = ? AND pf.fan_of_user_id = u.id) AS is_fan,
            (SELECT COUNT(*) FROM playplay_subscriptions ps WHERE ps.subscriber_id = ? AND ps.subscribed_to_id = u.id) AS is_subscribed_to
        FROM playplay_follows f
        INNER JOIN playplay_users u ON u.id = f.following_id
        WHERE f.follower_id = ? AND u.account_status = 'active'
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
    $following_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                u.id, u.username, u.full_name, u.avatar_url, u.is_online, u.last_active, u.is_subscribed,
                (SELECT p.media_url FROM playplay_posts p WHERE p.user_id = u.id AND p.media_type = 'image' ORDER BY p.created_at DESC LIMIT 1) AS latest_image,
                (SELECT COUNT(*) FROM playplay_posts p2 WHERE p2.user_id = u.id) AS post_count,
                (SELECT COUNT(*) FROM playplay_follows f2 WHERE f2.following_id = u.id) AS follower_count,
                (SELECT COUNT(*) FROM playplay_fans pf WHERE pf.user_id = ? AND pf.fan_of_user_id = u.id) AS is_fan,
                (SELECT COUNT(*) FROM playplay_subscriptions ps WHERE ps.subscriber_id = ? AND ps.creator_id = u.id) AS is_subscribed_to
            FROM playplay_follows f
            INNER JOIN playplay_users u ON u.id = f.following_id
            WHERE f.follower_id = ? AND u.account_status = 'active'
            ORDER BY f.created_at DESC
        ");
        $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
        $following_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e2) {
        error_log('FREETIMEPLAY following users error: ' . $e2->getMessage());
        $following_users = [];
    }
}


/*
|--------------------------------------------------------------------------
| NORMALIZE USER DATA
|--------------------------------------------------------------------------
*/

$DEFAULT_AVATAR = 'assets/images/default-avatar.png';
function media_url($path, $default) {
    return !empty($path) ? $path : $default;
}

foreach ($following_users as &$u) {
    $u['id']                 = (int) ($u['id'] ?? 0);
    $u['username']           = trim((string) ($u['username'] ?? ''));
    $u['full_name']          = trim((string) ($u['full_name'] ?? ''));
    $u['avatar_url']         = media_url($u['avatar_url'] ?? '', $DEFAULT_AVATAR);
    $u['latest_image']       = media_url($u['latest_image'] ?? '', '');
    $u['post_count']         = (int) ($u['post_count'] ?? 0);
    $u['follower_count']     = (int) ($u['follower_count'] ?? 0);
    $u['is_online']          = (int) ($u['is_online'] ?? 0);
    $u['is_fan']             = (int) ($u['is_fan'] ?? 0);
    $u['is_subscribed_to']   = (int) ($u['is_subscribed_to'] ?? 0);
    $u['is_following']       = 1;
}
unset($u);

$following_count = count($following_users);



/*
|--------------------------------------------------------------------------
| DETERMINE PROFILE USER
|--------------------------------------------------------------------------
*/

$profileUserId = isset($_GET['id'])
    ? (int) $_GET['id']
    : $loggedInUserId;

if ($profileUserId <= 0) {
    $profileUserId = $loggedInUserId;
}


/*
|--------------------------------------------------------------------------
| FETCH PROFILE USER
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT *
        FROM playplay_users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        header("Location: profile.php");
        exit;
    }

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY profile fetch error: ' .
        $e->getMessage()
    );

    die("Database Error.");
}


/*
|--------------------------------------------------------------------------
| IS OWN PROFILE
|--------------------------------------------------------------------------
*/

$isOwnProfile =
    ($profileUserId === $loggedInUserId);


/*
|--------------------------------------------------------------------------
| PROFILE UPDATE
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $isOwnProfile
) {

    $fullName =
        trim($_POST['full_name'] ?? '');

    $username =
        trim($_POST['username'] ?? '');

    $bio =
        trim($_POST['bio'] ?? '');


    if (
        $fullName === '' ||
        $username === ''
    ) {

        $errorMsg =
            "Full name and username cannot be empty.";

    } else {

        try {

            /*
            |--------------------------------------------------------------
            | CHECK USERNAME
            |--------------------------------------------------------------
            */

            $usernameCheck = $pdo->prepare("
                SELECT id
                FROM playplay_users
                WHERE username = ?
                  AND id != ?
                LIMIT 1
            ");

            $usernameCheck->execute([
                $username,
                $loggedInUserId
            ]);


            if ($usernameCheck->fetch()) {

                $errorMsg =
                    "That username is already being used.";

            } else {

                /*
                |----------------------------------------------------------
                | UPDATE PROFILE
                |----------------------------------------------------------
                */

                $updateStmt = $pdo->prepare("
                    UPDATE playplay_users
                    SET
                        full_name = ?,
                        username = ?,
                        bio = ?
                    WHERE id = ?
                ");


                if (
                    $updateStmt->execute([
                        $fullName,
                        $username,
                        $bio,
                        $loggedInUserId
                    ])
                ) {

                    $_SESSION['username'] =
                        $username;

                    $successMsg =
                        "Profile updated successfully!";

                    $user['full_name'] =
                        $fullName;

                    $user['username'] =
                        $username;

                    $user['bio'] =
                        $bio;

                } else {

                    $errorMsg =
                        "Failed to update profile.";
                }
            }

        } catch (PDOException $e) {

            /*
            |--------------------------------------------------------------
            | FALLBACK UPDATE
            |--------------------------------------------------------------
            */

            try {

                $fallbackStmt = $pdo->prepare("
                    UPDATE playplay_users
                    SET
                        full_name = ?,
                        username = ?
                    WHERE id = ?
                ");

                $fallbackStmt->execute([
                    $fullName,
                    $username,
                    $loggedInUserId
                ]);

                $_SESSION['username'] =
                    $username;

                $user['full_name'] =
                    $fullName;

                $user['username'] =
                    $username;

                $successMsg =
                    "Profile updated successfully.";

            } catch (Exception $ex) {

                error_log(
                    'FREETIMEPLAY profile update error: ' .
                    $e->getMessage()
                );

                $errorMsg =
                    "Database error. Please try again.";
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| DEFAULT AVATAR
|--------------------------------------------------------------------------
*/

$defaultAvatar =
    'assets/images/default-avatar.png';

$avatarUrl =
    trim($user['avatar_url'] ?? '');

if ($avatarUrl === '') {

    $avatarUrl =
        $defaultAvatar;
}


/*
|--------------------------------------------------------------------------
| RELATIONSHIP STATUS
|--------------------------------------------------------------------------
*/

$isFollowing =
    false;

$isFan =
    false;

$isSubscribedToUser =
    false;


/*
|--------------------------------------------------------------------------
| FOLLOW STATUS
|--------------------------------------------------------------------------
*/

if (!$isOwnProfile) {

    try {

        $stmt = $pdo->prepare("
            SELECT id
            FROM playplay_follows
            WHERE follower_id = ?
              AND following_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $loggedInUserId,
            $profileUserId
        ]);

        $isFollowing =
            (bool) $stmt->fetch();

    } catch (PDOException $e) {

        error_log(
            'FREETIMEPLAY follow status error: ' .
            $e->getMessage()
        );
    }
}


/*
|--------------------------------------------------------------------------
| FAN STATUS
|--------------------------------------------------------------------------
*/

if (!$isOwnProfile) {

    try {

        $stmt = $pdo->prepare("
            SELECT id
            FROM playplay_fans
            WHERE fan_id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $loggedInUserId,
            $profileUserId
        ]);

        $isFan =
            (bool) $stmt->fetch();

    } catch (PDOException $e) {

        error_log(
            'FREETIMEPLAY fan status error: ' .
            $e->getMessage()
        );
    }
}


/*
|--------------------------------------------------------------------------
| SUBSCRIBE STATUS
|--------------------------------------------------------------------------
*/

if (!$isOwnProfile) {

    try {

        $stmt = $pdo->prepare("
            SELECT id
            FROM playplay_subscriptions
            WHERE subscriber_id = ?
              AND subscribed_to_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $loggedInUserId,
            $profileUserId
        ]);

        $isSubscribedToUser =
            (bool) $stmt->fetch();

    } catch (PDOException $e) {

        error_log(
            'FREETIMEPLAY subscription status error: ' .
            $e->getMessage()
        );
    }
}


/*
|--------------------------------------------------------------------------
| PROFILE COUNTS
|--------------------------------------------------------------------------
*/

$postCount        = 0;
$followersCount   = 0;
$followingCount   = 0;
$fansCount        = 0;
$subscribersCount = 0;


/*
|--------------------------------------------------------------------------
| POSTS COUNT
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_posts
        WHERE user_id = ?
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $postCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY posts count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| FOLLOWERS COUNT
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE following_id = ?
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $followersCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY followers count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| FOLLOWING COUNT
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE follower_id = ?
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $followingCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY following count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| FANS COUNT
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_fans
        WHERE user_id = ?
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $fansCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY fans count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| SUBSCRIBERS COUNT
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_subscriptions
        WHERE subscribed_to_id = ?
    ");

    $stmt->execute([
        $profileUserId
    ]);

    $subscribersCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY subscribers count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| LOGGED-IN USER FOLLOWING COUNT
|--------------------------------------------------------------------------
|
| IMPORTANT:
| This is the count displayed in the LHS sidebar.
|
*/

$loggedInFollowingCount = 0;

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE follower_id = ?
    ");

    $stmt->execute([
        $loggedInUserId
    ]);

    $loggedInFollowingCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY logged in following count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| LOGGED-IN USER FOLLOWERS COUNT
|--------------------------------------------------------------------------
*/

$loggedInFollowersCount = 0;

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE following_id = ?
    ");

    $stmt->execute([
        $loggedInUserId
    ]);

    $loggedInFollowersCount =
        (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY logged in followers count error: ' .
        $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| SAFE OUTPUT
|--------------------------------------------------------------------------
*/

$fullName = htmlspecialchars(
    $user['full_name'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$username = htmlspecialchars(
    $user['username'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$bioText = htmlspecialchars(
    $user['bio'] ?? 'No bio added yet.',
    ENT_QUOTES,
    'UTF-8'
);

$accountStatus = htmlspecialchars(
    $user['account_status'] ?? 'Active',
    ENT_QUOTES,
    'UTF-8'
);

$createdAt = htmlspecialchars(
    $user['created_at'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$avatarSafe = htmlspecialchars(
    $avatarUrl,
    ENT_QUOTES,
    'UTF-8'
);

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
    FREETIMEPLAY.COM - <?= $fullName ?>
</title>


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

body {
    background: #f9fafb;
}

.profile-stat:hover {
    background: #f0f9ff;
}


/*
|--------------------------------------------------------------------------
| MESSAGE EDIT BUTTON
|--------------------------------------------------------------------------
*/

.edit-msg-btn {
    background: #0284c7 !important;
    color: #ffffff !important;
}

.edit-msg-btn:hover {
    background: #0369a1 !important;
}


/*
|--------------------------------------------------------------------------
| MESSAGE CANCEL BUTTON
|--------------------------------------------------------------------------
|
| Same color as Edit button.
|
*/

.cancel-edit-btn {
    background: #0284c7 !important;
    color: #ffffff !important;
}

.cancel-edit-btn:hover {
    background: #0369a1 !important;
}


/*
|--------------------------------------------------------------------------
| MESSAGE SAVE BUTTON
|--------------------------------------------------------------------------
*/

.save-edit-btn {
    background: #0284c7 !important;
    color: #ffffff !important;
}

.save-edit-btn:hover {
    background: #0369a1 !important;
}


/*
|--------------------------------------------------------------------------
| MESSAGE DELETE
|--------------------------------------------------------------------------
*/

.delete-msg-btn {
    background: #ef4444 !important;
    color: #ffffff !important;
}

.delete-msg-btn:hover {
    background: #dc2626 !important;
}


/*
|--------------------------------------------------------------------------
| AJAX MESSAGE
|--------------------------------------------------------------------------
*/

#ajax-profile-message {
    animation: profileMessageIn .2s ease-out;
}

@keyframes profileMessageIn {

    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }

}


/*
|--------------------------------------------------------------------------
| BUTTON LOADING
|--------------------------------------------------------------------------
*/

.ajax-loading {
    opacity: .65;
    pointer-events: none;
}


/*
|--------------------------------------------------------------------------
| MOBILE SIDEBAR
|--------------------------------------------------------------------------
*/

@media (max-width: 767px) {

    #sidebar-container {
        width: 100%;
    }

}


/*
|--------------------------------------------------------------------------
| EDITING MESSAGE
|--------------------------------------------------------------------------
*/

.message-bubble.editing {
    max-width: 90%;
}


/*
|--------------------------------------------------------------------------
| MESSAGE INPUT
|--------------------------------------------------------------------------
*/

.edit-input {
    resize: vertical;
    min-height: 65px;
}


/*
|--------------------------------------------------------------------------
| MESSAGE TIMESTAMP
|--------------------------------------------------------------------------
*/

.message-time {
    word-break: break-word;
}

</style>

</head>


<body
    class="
        text-gray-900
        font-sans
        antialiased
        pb-16
    "
>


<!-- ================================================================
     HEADER
     ================================================================ -->

<header
    class="
        bg-white
        border-b
        border-gray-200
        sticky
        top-0
        z-50
    "
>

<div
    class="
        max-w-6xl
        mx-auto
        px-4
        py-3
        flex
        flex-wrap
        items-center
        justify-between
        gap-3
    "
>


<div
    class="
        flex
        items-center
        gap-3
    "
>

<button
    id="lhs-toggle"
    type="button"
    class="
        text-gray-700
        hover:text-sky-500
        md:hidden
    "
>

<i class="fa-solid fa-bars"></i>

</button>


<h1
    class="
        text-xl
        font-bold
        text-sky-500
        tracking-wide
    "
>
    FREETIMEPLAY.COM
</h1>

</div>


<!-- SEARCH BAR -->
<div class="w-full md:w-auto flex-1 max-w-md mx-auto">
    <form action="search.php" method="GET" class="relative flex items-center">
        <input 
            type="text" 
            name="q" 
            placeholder="Search posts, users, tags..." 
            value="<?= htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            class="w-full pl-9 pr-24 py-1.5 bg-gray-50 border border-gray-300 rounded-lg text-xs focus:outline-none focus:border-sky-500 transition"
        >
        <i class="fa-solid fa-magnifying-glass absolute left-3 text-gray-400 text-xs"></i>
        <button 
            type="submit" 
            class="absolute right-1 px-3 py-1 bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold rounded-md transition"
        >
            Search
        </button>
    </form>
</div>


<div
    class="
        flex
        items-center
        gap-2
    "
>

<span
    class="
        hidden
        sm:inline
        text-sm
        font-semibold
    "
>

Hello,

<?= htmlspecialchars(
    $_SESSION['username'] ?? '',
    ENT_QUOTES,
    'UTF-8'
) ?>

</span>


<a
    href="logout.php"
    class="
        px-3
        py-2
        text-sm
        text-red-600
        border
        border-red-300
        rounded-lg
        hover:bg-red-50
        transition
    "
>
    Logout
</a>

</div>

</div>

</header>



<!-- ================================================================
     MAIN LAYOUT
     ================================================================ -->

<div
    class="
        max-w-6xl
        mx-auto
        min-h-screen
        flex
    "
>


<!-- ================================================================
     LEFT SIDEBAR
     ================================================================ -->

<div
    id="sidebar-container"
    class="
        hidden
        md:block
    "
>

<?php include __DIR__ . '/aside.php'; ?>

</div>



<!-- ================================================================
     MAIN
     ================================================================ -->

<main
    class="
        flex-1
        max-w-xl
        mx-auto
        w-full
        p-4
        md:p-6
    "
>


<div
    class="
        bg-white
        border
        border-gray-200
        rounded-2xl
        shadow-sm
        p-6
        md:p-8
    "
>


<!-- ================================================================
     PROFILE HEADER
     ================================================================ -->

<div
    class="
        flex
        flex-col
        items-center
        text-center
        pb-6
        border-b
        border-gray-100
    "
>


<!-- AVATAR -->

<div
    class="
        relative
        w-24
        h-24
        mb-3
    "
>

<img
    id="profile-avatar-preview"
    src="<?= $avatarSafe ?>"
    alt="<?= $fullName ?>"
    class="
        w-24
        h-24
        rounded-full
        object-cover
        border-4
        border-sky-100
        shadow-sm
    "
    onerror="
        this.onerror=null;
        this.src='assets/images/default-avatar.png';
    "
>


<?php if ($isOwnProfile): ?>

<label
    for="avatar-file-input"
    class="
        absolute
        bottom-0
        right-0
        bg-sky-500
        text-white
        p-2
        rounded-full
        cursor-pointer
        hover:bg-sky-600
        shadow
        transition
    "
    title="Change Profile Picture"
>

<i class="fa-solid fa-camera text-xs"></i>

</label>


<input
    type="file"
    id="avatar-file-input"
    class="hidden"
    accept="image/*"
>

<?php endif; ?>

</div>


<h2
    class="
        text-xl
        font-bold
        text-gray-900
    "
>
    <?= $fullName ?>
</h2>


<p
    class="
        text-xs
        text-sky-600
        font-semibold
        mt-0.5
    "
>
    @<?= $username ?>
</p>


<p
    class="
        text-xs
        text-gray-600
        mt-2
        px-6
        italic
    "
    id="profile-bio-display"
>
    "<?= $bioText ?>"
</p>


<!-- SUBSCRIPTION STATUS -->

<span
    class="
        mt-2
        inline-flex
        items-center
        px-2.5
        py-0.5
        rounded-full
        text-xs
        font-medium
        <?= ((int)($user['is_subscribed'] ?? 0) === 1)
            ? 'bg-green-100 text-green-800'
            : 'bg-gray-100 text-gray-600'
        ?>
    "
>

<?= ((int)($user['is_subscribed'] ?? 0) === 1)
    ? 'Active Subscription'
    : 'Inactive Subscription'
?>

</span>



<!-- ================================================================
     FOLLOW / FAN / SUBSCRIBE
     ================================================================ -->

<?php if (!$isOwnProfile): ?>

<div
    class="
        w-full
        mt-5
        grid
        grid-cols-1
        sm:grid-cols-3
        gap-2
    "
>


<!-- FOLLOW -->

<button
    type="button"
    id="profile-follow-button"
    data-user-id="<?= $profileUserId ?>"
    data-following="<?= $isFollowing ? '1' : '0' ?>"
    class="
        px-4
        py-2.5
        rounded-lg
        text-sm
        font-semibold
        transition
        shadow-sm
        <?= $isFollowing
            ? 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            : 'bg-sky-500 text-white hover:bg-sky-600'
        ?>
    "
>

<i
    class="
        fa-solid
        <?= $isFollowing
            ? 'fa-user-minus'
            : 'fa-user-plus'
        ?>
        mr-1
    "
></i>


<span id="follow-button-text">

<?= $isFollowing
    ? 'Unfollow'
    : 'Follow'
?>

</span>

</button>



<!-- FAN -->

<button
    type="button"
    id="profile-fan-button"
    data-user-id="<?= $profileUserId ?>"
    class="
        px-4
        py-2.5
        rounded-lg
        text-sm
        font-semibold
        transition
        shadow-sm
        <?= $isFan
            ? 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            : 'bg-red-500 text-white hover:bg-red-600'
        ?>
    "
>

<i class="fa-solid fa-star mr-1"></i>

<span id="fan-button-text">

<?= $isFan
    ? 'Remove Fan'
    : 'Become Fan'
?>

</span>

</button>



<!-- SUBSCRIBE -->

<button
    type="button"
    id="profile-subscribe-button"
    data-user-id="<?= $profileUserId ?>"
    class="
        px-4
        py-2.5
        rounded-lg
        text-sm
        font-semibold
        transition
        shadow-sm
        <?= $isSubscribedToUser
            ? 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            : 'bg-green-500 text-white hover:bg-green-600'
        ?>
    "
>

<i class="fa-solid fa-bell mr-1"></i>

<span id="subscribe-button-text">

<?= $isSubscribedToUser
    ? 'Unsubscribe'
    : 'Subscribe'
?>

</span>

</button>

</div>

<?php endif; ?>



<!-- ================================================================
     AVATAR URL
     ================================================================ -->

<?php if ($isOwnProfile): ?>

<div
    class="
        w-full
        mt-4
        pt-3
        border-t
        border-gray-100
        text-left
    "
>

<label
    class="
        block
        text-[11px]
        font-semibold
        text-gray-500
        mb-1
    "
>
    Or Update Avatar via Image URL
</label>


<form
    id="avatar-url-form"
    class="flex gap-2"
>

<input
    type="url"
    id="avatar-url-input"
    placeholder="https://example.com/image.jpg"
    class="
        flex-1
        text-xs
        px-3
        py-1.5
        border
        border-gray-300
        rounded-lg
        focus:outline-none
        focus:border-sky-500
    "
>


<button
    type="submit"
    class="
        bg-sky-500
        hover:bg-sky-600
        text-white
        text-xs
        font-semibold
        px-3
        py-1.5
        rounded-lg
        transition
    "
>
    Update URL
</button>

</form>

</div>

<?php endif; ?>

</div>



<!-- ================================================================
     SERVER MESSAGE
     ================================================================ -->

<?php if (!empty($successMsg)): ?>

<div
    class="
        bg-green-100
        border
        border-green-400
        text-green-700
        px-4
        py-3
        rounded-lg
        mt-6
        text-xs
    "
>

<?= htmlspecialchars(
    $successMsg,
    ENT_QUOTES,
    'UTF-8'
) ?>

</div>

<?php endif; ?>


<?php if (!empty($errorMsg)): ?>

<div
    class="
        bg-red-100
        border
        border-red-400
        text-red-700
        px-4
        py-3
        rounded-lg
        mt-6
        text-xs
    "
>

<?= htmlspecialchars(
    $errorMsg,
    ENT_QUOTES,
    'UTF-8'
) ?>

</div>

<?php endif; ?>



<!-- ================================================================
     PROFILE COUNTS
     ================================================================ -->

<div
    class="
        grid
        grid-cols-2
        sm:grid-cols-5
        border-b
        border-gray-100
        py-5
        mt-2
    "
>


<!-- POSTS -->

<a
    href="posts.php?user_id=<?= $profileUserId ?>"
    class="
        profile-stat
        p-2
        text-center
        transition
        rounded-lg
    "
>

<div
    id="profile-posts-count"
    class="text-lg font-bold text-gray-900"
>
    <?= $postCount ?>
</div>

<div class="text-[11px] text-gray-500">
    Posts
</div>

</a>



<!-- FOLLOWERS -->

<a
    href="followers.php?user_id=<?= $profileUserId ?>"
    class="
        profile-stat
        p-2
        text-center
        transition
        rounded-lg
    "
>

<div
    id="profile-followers-count"
    class="text-lg font-bold text-gray-900"
>
    <?= $followersCount ?>
</div>

<div class="text-[11px] text-gray-500">
    Followers
</div>

</a>



<!-- FOLLOWING -->

<a
    href="following.php?user_id=<?= $profileUserId ?>"
    class="
        profile-stat
        p-2
        text-center
        transition
        rounded-lg
    "
>

<div
    id="profile-following-count"
    class="text-lg font-bold text-gray-900"
>
    <?= $followingCount ?>
</div>

<div class="text-[11px] text-gray-500">
    Following
</div>

</a>



<!-- FANS -->

<a
    href="fans.php?user_id=<?= $profileUserId ?>"
    class="
        profile-stat
        p-2
        text-center
        transition
        rounded-lg
    "
>

<div
    id="profile-fans-count"
    class="text-lg font-bold text-gray-900"
>
    <?= $fansCount ?>
</div>

<div class="text-[11px] text-gray-500">
    Fans
</div>

</a>



<!-- SUBSCRIBERS -->

<a
    href="subscribers.php?user_id=<?= $profileUserId ?>"
    class="
        profile-stat
        p-2
        text-center
        transition
        rounded-lg
    "
>

<div
    id="profile-subscribers-count"
    class="text-lg font-bold text-gray-900"
>
    <?= $subscribersCount ?>
</div>

<div class="text-[11px] text-gray-500">
    Subscribers
</div>

</a>

</div>



<!-- ================================================================
     DIRECT MESSAGE
     ================================================================ -->

<?php if (!$isOwnProfile): ?>

<div
    class="
        mt-6
        border
        border-gray-200
        rounded-xl
        p-4
        bg-gray-50
    "
>

<h3
    class="
        text-xs
        font-bold
        text-gray-700
        mb-2
        flex
        items-center
        gap-1.5
    "
>

<i
    class="
        fa-solid
        fa-comment-sms
        text-sky-500
    "
></i>

Conversation with <?= $fullName ?>

</h3>


<div
    id="chat-history-box"
    class="
        h-48
        overflow-y-auto
        mb-3
        p-3
        bg-white
        border
        border-gray-200
        rounded-lg
        space-y-2
        text-xs
        flex
        flex-col
    "
>

<div
    class="
        text-center
        text-gray-400
        my-auto
    "
>
    Loading message history...
</div>

</div>


<form
    id="profile-chat-form"
    class="space-y-2"
>

<input
    type="hidden"
    id="chat-recipient-id"
    value="<?= $profileUserId ?>"
>


<textarea
    id="chat-message-input"
    rows="2"
    placeholder="Type your reply here..."
    required
    class="
        w-full
        px-3
        py-2
        border
        border-gray-300
        rounded-lg
        text-xs
        focus:outline-none
        focus:border-sky-500
        bg-white
    "
></textarea>


<div class="flex justify-end">

<button
    type="submit"
    class="
        bg-sky-500
        hover:bg-sky-600
        text-white
        text-xs
        font-semibold
        px-4
        py-1.5
        rounded-lg
        transition
        shadow-sm
    "
>

<i class="fa-solid fa-paper-plane mr-1"></i>

Send Reply

</button>

</div>

</form>

</div>

<?php endif; ?>



<!-- ================================================================
     OWN PROFILE EDIT
     ================================================================ -->

<?php if ($isOwnProfile): ?>

<form
    action="profile.php"
    method="POST"
    class="space-y-4 mt-6"
>


<div>

<label
    class="
        block
        text-xs
        font-semibold
        text-gray-600
        mb-1
    "
>
    Full Name
</label>

<input
    type="text"
    name="full_name"
    value="<?= htmlspecialchars(
        $user['full_name'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    required
    class="
        w-full
        px-3
        py-2
        border
        border-gray-300
        rounded-lg
        text-sm
        focus:outline-none
        focus:border-sky-500
        transition
    "
>

</div>



<div>

<label
    class="
        block
        text-xs
        font-semibold
        text-gray-600
        mb-1
    "
>
    Username
</label>

<input
    type="text"
    name="username"
    value="<?= htmlspecialchars(
        $user['username'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    required
    class="
        w-full
        px-3
        py-2
        border
        border-gray-300
        rounded-lg
        text-sm
        focus:outline-none
        focus:border-sky-500
        transition
    "
>

</div>



<div>

<label
    class="
        block
        text-xs
        font-semibold
        text-gray-600
        mb-1
    "
>
    Bio / Status Message
</label>

<textarea
    name="bio"
    rows="2"
    class="
        w-full
        px-3
        py-2
        border
        border-gray-300
        rounded-lg
        text-sm
        focus:outline-none
        focus:border-sky-500
        transition
    "
><?php echo htmlspecialchars($user['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

</div>



<div>

<label
    class="
        block
        text-xs
        font-semibold
        text-gray-600
        mb-1
    "
>
    Account Status
</label>

<input
    type="text"
    disabled
    value="<?= $accountStatus ?>"
    class="
        w-full
        px-3
        py-2
        border
        border-gray-200
        bg-gray-50
        rounded-lg
        text-sm
        text-gray-500
        cursor-not-allowed
    "
>

</div>



<div>

<label
    class="
        block
        text-xs
        font-semibold
        text-gray-600
        mb-1
    "
>
    Member Since
</label>

<input
    type="text"
    disabled
    value="<?= $createdAt ?>"
    class="
        w-full
        px-3
        py-2
        border
        border-gray-200
        bg-gray-50
        rounded-lg
        text-sm
        text-gray-500
        cursor-not-allowed
    "
>

</div>



<button
    type="submit"
    class="
        w-full
        bg-sky-500
        hover:bg-sky-600
        text-white
        font-semibold
        py-2.5
        rounded-lg
        text-sm
        transition
        shadow-sm
        mt-4
    "
>
    Save Changes
</button>

</form>

<?php else: ?>

<div
    class="
        mt-6
        p-4
        rounded-xl
        bg-gray-50
        border
        border-gray-100
    "
>

<div
    class="
        flex
        items-center
        gap-2
        text-gray-600
    "
>

<i
    class="
        fa-solid
        fa-circle-info
        text-sky-500
    "
></i>

<span
    class="
        text-xs
        font-medium
    "
>
    You are viewing <?= $fullName ?>'s profile.
</span>

</div>

</div>

<?php endif; ?>


</div>

</main>

</div>



<script>

$(document).ready(function () {


/*
|--------------------------------------------------------------------------
| SIDEBAR MOBILE TOGGLE
|--------------------------------------------------------------------------
*/

$('#lhs-toggle').on('click', function () {

    $('#sidebar-container').toggleClass('hidden');

});



/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/

function escapeHtml(value) {

    return $('<div>')
        .text(
            value == null
                ? ''
                : String(value)
        )
        .html();

}



/*
|--------------------------------------------------------------------------
| GET NUMERIC COUNT
|--------------------------------------------------------------------------
*/

function getCount(selector) {

    const element =
        $(selector).first();

    if (!element.length) {
        return 0;
    }

    let value =
        parseInt(
            element.text().replace(/[^\d-]/g, ''),
            10
        );

    if (isNaN(value)) {
        value = 0;
    }

    return value;
}



/*
|--------------------------------------------------------------------------
| SET COUNT EVERYWHERE
|--------------------------------------------------------------------------
*/

function setCount(selectors, value) {

    value = parseInt(value, 10);

    if (isNaN(value)) {
        value = 0;
    }

    if (value < 0) {
        value = 0;
    }

    selectors.forEach(function (selector) {

        $(selector).each(function () {

            $(this).text(value);

        });

    });

}



/*
|--------------------------------------------------------------------------
| UPDATE COUNTS
|--------------------------------------------------------------------------
*/

function updateCounts(counts) {

    if (!counts) {
        return;
    }


    /*
    |----------------------------------------------------------------------
    | POSTS
    |----------------------------------------------------------------------
    */

    if (
        counts.posts !== undefined &&
        counts.posts !== null
    ) {

        setCount(
            [
                '#profile-posts-count',
                '#aside-posts-count',
                '.aside-posts-count',
                '[data-stat="posts"]'
            ],
            counts.posts
        );

    }


    /*
    |----------------------------------------------------------------------
    | FOLLOWERS
    |----------------------------------------------------------------------
    */

    if (
        counts.followers !== undefined &&
        counts.followers !== null
    ) {

        setCount(
            [
                '#profile-followers-count'
            ],
            counts.followers
        );

    }


    /*
    |----------------------------------------------------------------------
    | FOLLOWING
    |----------------------------------------------------------------------
    */

    if (
        counts.following !== undefined &&
        counts.following !== null
    ) {

        setCount(
            [
                '#profile-following-count'
            ],
            counts.following
        );

    }


    /*
    |----------------------------------------------------------------------
    | FANS
    |----------------------------------------------------------------------
    */

    if (
        counts.fans !== undefined &&
        counts.fans !== null
    ) {

        setCount(
            [
                '#profile-fans-count'
            ],
            counts.fans
        );

    }


    /*
    |----------------------------------------------------------------------
    | SUBSCRIBERS
    |----------------------------------------------------------------------
    */

    if (
        counts.subscribers !== undefined &&
        counts.subscribers !== null
    ) {

        setCount(
            [
                '#profile-subscribers-count'
            ],
            counts.subscribers
        );

    }


    /*
    |----------------------------------------------------------------------
    | LOGGED-IN FOLLOWING
    |----------------------------------------------------------------------
    */

    if (
        counts.my_following !== undefined &&
        counts.my_following !== null
    ) {

        setCount(
            [
                '#aside-following-count',
                '.aside-following-count',
                '[data-stat="following"]'
            ],
            counts.my_following
        );

    }

}



/*
|--------------------------------------------------------------------------
| SHOW AJAX MESSAGE
|--------------------------------------------------------------------------
*/

function showAjaxMessage(
    message,
    type = 'error'
) {

    let boxClass =
        type === 'success'
            ? 'bg-green-100 border-green-400 text-green-700'
            : 'bg-red-100 border-red-400 text-red-700';


    const html = `

        <div
            id="ajax-profile-message"
            class="
                ${boxClass}
                border
                px-4
                py-3
                rounded-lg
                mt-4
                text-xs
            "
        >
            ${escapeHtml(message)}
        </div>

    `;


    $('#ajax-profile-message')
        .remove();


    $('.profile-stat')
        .first()
        .closest('.grid')
        .after(html);


    setTimeout(function () {

        $('#ajax-profile-message')
            .fadeOut(
                300,
                function () {
                    $(this).remove();
                }
            );

    }, 3000);

}



/*
|--------------------------------------------------------------------------
| REFRESH LHS FOLLOWING COUNT
|--------------------------------------------------------------------------
*/

function refreshMyFollowingCount() {

    $.ajax({

        url: 'get_follow_counts.php',

        type: 'GET',

        dataType: 'json',

        data: {
            user_id: <?= $loggedInUserId ?>
        },


        success: function (response) {

            if (
                response &&
                response.success
            ) {

                let count = null;


                if (
                    response.following !== undefined
                ) {

                    count =
                        response.following;

                } else if (
                    response.my_following !== undefined
                ) {

                    count =
                        response.my_following;

                } else if (
                    response.count !== undefined
                ) {

                    count =
                        response.count;

                } else if (
                    response.new_count !== undefined
                ) {

                    count =
                        response.new_count;

                }


                if (count !== null) {

                    setCount(
                        [
                            '#aside-following-count',
                            '.aside-following-count',
                            '[data-stat="following"]'
                        ],
                        count
                    );

                }

            }

        },

        error: function () {

            console.log(
                'Unable to refresh LHS following count.'
            );

        }

    });

}


/*
|--------------------------------------------------------------------------
| INITIAL LHS COUNT
|--------------------------------------------------------------------------
*/

refreshMyFollowingCount();



/*
|--------------------------------------------------------------------------
| MESSAGE VARIABLES
|--------------------------------------------------------------------------
*/

const recipientId =
    parseInt(
        $('#chat-recipient-id').val(),
        10
    );



/*
|--------------------------------------------------------------------------
| MESSAGE LOADING FLAG
|--------------------------------------------------------------------------
|
| Prevent automatic refresh from destroying an active edit form.
|
*/

let messageEditInProgress = false;



/*
|--------------------------------------------------------------------------
| RENDER MESSAGE HISTORY
|--------------------------------------------------------------------------
*/

function renderMessageHistory(messages, loggedInId) {

    const historyBox =
        $('#chat-history-box');


    historyBox.empty();


    if (
        !messages ||
        messages.length === 0
    ) {

        historyBox.html(
            '<div class="text-center text-gray-400 my-auto">' +
            'No messages yet. Start the conversation below!' +
            '</div>'
        );

        return;
    }


    messages.forEach(function (msg) {

        const messageId =
            parseInt(
                msg.id,
                10
            );


        const senderId =
            parseInt(
                msg.sender_id,
                10
            );


        const isMe =
            senderId === loggedInId;


        const alignClass =
            isMe
                ? 'ml-auto bg-sky-500 text-white rounded-l-lg rounded-tr-lg'
                : 'mr-auto bg-gray-100 text-gray-800 rounded-r-lg rounded-tl-lg';


        let actionButtons = '';


        if (isMe) {

            actionButtons = `

                <div
                    class="
                        message-actions
                        flex
                        items-center
                        gap-1.5
                        mt-1
                        justify-end
                    "
                >

                    <button
                        type="button"
                        class="
                            edit-msg-btn
                            px-1.5
                            py-0.5
                            rounded
                            text-[10px]
                            transition
                        "
                        data-msg-id="${messageId}"
                        title="Edit Message"
                    >
                        <i class="fa-solid fa-pen"></i>
                    </button>


                    <button
                        type="button"
                        class="
                            delete-msg-btn
                            px-1.5
                            py-0.5
                            rounded
                            text-[10px]
                            transition
                        "
                        data-msg-id="${messageId}"
                        title="Delete Message"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>

                </div>

            `;
        }


        const bubbleHtml = `

            <div
                class="
                    max-w-[75%]
                    px-3
                    py-2
                    ${alignClass}
                    shadow-sm
                    message-bubble
                "
                data-msg-id="${messageId}"
            >

                <div class="msg-content-text">

                    <p class="break-words">
                        ${escapeHtml(msg.message)}
                    </p>

                </div>


                <span
                    class="
                        block
                        text-[9px]
                        opacity-75
                        mt-0.5
                        text-right
                        message-time
                    "
                >
                    ${escapeHtml(msg.created_at)}
                </span>


                ${actionButtons}

            </div>

        `;


        historyBox.append(
            bubbleHtml
        );

    });


    historyBox.scrollTop(
        historyBox[0].scrollHeight
    );

}



/*
|--------------------------------------------------------------------------
| LOAD MESSAGE HISTORY
|--------------------------------------------------------------------------
*/

function loadMessageHistory(force = false) {

    if (!recipientId) {
        return;
    }


    /*
    |----------------------------------------------------------------------
    | Don't overwrite active edit form.
    |----------------------------------------------------------------------
    */

    if (
        messageEditInProgress &&
        !force
    ) {

        return;
    }


    $.ajax({

        url: 'get_messages.php',

        type: 'GET',

        dataType: 'json',

        data: {
            user_id: recipientId
        },


        success: function (response) {

            if (
                !response ||
                !response.success
            ) {

                return;
            }


            const loggedInId =
                parseInt(
                    response.logged_in_user_id,
                    10
                );


            renderMessageHistory(
                response.messages || [],
                loggedInId
            );

        },


        error: function () {

            console.log(
                'Unable to load message history.'
            );

        }

    });

}



if (recipientId) {

    loadMessageHistory();

    setInterval(
        function () {

            loadMessageHistory(false);

        },
        10000
    );

}



/*
|--------------------------------------------------------------------------
| DELETE MESSAGE
|--------------------------------------------------------------------------
|
| Uses:
|
| send_message.php
| action=delete
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.delete-msg-btn',
    function () {

        const button =
            $(this);


        const bubble =
            button.closest(
                '.message-bubble'
            );


        const msgId =
            parseInt(
                button.attr(
                    'data-msg-id'
                ),
                10
            );


        if (!msgId) {
            return;
        }


        if (
            !confirm(
                'Are you sure you want to delete this message?'
            )
        ) {
            return;
        }


        button.prop(
            'disabled',
            true
        );


        $.ajax({

            url: 'send_message.php',

            type: 'POST',

            dataType: 'json',

            data: {

                action:
                    'delete',

                message_id:
                    msgId

            },


            success: function (response) {

                if (
                    response &&
                    response.success
                ) {

                    bubble.fadeOut(
                        200,
                        function () {

                            $(this).remove();


                            if (
                                $('#chat-history-box .message-bubble').length === 0
                            ) {

                                $('#chat-history-box').html(
                                    '<div class="text-center text-gray-400 my-auto">' +
                                    'No messages yet. Start the conversation below!' +
                                    '</div>'
                                );

                            }

                        }
                    );


                    showAjaxMessage(
                        response.message ||
                        'Message deleted successfully.',
                        'success'
                    );

                } else {

                    showAjaxMessage(
                        response.message ||
                        'Failed to delete message.'
                    );


                    button.prop(
                        'disabled',
                        false
                    );

                }

            },


            error: function () {

                showAjaxMessage(
                    'Server connection error.'
                );


                button.prop(
                    'disabled',
                    false
                );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| EDIT MESSAGE
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.edit-msg-btn',
    function () {

        const button =
            $(this);


        const bubble =
            button.closest(
                '.message-bubble'
            );


        const msgId =
            parseInt(
                button.attr(
                    'data-msg-id'
                ),
                10
            );


        if (!msgId) {
            return;
        }


        /*
        |----------------------------------------------------------------------
        | If another message is currently being edited, cancel it first.
        |----------------------------------------------------------------------
        */

        $('.edit-form-wrapper').each(
            function () {

                const existingBubble =
                    $(this).closest(
                        '.message-bubble'
                    );


                restoreMessageBubble(
                    existingBubble
                );

            }
        );


        const currentText =
            bubble
                .find(
                    '.msg-content-text p'
                )
                .text();


        bubble
            .find(
                '.msg-content-text'
            )
            .hide();


        bubble
            .find(
                '.message-time'
            )
            .hide();


        bubble
            .find(
                '.message-actions'
            )
            .hide();


        bubble.addClass(
            'editing'
        );


        messageEditInProgress =
            true;


        const editFormHtml = `

            <div
                class="
                    edit-form-wrapper
                    mt-1
                    w-full
                "
            >

                <textarea
                    class="
                        w-full
                        p-2
                        text-xs
                        text-gray-800
                        rounded
                        border
                        border-gray-300
                        focus:outline-none
                        focus:border-sky-500
                        edit-input
                    "
                    rows="3"
                >${escapeHtml(currentText)}</textarea>


                <div
                    class="
                        flex
                        justify-end
                        gap-1
                        mt-1
                    "
                >

                    <!-- CANCEL -->

                    <button
                        type="button"
                        class="
                            cancel-edit-btn
                            px-2
                            py-0.5
                            rounded
                            text-[10px]
                            transition
                        "
                    >
                        <i class="fa-solid fa-xmark mr-1"></i>
                        Cancel
                    </button>


                    <!-- SAVE -->

                    <button
                        type="button"
                        class="
                            save-edit-btn
                            px-2
                            py-0.5
                            rounded
                            text-[10px]
                            transition
                        "
                        data-msg-id="${msgId}"
                    >
                        <i class="fa-solid fa-check mr-1"></i>
                        Save
                    </button>

                </div>

            </div>

        `;


        bubble.prepend(
            editFormHtml
        );


        bubble
            .find('.edit-input')
            .focus();


        /*
        |----------------------------------------------------------------------
        | Put cursor at end.
        |----------------------------------------------------------------------
        */

        const textarea =
            bubble.find(
                '.edit-input'
            )[0];


        if (textarea) {

            textarea.selectionStart =
                textarea.value.length;

            textarea.selectionEnd =
                textarea.value.length;
        }

    }
);



/*
|--------------------------------------------------------------------------
| RESTORE MESSAGE BUBBLE
|--------------------------------------------------------------------------
*/

function restoreMessageBubble(bubble) {

    if (!bubble || !bubble.length) {
        return;
    }


    bubble
        .find(
            '.edit-form-wrapper'
        )
        .remove();


    bubble
        .find(
            '.msg-content-text'
        )
        .show();


    bubble
        .find(
            '.message-time'
        )
        .show();


    bubble
        .find(
            '.message-actions'
        )
        .show();


    bubble.removeClass(
        'editing'
    );


    messageEditInProgress =
        false;

}



/*
|--------------------------------------------------------------------------
| CANCEL EDIT
|--------------------------------------------------------------------------
|
| Same sky-blue color as Edit button.
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.cancel-edit-btn',
    function () {

        const bubble =
            $(this).closest(
                '.message-bubble'
            );


        restoreMessageBubble(
            bubble
        );

    }
);



/*
|--------------------------------------------------------------------------
| SAVE EDITED MESSAGE
|--------------------------------------------------------------------------
|
| Uses:
|
| send_message.php
| action=edit
|--------------------------------------------------------------------------
*/

$(document).on(
    'click',
    '.save-edit-btn',
    function () {

        const saveButton =
            $(this);


        const bubble =
            saveButton.closest(
                '.message-bubble'
            );


        const msgId =
            parseInt(
                saveButton.attr(
                    'data-msg-id'
                ),
                10
            );


        const editInput =
            bubble.find(
                '.edit-input'
            );


        const newText =
            $.trim(
                editInput.val()
            );


        if (!msgId) {

            showAjaxMessage(
                'Invalid message.'
            );

            return;
        }


        if (!newText) {

            showAjaxMessage(
                'Message cannot be empty.'
            );

            editInput.focus();

            return;
        }


        saveButton.prop(
            'disabled',
            true
        );


        saveButton.addClass(
            'ajax-loading'
        );


        $.ajax({

            url: 'send_message.php',

            type: 'POST',

            dataType: 'json',

            data: {

                action:
                    'edit',

                message_id:
                    msgId,

                message:
                    newText

            },


            success: function (response) {

                if (
                    response &&
                    response.success
                ) {

                    /*
                    |----------------------------------------------------------
                    | Update visible message immediately.
                    |----------------------------------------------------------
                    */

                    bubble
                        .find(
                            '.msg-content-text p'
                        )
                        .text(
                            newText
                        );


                    /*
                    |----------------------------------------------------------
                    | Restore normal bubble.
                    |----------------------------------------------------------
                    */

                    restoreMessageBubble(
                        bubble
                    );


                    showAjaxMessage(
                        response.message ||
                        'Message updated successfully.',
                        'success'
                    );

                } else {

                    showAjaxMessage(
                        response.message ||
                        'Failed to update message.'
                    );


                    saveButton.prop(
                        'disabled',
                        false
                    );

                    saveButton.removeClass(
                        'ajax-loading'
                    );

                }

            },


            error: function () {

                showAjaxMessage(
                    'Server connection error.'
                );


                saveButton.prop(
                    'disabled',
                    false
                );


                saveButton.removeClass(
                    'ajax-loading'
                );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| SEND MESSAGE
|--------------------------------------------------------------------------
*/

$('#profile-chat-form').on(
    'submit',
    function (e) {

        e.preventDefault();


        const messageText =
            $.trim(
                $('#chat-message-input').val()
            );


        if (
            !recipientId ||
            !messageText
        ) {

            return;
        }


        const form =
            $(this);


        const submitBtn =
            form.find(
                'button[type="submit"]'
            );


        submitBtn.prop(
            'disabled',
            true
        );


        submitBtn.addClass(
            'ajax-loading'
        );


        $.ajax({

            url: 'send_message.php',

            type: 'POST',

            dataType: 'json',

            data: {

                action:
                    'send',

                recipient_id:
                    recipientId,

                message:
                    messageText

            },


            success: function (response) {

                if (
                    response &&
                    response.success
                ) {

                    $('#chat-message-input')
                        .val('');


                    /*
                    |----------------------------------------------------------
                    | Refresh messages immediately.
                    |----------------------------------------------------------
                    */

                    loadMessageHistory(
                        true
                    );


                } else {

                    showAjaxMessage(
                        response.message ||
                        'Failed to send message.'
                    );

                }

            },


            error: function () {

                showAjaxMessage(
                    'Messaging endpoint error.'
                );

            },


            complete: function () {

                submitBtn.prop(
                    'disabled',
                    false
                );


                submitBtn.removeClass(
                    'ajax-loading'
                );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| ENTER TO SEND
|--------------------------------------------------------------------------
|
| Enter sends message.
| Shift + Enter creates a new line.
|--------------------------------------------------------------------------
*/

$('#chat-message-input').on(
    'keydown',
    function (e) {

        if (
            e.key === 'Enter' &&
            !e.shiftKey
        ) {

            e.preventDefault();

            $('#profile-chat-form')
                .trigger('submit');

        }

    }
);



/*
|--------------------------------------------------------------------------
| FOLLOW / UNFOLLOW
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Keep this logic because it updates:
|
| 1. Profile Followers
| 2. LHS Following
| 3. Server-authoritative LHS Following count
|--------------------------------------------------------------------------
*/

$('#profile-follow-button').on(
    'click',
    function () {

        const button =
            $(this);


        const targetUserId =
            parseInt(
                button.attr(
                    'data-user-id'
                ),
                10
            );


        if (!targetUserId) {

            showAjaxMessage(
                'Invalid user.'
            );

            return;
        }


        const currentlyFollowing =
            button.attr(
                'data-following'
            ) === '1';


        const requestUrl =
            currentlyFollowing
                ? 'unfollow.php'
                : 'follow.php';


        button
            .prop(
                'disabled',
                true
            )
            .addClass(
                'ajax-loading'
            );


        $.ajax({

            url: requestUrl,

            type: 'POST',

            dataType: 'json',

            data: {

                user_id:
                    targetUserId

            },


            success: function (response) {

                console.log(
                    'FOLLOW RESPONSE:',
                    response
                );


                if (
                    response &&
                    response.success
                ) {

                    const nowFollowing =
                        !currentlyFollowing;


                    /*
                    |----------------------------------------------------------
                    | SAVE FOLLOW STATE
                    |----------------------------------------------------------
                    */

                    button.attr(
                        'data-following',
                        nowFollowing
                            ? '1'
                            : '0'
                    );


                    /*
                    |----------------------------------------------------------
                    | UPDATE BUTTON
                    |----------------------------------------------------------
                    */

                    if (nowFollowing) {

                        button
                            .removeClass(
                                'bg-sky-500 text-white hover:bg-sky-600'
                            )
                            .addClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            );


                        button
                            .find('i')
                            .removeClass(
                                'fa-user-plus'
                            )
                            .addClass(
                                'fa-user-minus'
                            );


                        $('#follow-button-text')
                            .text(
                                'Unfollow'
                            );

                    } else {

                        button
                            .removeClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            )
                            .addClass(
                                'bg-sky-500 text-white hover:bg-sky-600'
                            );


                        button
                            .find('i')
                            .removeClass(
                                'fa-user-minus'
                            )
                            .addClass(
                                'fa-user-plus'
                            );


                        $('#follow-button-text')
                            .text(
                                'Follow'
                            );

                    }


                    /*
                    |----------------------------------------------------------
                    | PROFILE FOLLOWERS COUNT
                    |----------------------------------------------------------
                    */

                    let currentProfileFollowers =
                        getCount(
                            '#profile-followers-count'
                        );


                    let newProfileFollowers =
                        nowFollowing
                            ? currentProfileFollowers + 1
                            : currentProfileFollowers - 1;


                    if (
                        response.new_counts &&
                        response.new_counts.followers !== undefined
                    ) {

                        newProfileFollowers =
                            parseInt(
                                response.new_counts.followers,
                                10
                            );

                    }


                    if (
                        isNaN(
                            newProfileFollowers
                        )
                    ) {

                        newProfileFollowers =
                            0;
                    }


                    if (
                        newProfileFollowers < 0
                    ) {

                        newProfileFollowers =
                            0;
                    }


                    setCount(
                        [
                            '#profile-followers-count'
                        ],
                        newProfileFollowers
                    );


                    /*
                    |----------------------------------------------------------
                    | PROFILE FOLLOWING COUNT
                    |----------------------------------------------------------
                    */

                    if (
                        response.new_counts &&
                        response.new_counts.following !== undefined
                    ) {

                        setCount(
                            [
                                '#profile-following-count'
                            ],
                            response.new_counts.following
                        );

                    }


                    /*
                    |----------------------------------------------------------
                    | LHS FOLLOWING COUNT
                    |----------------------------------------------------------
                    */

                    let currentLhsFollowing =
                        getCount(
                            '#aside-following-count'
                        );


                    if (
                        !$('#aside-following-count').length
                    ) {

                        currentLhsFollowing =
                            getCount(
                                '.aside-following-count'
                            );

                    }


                    if (
                        !$('.aside-following-count').length &&
                        !$('[data-stat="following"]').length
                    ) {

                        if (
                            response.new_counts &&
                            response.new_counts.my_following !== undefined
                        ) {

                            currentLhsFollowing =
                                parseInt(
                                    response.new_counts.my_following,
                                    10
                                );

                        }

                    }


                    if (
                        isNaN(
                            currentLhsFollowing
                        )
                    ) {

                        currentLhsFollowing =
                            0;
                    }


                    let newLhsFollowing =
                        nowFollowing
                            ? currentLhsFollowing + 1
                            : currentLhsFollowing - 1;


                    /*
                    |----------------------------------------------------------
                    | SERVER COUNT HAS PRIORITY
                    |----------------------------------------------------------
                    */

                    if (
                        response.new_counts &&
                        response.new_counts.my_following !== undefined
                    ) {

                        newLhsFollowing =
                            parseInt(
                                response.new_counts.my_following,
                                10
                            );

                    }


                    if (
                        response.new_counts &&
                        response.new_counts.following_count !== undefined
                    ) {

                        newLhsFollowing =
                            parseInt(
                                response.new_counts.following_count,
                                10
                            );

                    }


                    if (
                        isNaN(
                            newLhsFollowing
                        ) ||
                        newLhsFollowing < 0
                    ) {

                        newLhsFollowing =
                            0;
                    }


                    /*
                    |----------------------------------------------------------
                    | WRITE LHS COUNT
                    |----------------------------------------------------------
                    */

                    setCount(
                        [
                            '#aside-following-count',
                            '.aside-following-count',
                            '[data-stat="following"]'
                        ],
                        newLhsFollowing
                    );


                    /*
                    |----------------------------------------------------------
                    | FINAL DATABASE REFRESH
                    |----------------------------------------------------------
                    */

                    refreshMyFollowingCount();


                    showAjaxMessage(
                        response.message ||
                        (
                            nowFollowing
                                ? 'Followed successfully.'
                                : 'Unfollowed successfully.'
                        ),
                        'success'
                    );


                } else {

                    showAjaxMessage(
                        response.message ||
                        'Unable to update follow status.'
                    );

                }

            },


            error: function (
                xhr,
                status,
                error
            ) {

                console.error(
                    'FOLLOW AJAX ERROR:',
                    status,
                    error,
                    xhr.responseText
                );


                showAjaxMessage(
                    'Server connection error. Please try again.'
                );

            },


            complete: function () {

                button
                    .prop(
                        'disabled',
                        false
                    )
                    .removeClass(
                        'ajax-loading'
                    );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| BECOME FAN / REMOVE FAN
|--------------------------------------------------------------------------
*/

$('#profile-fan-button').on(
    'click',
    function () {

        const button =
            $(this);


        const targetUserId =
            parseInt(
                button.attr(
                    'data-user-id'
                ),
                10
            );


        if (!targetUserId) {

            showAjaxMessage(
                'Invalid user.'
            );

            return;
        }


        const currentlyFan =
            button
                .find('span')
                .text()
                .trim()
                .toLowerCase()
                .includes(
                    'remove'
                );


        button.prop(
            'disabled',
            true
        );


        const requestUrl =
            currentlyFan
                ? 'remove_fan.php'
                : 'become_fan.php';


        $.ajax({

            url: requestUrl,

            type: 'POST',

            dataType: 'json',

            data: {

                user_id:
                    targetUserId

            },


            success: function (response) {

                if (
                    response &&
                    response.success
                ) {

                    if (currentlyFan) {

                        button
                            .removeClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            )
                            .addClass(
                                'bg-red-500 text-white hover:bg-red-600'
                            );


                        $('#fan-button-text')
                            .text(
                                'Become Fan'
                            );

                    } else {

                        button
                            .removeClass(
                                'bg-red-500 text-white hover:bg-red-600'
                            )
                            .addClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            );


                        $('#fan-button-text')
                            .text(
                                'Remove Fan'
                            );

                    }


                    if (
                        response.new_counts
                    ) {

                        updateCounts(
                            response.new_counts
                        );

                    }


                    showAjaxMessage(
                        response.message ||
                        'Updated successfully.',
                        'success'
                    );


                } else {

                    showAjaxMessage(
                        response.message ||
                        'Unable to update fan status.'
                    );

                }

            },


            error: function () {

                showAjaxMessage(
                    'Server connection error. Please try again.'
                );

            },


            complete: function () {

                button.prop(
                    'disabled',
                    false
                );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| SUBSCRIBE / UNSUBSCRIBE
|--------------------------------------------------------------------------
*/

$('#profile-subscribe-button').on(
    'click',
    function () {

        const button =
            $(this);


        const targetUserId =
            parseInt(
                button.attr(
                    'data-user-id'
                ),
                10
            );


        if (!targetUserId) {

            showAjaxMessage(
                'Invalid user.'
            );

            return;
        }


        const currentlySubscribed =
            button
                .find('span')
                .text()
                .trim()
                .toLowerCase()
                .includes(
                    'unsubscribe'
                );


        button.prop(
            'disabled',
            true
        );


        const requestUrl =
            currentlySubscribed
                ? 'unsubscribe.php'
                : 'subscribe.php';


        $.ajax({

            url: requestUrl,

            type: 'POST',

            dataType: 'json',

            data: {

                user_id:
                    targetUserId

            },


            success: function (response) {

                if (
                    response &&
                    response.success
                ) {

                    if (currentlySubscribed) {

                        button
                            .removeClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            )
                            .addClass(
                                'bg-green-500 text-white hover:bg-green-600'
                            );


                        $('#subscribe-button-text')
                            .text(
                                'Subscribe'
                            );

                    } else {

                        button
                            .removeClass(
                                'bg-green-500 text-white hover:bg-green-600'
                            )
                            .addClass(
                                'bg-gray-100 text-gray-700 hover:bg-gray-200'
                            );


                        $('#subscribe-button-text')
                            .text(
                                'Unsubscribe'
                            );

                    }


                    if (
                        response.new_counts
                    ) {

                        updateCounts(
                            response.new_counts
                        );

                    }


                    showAjaxMessage(
                        response.message ||
                        'Updated successfully.',
                        'success'
                    );


                } else {

                    showAjaxMessage(
                        response.message ||
                        'Unable to update subscription.'
                    );

                }

            },


            error: function () {

                showAjaxMessage(
                    'Server connection error. Please try again.'
                );

            },


            complete: function () {

                button.prop(
                    'disabled',
                    false
                );

            }

        });

    }
);



/*
|--------------------------------------------------------------------------
| PROFILE PICTURE FILE UPLOAD
|--------------------------------------------------------------------------
*/

$('#avatar-file-input').on(
    'change',
    function () {

        const file =
            this.files[0];


        if (!file) {
            return;
        }


        const formData =
            new FormData();


        formData.append(
            'avatar_file',
            file
        );


        $.ajax({

            url:
                'update_profile_picture.php',

            type:
                'POST',

            data:
                formData,

            contentType:
                false,

            processData:
                false,

            dataType:
                'json',


            success:
                function (response) {

                    if (
                        response &&
                        response.success
                    ) {

                        $('#profile-avatar-preview')
                            .attr(
                                'src',
                                response.avatar_url +
                                '?t=' +
                                Date.now()
                            );


                        alert(
                            'Profile picture updated successfully!'
                        );

                    } else {

                        alert(
                            response.message ||
                            'Failed to update profile picture.'
                        );

                    }

                },


            error:
                function () {

                    alert(
                        'Server connection error.'
                    );

                }

        });

    }
);



/*
|--------------------------------------------------------------------------
| AVATAR URL UPDATE
|--------------------------------------------------------------------------
*/

$('#avatar-url-form').on(
    'submit',
    function (event) {

        event.preventDefault();


        const url =
            $.trim(
                $('#avatar-url-input').val()
            );


        if (!url) {
            return;
        }


        $.ajax({

            url:
                'update_profile_picture.php',

            type:
                'POST',

            dataType:
                'json',

            data: {

                avatar_url:
                    url

            },


            success:
                function (response) {

                    if (
                        response &&
                        response.success
                    ) {

                        $('#profile-avatar-preview')
                            .attr(
                                'src',
                                response.avatar_url +
                                '?t=' +
                                Date.now()
                            );


                        $('#avatar-url-input')
                            .val('');


                        alert(
                            'Profile picture updated successfully!'
                        );

                    } else {

                        alert(
                            response.message ||
                            'Failed to update profile picture.'
                        );

                    }

                },


            error:
                function () {

                    alert(
                        'Server connection error.'
                    );

                }

        });

    }
);


});

</script>

</body>

</html>