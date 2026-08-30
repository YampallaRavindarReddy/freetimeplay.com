<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass_code = trim($_POST['pass_code'] ?? '');
    $user_id = $_SESSION['user_id'];

    if (!empty($pass_code)) {
        // Check if code exists and is not already used
        $stmt = $pdo->prepare("SELECT * FROM playplay_passes WHERE pass_code = ? AND is_used = 0");
        $stmt->execute([$pass_code]);
        $pass = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pass) {
            try {
                // Mark pass code as used
                $updatePass = $pdo->prepare("UPDATE playplay_passes SET is_used = 1 WHERE id = ?");
                $updatePass->execute([$pass['id']]);

                // Update user subscription to active (1)
                $updateUser = $pdo->prepare("UPDATE playplay_users SET is_subscribed = 1 WHERE id = ?");
                $updateUser->execute([$user_id]);

                // Refresh session flag
                $_SESSION['is_subscribed'] = 1;

                header("Location: index.php?success=pass_activated");
                exit;
            } catch (\PDOException $e) {
                header("Location: index.php?pass_error=" . urlencode("Database error: " . $e->getMessage()));
                exit;
            }
        } else {
            header("Location: index.php?pass_error=" . urlencode("Invalid or already used pass code."));
            exit;
        }
    } else {
        header("Location: index.php?pass_error=" . urlencode("Please enter a pass code."));
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>