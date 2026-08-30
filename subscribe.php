<?php
/**
 * ================================================================
 * FREETIMEPLAY.COM
 * subscribe.php
 * ================================================================
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to subscribe.'
    ]);
    exit;
}

$subscriberId = (int) $_SESSION['user_id'];
$targetUserId = (int) ($_POST['user_id'] ?? 0);

if ($targetUserId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid user ID.'
    ]);
    exit;
}

if ($subscriberId === $targetUserId) {
    echo json_encode([
        'success' => false,
        'message' => 'You cannot subscribe to yourself.'
    ]);
    exit;
}

try {
    // Check which column name your database uses ('subscribed_to_id' or 'creator_id')
    // We check and insert safely using a try-catch block fallback
    try {
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO playplay_subscriptions (subscriber_id, subscribed_to_id, created_at)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$subscriberId, $targetUserId]);
    } catch (Throwable $colError) {
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO playplay_subscriptions (subscriber_id, creator_id, created_at)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$subscriberId, $targetUserId]);
    }

    // Fetch updated subscriber count for the target profile
    $subscribersCount = 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE subscribed_to_id = ?");
        $stmt->execute([$targetUserId]);
        $subscribersCount = (int) $stmt->fetchColumn();
    } catch (Throwable $countErr) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM playplay_subscriptions WHERE creator_id = ?");
            $stmt->execute([$targetUserId]);
            $subscribersCount = (int) $stmt->fetchColumn();
        } catch (Throwable $countErr2) {
            $subscribersCount = 0;
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Subscribed successfully!',
        'new_counts' => [
            'subscribers' => $subscribersCount
        ]
    ]);

} catch (Throwable $e) {
    error_log('FREETIMEPLAY subscribe error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
    ]);
}