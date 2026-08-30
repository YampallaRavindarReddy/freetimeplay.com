<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$commentId = $_POST['comment_id'] ?? 0;

if (!$commentId) {
    echo json_encode(['success' => false, 'message' => 'Invalid comment ID.']);
    exit;
}

try {
    // Verify that the comment belongs to the logged-in user
    $stmt = $pdo->prepare("SELECT * FROM playplay_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$commentId, $userId]);
    $comment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$comment) {
        echo json_encode(['success' => false, 'message' => 'Permission denied or comment not found.']);
        exit;
    }

    if ($action === 'delete') {
        $del = $pdo->prepare("DELETE FROM playplay_comments WHERE id = ?");
        $del->execute([$commentId]);

        echo json_encode(['success' => true, 'action' => 'delete']);
        exit;
    } 
    elseif ($action === 'edit') {
        $newText = trim($_POST['comment_text'] ?? '');
        if (empty($newText)) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE playplay_comments SET comment_text = ? WHERE id = ?");
        $upd->execute([$newText, $commentId]);

        echo json_encode([
            'success' => true,
            'action' => 'edit',
            'comment_text' => htmlspecialchars($newText)
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>