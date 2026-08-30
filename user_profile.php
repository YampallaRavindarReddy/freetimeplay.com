<?php

session_start();


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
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

    die('Database connection failed.');

}


/*
|--------------------------------------------------------------------------
| USER ID
|--------------------------------------------------------------------------
*/

$userId = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;


if ($userId <= 0) {

    http_response_code(404);

    die('User not found.');

}


/*
|--------------------------------------------------------------------------
| GET USER
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        username,
        full_name,
        avatar_url,
        created_at,
        account_status,
        is_subscribed
    FROM playplay_users
    WHERE id = :id
      AND account_status = 'active'
    LIMIT 1
");

$stmt->execute(array(
    ':id' => $userId
));

$user = $stmt->fetch();


if (!$user) {

    http_response_code(404);

    die('User not found.');

}


$avatar = trim($user['avatar_url']);

if ($avatar === '') {

    $avatar = 'assets/images/default-avatar.png';

}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?php echo htmlspecialchars($user['full_name']); ?>
        - Profile
    </title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

</head>

<body class="bg-white min-h-screen">

<div class="max-w-2xl mx-auto px-4 py-10">

    <div class="text-center">

        <img
            src="<?php echo htmlspecialchars($avatar); ?>"
            alt="<?php echo htmlspecialchars($user['full_name']); ?>"
            class="
                w-28
                h-28
                rounded-full
                object-cover
                mx-auto
                border
                border-gray-200
                shadow
            "
            onerror="
                this.onerror=null;
                this.src='assets/images/default-avatar.png';
            "
        >

        <h1 class="text-2xl font-bold text-gray-900 mt-5">

            <?php echo htmlspecialchars($user['full_name']); ?>

        </h1>

        <p class="text-gray-500 mt-1">

            @<?php echo htmlspecialchars($user['username']); ?>

        </p>


        <?php if ((int)$user['is_subscribed'] === 1): ?>

            <div
                class="
                    inline-flex
                    items-center
                    mt-4
                    px-3
                    py-1
                    rounded-full
                    bg-green-100
                    text-green-700
                    text-sm
                    font-semibold
                "
            >

                <i class="fa-solid fa-check mr-2"></i>

                Subscribed

            </div>

        <?php endif; ?>


        <div class="mt-8">

            <a
                href="search_users.php"
                class="
                    inline-flex
                    items-center
                    justify-center
                    px-5
                    py-3
                    rounded-xl
                    bg-sky-500
                    hover:bg-sky-600
                    text-white
                    font-semibold
                    transition
                "
            >

                <i class="fa-solid fa-magnifying-glass mr-2"></i>

                Search Users

            </a>

        </div>

    </div>

</div>

</body>
</html>