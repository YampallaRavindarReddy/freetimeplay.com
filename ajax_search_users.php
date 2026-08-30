<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
| Change these values to match your MilesWeb/MySQL configuration.
*/

$db_host = 'localhost';
$db_name = 'YOUR_DATABASE_NAME';
$db_user = 'YOUR_DATABASE_USER';
$db_pass = 'YOUR_DATABASE_PASSWORD';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        )
    );
} catch (PDOException $e) {

    echo json_encode(array(
        'success' => false,
        'message' => 'Database connection failed.'
    ));
    exit;
}


/*
|--------------------------------------------------------------------------
| SEARCH TERM
|--------------------------------------------------------------------------
*/

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q === '') {

    echo json_encode(array(
        'success' => true,
        'users' => array()
    ));

    exit;
}


/*
|--------------------------------------------------------------------------
| LIMIT
|--------------------------------------------------------------------------
*/

$limit = 20;


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
|
| Searches:
| username
| full_name
|
| Only active accounts are displayed.
|
*/

$search = '%' . $q . '%';

$sql = "
    SELECT
        id,
        username,
        full_name,
        avatar_url,
        account_status,
        is_subscribed,
        created_at
    FROM playplay_users
    WHERE account_status = 'active'
      AND (
            username LIKE :search_username
            OR full_name LIKE :search_full_name
      )
    ORDER BY
        CASE
            WHEN username = :exact_username THEN 0
            WHEN username LIKE :prefix_username THEN 1
            WHEN full_name LIKE :prefix_full_name THEN 2
            ELSE 3
        END,
        username ASC
    LIMIT {$limit}
";

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':search_username', $search);
$stmt->bindValue(':search_full_name', $search);

$stmt->bindValue(':exact_username', $q);
$stmt->bindValue(':prefix_username', $q . '%');
$stmt->bindValue(':prefix_full_name', $q . '%');

$stmt->execute();

$users = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| PREPARE RESULTS
|--------------------------------------------------------------------------
*/

$result = array();

foreach ($users as $user) {

    $avatar = trim($user['avatar_url']);

    if ($avatar === '') {
        $avatar = 'assets/images/default-avatar.png';
    }

    $result[] = array(
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'avatar_url' => $avatar,
        'is_subscribed' => (int)$user['is_subscribed']
    );
}


/*
|--------------------------------------------------------------------------
| RESPONSE
|--------------------------------------------------------------------------
*/

echo json_encode(array(
    'success' => true,
    'count' => count($result),
    'users' => $result
));

exit;
?>