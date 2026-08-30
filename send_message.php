<?php
/**
 * ================================================================
 * FREETIMEPLAY.COM
 * send_message.php
 *
 * Handles:
 *   - Send message
 *   - Edit message
 *   - Delete message
 * ================================================================
 */

session_start();

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=UTF-8');


/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPER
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


$loggedInUserId = (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| ACTION
|--------------------------------------------------------------------------
|
| Default action = send
|
*/

$action = strtolower(
    trim($_POST['action'] ?? 'send')
);


try {


    /*
    |--------------------------------------------------------------------------
    | SEND MESSAGE
    |--------------------------------------------------------------------------
    */

    if ($action === 'send') {

        $recipientId = (int) (
            $_POST['recipient_id'] ?? 0
        );

        $messageText = trim(
            $_POST['message'] ?? ''
        );


        /*
        |----------------------------------------------------------------------
        | VALIDATION
        |----------------------------------------------------------------------
        */

        if ($recipientId <= 0) {

            jsonResponse(
                false,
                'Invalid recipient.'
            );
        }


        if ($messageText === '') {

            jsonResponse(
                false,
                'Message cannot be empty.'
            );
        }


        if ($recipientId === $loggedInUserId) {

            jsonResponse(
                false,
                'You cannot message yourself.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | VERIFY RECIPIENT EXISTS
        |----------------------------------------------------------------------
        */

        $userCheck = $pdo->prepare("
            SELECT id
            FROM playplay_users
            WHERE id = ?
            LIMIT 1
        ");

        $userCheck->execute([
            $recipientId
        ]);


        if (!$userCheck->fetch()) {

            jsonResponse(
                false,
                'Recipient does not exist.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | INSERT MESSAGE
        |----------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            INSERT INTO playplay_messages
            (
                sender_id,
                recipient_id,
                message,
                created_at
            )
            VALUES
            (
                ?,
                ?,
                ?,
                NOW()
            )
        ");


        $stmt->execute([
            $loggedInUserId,
            $recipientId,
            $messageText
        ]);


        $messageId = (int) $pdo->lastInsertId();


        /*
        |----------------------------------------------------------------------
        | GET INSERTED MESSAGE
        |----------------------------------------------------------------------
        */

        $messageStmt = $pdo->prepare("
            SELECT
                id,
                sender_id,
                recipient_id,
                message,
                created_at
            FROM playplay_messages
            WHERE id = ?
            LIMIT 1
        ");

        $messageStmt->execute([
            $messageId
        ]);


        $newMessage =
            $messageStmt->fetch(
                PDO::FETCH_ASSOC
            );


        jsonResponse(
            true,
            'Message sent successfully!',
            [
                'message_id' => $messageId,
                'message_data' => $newMessage
            ]
        );
    }



    /*
    |--------------------------------------------------------------------------
    | EDIT MESSAGE
    |--------------------------------------------------------------------------
    */

    if ($action === 'edit') {

        $messageId = (int) (
            $_POST['message_id'] ?? 0
        );

        $newText = trim(
            $_POST['message'] ?? ''
        );


        /*
        |----------------------------------------------------------------------
        | VALIDATION
        |----------------------------------------------------------------------
        */

        if ($messageId <= 0) {

            jsonResponse(
                false,
                'Invalid message ID.'
            );
        }


        if ($newText === '') {

            jsonResponse(
                false,
                'Message cannot be empty.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | VERIFY OWNERSHIP
        |----------------------------------------------------------------------
        |
        | A user can edit ONLY a message that they sent.
        |
        */

        $checkStmt = $pdo->prepare("
            SELECT
                id,
                sender_id,
                recipient_id,
                message,
                created_at
            FROM playplay_messages
            WHERE id = ?
              AND sender_id = ?
            LIMIT 1
        ");

        $checkStmt->execute([
            $messageId,
            $loggedInUserId
        ]);


        $existingMessage =
            $checkStmt->fetch(
                PDO::FETCH_ASSOC
            );


        if (!$existingMessage) {

            jsonResponse(
                false,
                'Unauthorized or message not found.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | UPDATE
        |----------------------------------------------------------------------
        */

        $updateStmt = $pdo->prepare("
            UPDATE playplay_messages
            SET
                message = ?,
                is_edited = 1,
                updated_at = NOW()
            WHERE id = ?
              AND sender_id = ?
        ");


        $updateStmt->execute([
            $newText,
            $messageId,
            $loggedInUserId
        ]);


        /*
        |----------------------------------------------------------------------
        | GET UPDATED MESSAGE
        |----------------------------------------------------------------------
        */

        $updatedStmt = $pdo->prepare("
            SELECT
                id,
                sender_id,
                recipient_id,
                message,
                created_at,
                is_edited,
                updated_at
            FROM playplay_messages
            WHERE id = ?
            LIMIT 1
        ");

        $updatedStmt->execute([
            $messageId
        ]);


        $updatedMessage =
            $updatedStmt->fetch(
                PDO::FETCH_ASSOC
            );


        jsonResponse(
            true,
            'Message updated successfully!',
            [
                'message_id' => $messageId,
                'message_data' => $updatedMessage
            ]
        );
    }



    /*
    |--------------------------------------------------------------------------
    | DELETE MESSAGE
    |--------------------------------------------------------------------------
    */

    if ($action === 'delete') {

        $messageId = (int) (
            $_POST['message_id'] ?? 0
        );


        if ($messageId <= 0) {

            jsonResponse(
                false,
                'Invalid message ID.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | VERIFY OWNERSHIP
        |----------------------------------------------------------------------
        */

        $checkStmt = $pdo->prepare("
            SELECT id
            FROM playplay_messages
            WHERE id = ?
              AND sender_id = ?
            LIMIT 1
        ");

        $checkStmt->execute([
            $messageId,
            $loggedInUserId
        ]);


        if (!$checkStmt->fetch()) {

            jsonResponse(
                false,
                'Unauthorized or message not found.'
            );
        }


        /*
        |----------------------------------------------------------------------
        | DELETE
        |----------------------------------------------------------------------
        */

        $deleteStmt = $pdo->prepare("
            DELETE FROM playplay_messages
            WHERE id = ?
              AND sender_id = ?
        ");


        $deleteStmt->execute([
            $messageId,
            $loggedInUserId
        ]);


        if ($deleteStmt->rowCount() <= 0) {

            jsonResponse(
                false,
                'Message could not be deleted.'
            );
        }


        jsonResponse(
            true,
            'Message deleted successfully!',
            [
                'message_id' => $messageId
            ]
        );
    }



    /*
    |--------------------------------------------------------------------------
    | UNKNOWN ACTION
    |--------------------------------------------------------------------------
    */

    jsonResponse(
        false,
        'Unknown action.'
    );


} catch (PDOException $e) {

    error_log(
        'FREETIMEPLAY send_message.php error: ' .
        $e->getMessage()
    );


    jsonResponse(
        false,
        'Database error occurred.'
    );
}