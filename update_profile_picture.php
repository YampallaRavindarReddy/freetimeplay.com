<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$avatarUrl = trim($_POST['avatar_url'] ?? '');

// Option A: If the user provided an image URL directly
if (!empty($avatarUrl)) {
    try {
        $stmt = $pdo->prepare("UPDATE playplay_users SET avatar_url = ? WHERE id = ?");
        $stmt->execute([$avatarUrl, $userId]);

        echo json_encode(['success' => true, 'avatar_url' => htmlspecialchars($avatarUrl)]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Option B: If the user uploaded an actual image file
if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['avatar_file']['tmp_name'];
    $fileName = $_FILES['avatar_file']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.']);
        exit;
    }

    // Create uploads folder if it doesn't exist
    $uploadFileDir = 'uploads/';
    if (!is_dir($uploadFileDir)) {
        mkdir($uploadFileDir, 0755, true);
    }

    $newFileName = 'user_' . $userId . '_' . time() . '.' . $fileExtension;
    $dest_path = $uploadFileDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $dest_path)) {
        // Save relative path to DB
        $dbPath = $dest_path;

        try {
            $stmt = $pdo->prepare("UPDATE playplay_users SET avatar_url = ? WHERE id = ?");
            $stmt->execute([$dbPath, $userId]);

            echo json_encode(['success' => true, 'avatar_url' => htmlspecialchars($dbPath)]);
            exit;
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error moving the uploaded file.']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'No image provided.']);
?>

<!-- Profile Picture Management Section -->
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 max-w-xl mx-auto mt-6 text-center">
    <div class="relative w-24 h-24 mx-auto mb-4">
        <img id="profile-avatar-preview" src="<?= htmlspecialchars($user['avatar_url'] ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80') ?>" class="w-24 h-24 rounded-full object-cover border-2 border-sky-500 shadow-sm">
        <label for="avatar-file-input" class="absolute bottom-0 right-0 bg-sky-500 text-white p-2 rounded-full cursor-pointer hover:bg-sky-600 shadow transition" title="Change Avatar">
            <i class="fa-solid fa-camera text-xs"></i>
        </label>
        <input type="file" id="avatar-file-input" class="hidden" accept="image/*">
    </div>
    
    <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($user['username'] ?? '') ?></h3>
    <p class="text-xs text-gray-400 mb-4">Click the camera icon to upload a new profile picture.</p>

    <!-- Alternative: URL Input Form -->
    <div class="mt-4 pt-4 border-t border-gray-100">
        <form id="avatar-url-form" class="flex gap-2">
            <input type="url" id="avatar-url-input" placeholder="Or paste image URL here..." class="flex-1 text-xs px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-sky-500">
            <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold px-4 py-2 rounded-lg transition">Update URL</button>
        </form>
    </div>
</div>

