<?php

session_start();

require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');


if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        'success' => false,
        'message' => 'Please login first.'
    ]);

    exit;

}


$userId = (int)$_SESSION['user_id'];

$postId = isset($_POST['post_id'])
    ? (int)$_POST['post_id']
    : 0;


if ($postId <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid post.'
    ]);

    exit;

}


try {

    /*
    |--------------------------------------------------------------------------
    | START TRANSACTION
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | CHECK POST
    |--------------------------------------------------------------------------
    */

    $postStmt = $pdo->prepare("
        SELECT id, user_id
        FROM playplay_posts
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $postStmt->execute([
        $postId
    ]);


    $post = $postStmt->fetch(
        PDO::FETCH_ASSOC
    );


    if (!$post) {

        $pdo->rollBack();

        echo json_encode([
            'success' => false,
            'message' => 'Post not found.'
        ]);

        exit;

    }


    /*
    |--------------------------------------------------------------------------
    | CHECK EXISTING FAN
    |--------------------------------------------------------------------------
    */

    $checkStmt = $pdo->prepare("
        SELECT id
        FROM playplay_fans
        WHERE user_id = ?
        AND post_id = ?
        LIMIT 1
        FOR UPDATE
    ");


    $checkStmt->execute([
        $userId,
        $postId
    ]);


    $existingFan =
        $checkStmt->fetch(
            PDO::FETCH_ASSOC
        );


    $isFan = false;


    /*
    |--------------------------------------------------------------------------
    | REMOVE FAN
    |--------------------------------------------------------------------------
    */

    if ($existingFan) {

        $deleteStmt = $pdo->prepare("
            DELETE FROM playplay_fans
            WHERE user_id = ?
            AND post_id = ?
        ");


        $deleteStmt->execute([
            $userId,
            $postId
        ]);


        /*
        |--------------------------------------------------------------------------
        | DECREMENT COUNT
        |--------------------------------------------------------------------------
        */

        $updateStmt = $pdo->prepare("
            UPDATE playplay_posts
            SET fans_count = GREATEST(
                COALESCE(fans_count, 0) - 1,
                0
            )
            WHERE id = ?
        ");


        $updateStmt->execute([
            $postId
        ]);


        $isFan = false;

    } else {

        /*
        |--------------------------------------------------------------------------
        | ADD FAN
        |--------------------------------------------------------------------------
        */

        $insertStmt = $pdo->prepare("
            INSERT INTO playplay_fans
            (
                user_id,
                post_id
            )
            VALUES
            (
                ?,
                ?
            )
        ");


        $insertStmt->execute([
            $userId,
            $postId
        ]);


        /*
        |--------------------------------------------------------------------------
        | INCREMENT FAN COUNT
        |--------------------------------------------------------------------------
        */

        $updateStmt = $pdo->prepare("
            UPDATE playplay_posts
            SET fans_count =
                COALESCE(fans_count, 0) + 1
            WHERE id = ?
        ");


        $updateStmt->execute([
            $postId
        ]);


        $isFan = true;

    }


    /*
    |--------------------------------------------------------------------------
    | GET UPDATED COUNT
    |--------------------------------------------------------------------------
    */

    $countStmt = $pdo->prepare("
        SELECT
            COALESCE(fans_count, 0) AS fans_count
        FROM playplay_posts
        WHERE id = ?
        LIMIT 1
    ");


    $countStmt->execute([
        $postId
    ]);


    $updatedPost =
        $countStmt->fetch(
            PDO::FETCH_ASSOC
        );


    $pdo->commit();


    echo json_encode([
        'success' => true,
        'is_fan' => $isFan,
        'fans_count' => (int)(
            $updatedPost['fans_count'] ?? 0
        )
    ]);


} catch (Exception $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }


    echo json_encode([
        'success' => false,
        'message' => 'Unable to update fan status.'
    ]);

}