<?php
/**
 * ============================================================
 * FREETIMEPLAY.COM
 * become_fan.php
 *
 * Makes the logged-in user a FAN of another user.
 *
 * POST:
 * user_id = target user's ID
 *
 * Response:
 * {
 *     success: true,
 *     is_fan: true,
 *     message: "You are now a fan."
 * }
 * ============================================================
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', 0);
ini_set('log_errors', 1);


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['user_id']) ||
    empty($_SESSION['user_id'])
) {

    echo json_encode([
        'success' => false,
        'is_fan' => false,
        'message' => 'You must be logged in.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| LOGGED-IN USER
|--------------------------------------------------------------------------
*/

$currentUserId = (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| TARGET USER
|--------------------------------------------------------------------------
*/

$targetUserId = isset($_POST['user_id'])
    ? (int) $_POST['user_id']
    : 0;


/*
|--------------------------------------------------------------------------
| VALIDATE TARGET USER
|--------------------------------------------------------------------------
*/

if ($targetUserId <= 0) {

    echo json_encode([
        'success' => false,
        'is_fan' => false,
        'message' => 'Invalid user ID.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| PREVENT SELF FAN
|--------------------------------------------------------------------------
*/

if ($currentUserId === $targetUserId) {

    echo json_encode([
        'success' => false,
        'is_fan' => false,
        'message' => 'You cannot become your own fan.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/db.php';


try {

    /*
    |--------------------------------------------------------------------------
    | VERIFY TARGET USER EXISTS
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
        $targetUserId
    ]);

    $targetUser = $userStmt->fetch(PDO::FETCH_ASSOC);


    if (!$targetUser) {

        echo json_encode([
            'success' => false,
            'is_fan' => false,
            'message' => 'User does not exist.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK EXISTING FAN RELATIONSHIP
    |--------------------------------------------------------------------------
    */

    $checkStmt = $pdo->prepare("
        SELECT
            id
        FROM playplay_fans
        WHERE user_id = ?
          AND fan_of_user_id = ?
        LIMIT 1
    ");

    $checkStmt->execute([
        $currentUserId,
        $targetUserId
    ]);

    $existingFan = $checkStmt->fetch(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | ALREADY A FAN
    |--------------------------------------------------------------------------
    */

    if ($existingFan) {

        echo json_encode([
            'success' => true,
            'is_fan' => true,
            'message' => 'You are already a fan of this user.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | INSERT FAN
    |--------------------------------------------------------------------------
    |
    | post_id = 0 because this is a PROFILE-LEVEL fan relationship.
    |
    */

    $insertStmt = $pdo->prepare("
        INSERT INTO playplay_fans
        (
            user_id,
            fan_of_user_id,
            post_id
        )
        VALUES
        (
            ?,
            ?,
            0
        )
    ");

    $insertStmt->execute([
        $currentUserId,
        $targetUserId
    ]);


    /*
    |--------------------------------------------------------------------------
    | VERIFY INSERT
    |--------------------------------------------------------------------------
    */

    if ($insertStmt->rowCount() > 0) {

        echo json_encode([
            'success' => true,
            'is_fan' => true,
            'message' => 'You are now a fan of ' .
                         $targetUser['full_name'] . '.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | INSERT FAILED
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => false,
        'is_fan' => false,
        'message' => 'Unable to become a fan. Please try again.'
    ]);

    exit;


} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | DATABASE ERROR
    |--------------------------------------------------------------------------
    */

    error_log(
        'FREETIMEPLAY become_fan.php error: ' .
        $e->getMessage()
    );


    echo json_encode([
        'success' => false,
        'is_fan' => false,
        'message' => 'Database error. Please try again.'
    ]);

    exit;
}