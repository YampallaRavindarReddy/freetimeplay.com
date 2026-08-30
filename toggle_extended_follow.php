<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$followerId = $_SESSION['user_id'];
$authorId = $_POST['author_id'] ?? 0;
$tier = $_POST['tier'] ?? 'follow'; // 'follow', 'fan', or 'hardcore_fan'

if (!$authorId || $followerId == $authorId) {
    echo json_encode(['success' => false, 'message' => 'Invalid user action.']);
    exit;
}

$allowedTiers = ['follow', 'fan', 'hardcore_fan'];
if (!in_array($tier, $allowedTiers)) {
    $tier = 'follow';
}

try {
    // Check if a relationship already exists between these users
    $check = $pdo->prepare("SELECT id, relation_type FROM playplay_follows WHERE follower_id = ? AND following_id = ?");
    $check->execute([$followerId, $authorId]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    $isFan = ($tier === 'fan') ? 1 : 0;
    $isHardcore = ($tier === 'hardcore_fan') ? 1 : 0;

    if ($existing) {
        // TOGGLE OPTION: If user clicks the exact same active tier, remove it (toggle off)
        if ($existing['relation_type'] === $tier) {
            $del = $pdo->prepare("DELETE FROM playplay_follows WHERE follower_id = ? AND following_id = ?");
            $del->execute([$followerId, $authorId]);
            echo json_encode(['success' => true, 'status' => 'removed', 'tier' => $tier]);
        } else {
            // Update to the newly selected tier and adjust flags
            $upd = $pdo->prepare("UPDATE playplay_follows SET relation_type = ?, is_fan = ?, is_hardcore_fan = ? WHERE follower_id = ? AND following_id = ?");
            $upd->execute([$tier, $isFan, $isHardcore, $followerId, $authorId]);
            echo json_encode(['success' => true, 'status' => 'updated', 'tier' => $tier]);
        }
    } else {
        // Insert new relationship record
        $ins = $pdo->prepare("INSERT INTO playplay_follows (follower_id, following_id, relation_type, is_fan, is_hardcore_fan) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$followerId, $authorId, $tier, $isFan, $isHardcore]);
        echo json_encode(['success' => true, 'status' => 'added', 'tier' => $tier]);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>