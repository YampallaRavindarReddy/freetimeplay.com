<?php
/**
 * ================================================================
 * FREETIMEPLAY.COM
 * get_messages.php
 *
 * Returns conversation messages between logged-in user
 * and selected user.
 * ================================================================
 */

session_start();

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=UTF-8');


/*
|--------------------------------------------------------------------------
| JSON RESPONSE
|--------------------------------------------------------------------------
*/

function jsonResponse($success, $message = '', $extra = [])
{
    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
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
    empty($_SESSION['user_id'])
) {

    jsonResponse(
        false,
        'Unauthorized access.'
    );
}


$loggedInUserId =
    (int) $_SESSION['user_id'];


$otherUserId =
    (int) ($_GET['user_id'] ?? 0);


if ($otherUserId <= 0) {

    jsonResponse(
        false,
        'Invalid user ID.'
    );
}


if ($otherUserId === $loggedInUserId) {

    jsonResponse(
        false,
        'Invalid conversation.'
    );
}


try {


    /*
    |--------------------------------------------------------------------------
    | VERIFY OTHER USER
    |--------------------------------------------------------------------------
    */

    $userCheck = $pdo->prepare("
        SELECT id
        FROM playplay_users
        WHERE id = ?
        LIMIT 1
    ");

    $userCheck->execute([
        $otherUserId
    ]);


    if (!$userCheck->fetch()) {

        jsonResponse(
            false,
            'User not found.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GET CONVERSATION
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            id,
            sender_id,
            recipient_id,
            message,
            created_at,
            is_edited,
            updated_at
        FROM playplay_messages

        WHERE
            (
                sender_id = ?
                AND recipient_id = ?
            )

            OR

            (
                sender_id = ?
                AND recipient_id = ?
            )

        ORDER BY
            created_at ASC,
            id ASC
    ");


    $stmt->execute([
        $loggedInUserId,
        $otherUserId,
        $otherUserId,
        $loggedInUserId
    ]);


    $messages =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    jsonResponse(
        true,
        '',
        [
            'messages' => $messages,
            'logged_in_user_id' =>
                $loggedInUserId,
            'other_user_id' =>
                $otherUserId
        ]
    );


} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY get_messages.php error: ' .
        $e->getMessage()
    );


    jsonResponse(
        false,
        'Database error occurred.'
    );
}