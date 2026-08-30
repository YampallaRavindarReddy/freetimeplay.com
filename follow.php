<?php
/**
 * ============================================================
 * FREETIMEPLAY.COM
 * follow.php
 *
 * Follows another user.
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
        'message' => 'You must be logged in.'
    ]);

    exit;
}


$followerId = (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| TARGET USER
|--------------------------------------------------------------------------
*/

$followingId = isset($_POST['user_id'])
    ? (int) $_POST['user_id']
    : 0;


if ($followingId <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid user ID.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| PREVENT SELF FOLLOW
|--------------------------------------------------------------------------
*/

if ($followerId === $followingId) {

    echo json_encode([
        'success' => false,
        'message' => 'You cannot follow yourself.'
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
    | CHECK TARGET USER
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT id
        FROM playplay_users
        WHERE id = ?
          AND account_status = 'active'
        LIMIT 1
    ");

    $stmt->execute([
        $followingId
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$user) {

        echo json_encode([
            'success' => false,
            'message' => 'User does not exist.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK EXISTING FOLLOW
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT id
        FROM playplay_follows

        WHERE follower_id = ?
          AND following_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $followerId,
        $followingId
    ]);


    if ($stmt->fetch()) {

        echo json_encode([
            'success' => true,
            'following' => true,
            'message' => 'Already following this user.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | INSERT FOLLOW
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        INSERT INTO playplay_follows
        (
            follower_id,
            following_id
        )
        VALUES
        (
            ?,
            ?
        )
    ");

    $stmt->execute([
        $followerId,
        $followingId
    ]);


    /*
    |--------------------------------------------------------------------------
    | SUCCESS
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => true,
        'following' => true,
        'message' => 'User followed successfully.'
    ]);

    exit;


} catch (PDOException $e) {


    error_log(
        'FREETIMEPLAY follow.php error: ' .
        $e->getMessage()
    );


    echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
    ]);

    exit;
}