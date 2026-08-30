<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}




$userId = $_SESSION['user_id'];
$plan = $_POST['plan'] ?? '1_day';

try {
    // Instantly set subscription to active
    $stmt = $pdo->prepare("UPDATE playplay_users SET is_subscribed = 1 WHERE id = ?");
    $stmt->execute([$userId]);

    // Update active session state
    $_SESSION['is_subscribed'] = 1;

    // Redirect straight to dashboard with no errors
    header("Location: index.php");
    exit;

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Razorpay sends 'razorpay_payment_id' upon successful payment completion
if (isset($_POST['razorpay_payment_id']) && !empty($_POST['razorpay_payment_id'])) {
    $payment_id = trim($_POST['razorpay_payment_id']);
    $plan = $_POST['plan'] ?? 'unknown';

    try {
        // Update database: set subscription flag to 1
        $stmt = $pdo->prepare("UPDATE playplay_users SET is_subscribed = 1 WHERE id = ?");
        $stmt->execute([$user_id]);

        // Update active session status
        $_SESSION['is_subscribed'] = 1;

        // Redirect to dashboard feed successfully
        header("Location: index.php?success=subscribed");
        exit;
    } catch (\PDOException $e) {
        die("Database update failed: " . $e->getMessage());
    }
} else {
    // If accessed without a valid payment ID
    header("Location: index.php?error=payment_failed");
    exit;
}
?>