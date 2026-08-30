<?php
/**
 * ================================================================
 * FREETIMEPLAY.COM
 * unsubscribe.php
 * ================================================================
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to unsubscribe.'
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

try {
    // Attempt deletion with fallback column names
    try {
        $stmt = $pdo->prepare("
            DELETE FROM playplay_subscriptions 
            WHERE subscriber_id = ? AND subscribed_to_id = ?
        ");
        $stmt->execute([$subscriberId, $targetUserId]);
    } catch (Throwable $colError) {
        $stmt = $pdo->prepare("
            DELETE FROM playplay_subscriptions 
            WHERE subscriber_id = ? AND creator_id = ?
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
        'message' => 'Unsubscribed successfully.',
        'new_counts' => [
            'subscribers' => $subscribersCount
        ]
    ]);

} catch (Throwable $e) {
    error_log('FREETIMEPLAY unsubscribe error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
    ]);
}