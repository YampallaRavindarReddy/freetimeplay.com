<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'POST request required.'
    ]);
    exit;
}

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$postId = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

if (!$userId || !$postId) {
    echo json_encode([
        'success' => false,
        'message' => 'Login and a valid post are required.'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id
        FROM playplay_posts
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$postId]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        echo json_encode([
            'success' => false,
            'message' => 'Post not found.'
        ]);
        exit;
    }

    $creatorId = (int)$post['user_id'];

    if ($creatorId === $userId) {
        echo json_encode([
            'success' => false,
            'message' => 'You cannot apply this option to your own post.'
        ]);
        exit;
    }

    $check = $pdo->prepare("
    SELECT id FROM playplay_hardcore
    WHERE user_id = ? AND creator_id = ?
    LIMIT 1
");
$check->execute([$userId, $creatorId]);
$row = $check->fetch(PDO::FETCH_ASSOC);

if ($row) {
    $stmt = $pdo->prepare("DELETE FROM playplay_hardcore WHERE id = ?");
    $stmt->execute([(int)$row['id']]);
    $active = false;
} else {
    $stmt = $pdo->prepare("
        INSERT INTO playplay_hardcore (user_id, creator_id)
        VALUES (?, ?)
    ");
    $stmt->execute([$userId, $creatorId]);
    $active = true;
}

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM playplay_hardcore
    WHERE creator_id = ?
");
$stmt->execute([$creatorId]);
$count = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'active' => $active,
        'count' => $count
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error.'
    ]);
}
