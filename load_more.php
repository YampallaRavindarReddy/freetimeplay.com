<?php
require_once 'db.php';

$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 5;

$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.avatar_url 
    FROM playplay_posts p 
    JOIN playplay_users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getYouTubeId($url, $type) {
    if ($type === 'yt_short') {
        preg_match('/shorts\/([a-zA-Z0-9_-]+)/', $url, $matches);
        return $matches[1] ?? '';
    } elseif ($type === 'yt_video') {
        parse_str(parse_url($url, PHP_URL_QUERY), $queryParams);
        return $queryParams['v'] ?? '';
    }
    return '';
}

foreach ($posts as $post) {
    ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden post-card" 
         data-media-type="<?= $post['media_type'] ?>" 
         data-video-id="<?= getYouTubeId($post['media_url'], $post['media_type']) ?>">
        
        <div class="flex items-center justify-between p-3">
            <div class="flex items-center space-x-3">
                <img src="<?= htmlspecialchars($post['avatar_url']) ?>" alt="Avatar" class="w-9 h-9 rounded-full object-cover">
                <span class="font-semibold text-sm"><?= htmlspecialchars($post['username']) ?></span>
            </div>
        </div>

        <div class="w-full bg-black flex justify-center items-center media-slot">
            <?php if ($post['media_type'] === 'image'): ?>
                <img src="<?= htmlspecialchars($post['media_url']) ?>" alt="Post Image" class="w-full object-cover max-h-[500px]">
            <?php elseif ($post['media_type'] === 'yt_short'): ?>
                <div class="relative w-full pb-[177.77%] video-container"></div>
            <?php elseif ($post['media_type'] === 'yt_video'): ?>
                <div class="relative w-full pb-[56.25%] video-container"></div>
            <?php endif; ?>
        </div>

        <div class="p-3 space-y-2">
            <div class="flex items-center space-x-4">
                <button class="like-btn text-2xl text-gray-700 hover:text-red-500 transition"><i class="fa-regular fa-heart"></i></button>
                <button class="text-2xl text-gray-700"><i class="fa-regular fa-comment"></i></button>
            </div>
            <div class="font-semibold text-sm"><span class="like-count"><?= $post['likes_count'] ?></span> likes</div>
            <p class="text-sm"><span class="font-semibold mr-2"><?= htmlspecialchars($post['username']) ?></span><?= htmlspecialchars($post['caption']) ?></p>
        </div>
    </div>
    <?php
}
?>