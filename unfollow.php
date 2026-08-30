<?php
/**
 * ============================================================
 * FREETIMEPLAY.COM
 * unfollow.php
 *
 * Removes the logged-in user's follow relationship
 * with another user.
 *
 * Expected:
 * POST user_id = ID of the user to unfollow
 *
 * Returns JSON.
 * ============================================================
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
ini_set('log_errors', '1');


/*
|--------------------------------------------------------------------------
| HELPER FUNCTION
|--------------------------------------------------------------------------
*/

function jsonResponse(
    bool $success,
    string $message,
    bool $following = false,
    array $extra = []
) {
    echo json_encode(
        array_merge(
            [
                'success'   => $success,
                'following' => $following,
                'message'   => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['user_id']) ||
    !is_numeric($_SESSION['user_id']) ||
    (int)$_SESSION['user_id'] <= 0
) {
    jsonResponse(
        false,
        'You must be logged in.',
        false
    );
}


/*
|--------------------------------------------------------------------------
| LOGGED-IN USER
|--------------------------------------------------------------------------
*/

$followerId = (int)$_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| ONLY POST REQUESTS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(
        false,
        'Invalid request method.',
        false
    );
}


/*
|--------------------------------------------------------------------------
| GET TARGET USER ID
|--------------------------------------------------------------------------
*/

$followingId = 0;

if (isset($_POST['user_id'])) {
    $followingId = (int)$_POST['user_id'];
}


/*
|--------------------------------------------------------------------------
| VALIDATE TARGET USER
|--------------------------------------------------------------------------
*/

if ($followingId <= 0) {
    jsonResponse(
        false,
        'Invalid user ID.',
        false
    );
}


/*
|--------------------------------------------------------------------------
| PREVENT SELF UNFOLLOW
|--------------------------------------------------------------------------
*/

if ($followerId === $followingId) {
    jsonResponse(
        false,
        'You cannot unfollow yourself.',
        false
    );
}


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

try {

    require_once __DIR__ . '/db.php';


    /*
    |--------------------------------------------------------------------------
    | VERIFY PDO
    |--------------------------------------------------------------------------
    */

    if (!isset($pdo) || !($pdo instanceof PDO)) {

        error_log(
            'FREETIMEPLAY unfollow.php: PDO connection not available.'
        );

        jsonResponse(
            false,
            'Database connection error.',
            false
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK TARGET USER
    |--------------------------------------------------------------------------
    */

    $userStmt = $pdo->prepare("
        SELECT
            id,
            username,
            full_name
        FROM playplay_users
        WHERE id = ?
        LIMIT 1
    ");

    $userStmt->execute([
        $followingId
    ]);

    $targetUser = $userStmt->fetch(PDO::FETCH_ASSOC);


    if (!$targetUser) {

        jsonResponse(
            false,
            'User does not exist.',
            false
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK FOLLOW RELATIONSHIP
    |--------------------------------------------------------------------------
    */

    $checkStmt = $pdo->prepare("
        SELECT id
        FROM playplay_follows
        WHERE follower_id = ?
          AND following_id = ?
        LIMIT 1
    ");

    $checkStmt->execute([
        $followerId,
        $followingId
    ]);

    $existingFollow = $checkStmt->fetch(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | USER IS ALREADY NOT FOLLOWING
    |--------------------------------------------------------------------------
    |
    | This is treated as a successful state because the desired
    | final state is "not following".
    |
    */

    if (!$existingFollow) {

        /*
        |--------------------------------------------------------------------------
        | GET CURRENT FOLLOWER COUNT
        |--------------------------------------------------------------------------
        */

        $countStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM playplay_follows
            WHERE following_id = ?
        ");

        $countStmt->execute([
            $followingId
        ]);

        $followersCount = (int)$countStmt->fetchColumn();


        jsonResponse(
            true,
            'You are not following this user.',
            false,
            [
                'user_id'        => $followingId,
                'followers_count'=> $followersCount
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE FOLLOW RELATIONSHIP
    |--------------------------------------------------------------------------
    */

    $deleteStmt = $pdo->prepare("
        DELETE FROM playplay_follows
        WHERE follower_id = ?
          AND following_id = ?
        LIMIT 1
    ");

    $deleteStmt->execute([
        $followerId,
        $followingId
    ]);


    /*
    |--------------------------------------------------------------------------
    | VERIFY DELETE
    |--------------------------------------------------------------------------
    */

    if ($deleteStmt->rowCount() <= 0) {

        jsonResponse(
            false,
            'Unable to unfollow user.',
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GET UPDATED FOLLOWER COUNT
    |--------------------------------------------------------------------------
    */

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM playplay_follows
        WHERE following_id = ?
    ");

    $countStmt->execute([
        $followingId
    ]);

    $followersCount = (int)$countStmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | SUCCESS
    |--------------------------------------------------------------------------
    */

    jsonResponse(
        true,
        'User unfollowed successfully.',
        false,
        [
            'user_id'         => $followingId,
            'followers_count' => $followersCount
        ]
    );


} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | DATABASE ERROR
    |--------------------------------------------------------------------------
    */

    error_log(
        'FREETIMEPLAY unfollow.php PDO error: ' .
        $e->getMessage()
    );

    jsonResponse(
        false,
        'Database error. Please try again.',
        true
    );


} catch (Throwable $e) {

    /*
    |--------------------------------------------------------------------------
    | GENERAL ERROR
    |--------------------------------------------------------------------------
    */

    error_log(
        'FREETIMEPLAY unfollow.php error: ' .
        $e->getMessage()
    );

    jsonResponse(
        false,
        'Something went wrong. Please try again.',
        true
    );
}
