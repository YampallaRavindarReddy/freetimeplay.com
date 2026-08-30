<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) exit;

$userId = $_SESSION['user_id'];
$postId = $_POST['post_id'] ?? 0;

$check = $pdo->prepare("SELECT id FROM playplay_likes WHERE user_id = ? AND post_id = ?");
$check->execute([$userId, $postId]);

if ($check->rowCount() > 0) {
    $pdo->prepare("DELETE FROM playplay_likes WHERE user_id = ? AND post_id = ?")->execute([$userId, $postId]);
    $pdo->prepare("UPDATE playplay_posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?")->execute([$postId]);
    $liked = false;
} else {
    $pdo->prepare("INSERT INTO playplay_likes (user_id, post_id) VALUES (?, ?)")->execute([$userId, $postId]);
    $pdo->prepare("UPDATE playplay_posts SET likes_count = likes_count + 1 WHERE id = ?")->execute([$postId]);
    $liked = true;
}

$newCount = $pdo->prepare("SELECT likes_count FROM playplay_posts WHERE id = ?");
$newCount->execute([$postId]);
echo json_encode(['success' => true, 'liked' => $liked, 'likes_count' => $newCount->fetchColumn()]);