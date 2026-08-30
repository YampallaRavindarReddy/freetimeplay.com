```php
<?php

session_start();

require_once 'db.php';


/*
|--------------------------------------------------------------------------
| REQUIRE LOGIN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}


$user_id = (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| VERIFY USER EXISTS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id
    FROM playplay_users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([
    $user_id
]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {

    session_destroy();

    header('Location: login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| ACTIVATE SUBSCRIPTION
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    UPDATE playplay_users
    SET is_subscribed = 1
    WHERE id = ?
");

$stmt->execute([
    $user_id
]);


/*
|--------------------------------------------------------------------------
| UPDATE SESSION
|--------------------------------------------------------------------------
*/

$_SESSION['is_subscribed'] = 1;


/*
|--------------------------------------------------------------------------
| REDIRECT TO DASHBOARD
|--------------------------------------------------------------------------
*/

header('Location: index.php');
exit;
