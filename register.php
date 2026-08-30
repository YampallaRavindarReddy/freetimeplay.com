```php
<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (
        !empty($full_name) &&
        !empty($username) &&
        !empty($email) &&
        !empty($password)
    ) {

        /*
        |--------------------------------------------------------------------------
        | CHECK USERNAME / EMAIL
        |--------------------------------------------------------------------------
        */

        $check = $pdo->prepare("
            SELECT id
            FROM playplay_users
            WHERE username = ?
               OR email = ?
            LIMIT 1
        ");

        $check->execute([
            $username,
            $email
        ]);

        if ($check->fetch(PDO::FETCH_ASSOC)) {

            $error = "Username or Email already exists.";

        } else {

            /*
            |--------------------------------------------------------------------------
            | HASH PASSWORD
            |--------------------------------------------------------------------------
            */

            $hashed_password =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            /*
            |--------------------------------------------------------------------------
            | DEFAULT AVATAR
            |--------------------------------------------------------------------------
            */

            $avatar_url =
                "https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80";


            /*
            |--------------------------------------------------------------------------
            | CREATE USER
            |--------------------------------------------------------------------------
            |
            | IMPORTANT:
            | is_subscribed = 1
            |
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO playplay_users
                (
                    username,
                    full_name,
                    email,
                    password,
                    avatar_url,
                    is_subscribed
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    1
                )
            ");


            if (
                $stmt->execute([
                    $username,
                    $full_name,
                    $email,
                    $hashed_password,
                    $avatar_url
                ])
            ) {

                /*
                |--------------------------------------------------------------------------
                | GET NEW USER ID
                |--------------------------------------------------------------------------
                */

                $user_id =
                    $pdo->lastInsertId();


                /*
                |--------------------------------------------------------------------------
                | SET SESSION
                |--------------------------------------------------------------------------
                */

                $_SESSION['user_id'] =
                    $user_id;

                $_SESSION['username'] =
                    $username;

                $_SESSION['is_subscribed'] =
                    1;


                /*
                |--------------------------------------------------------------------------
                | REDIRECT TO INDEX
                |--------------------------------------------------------------------------
                */

                header(
                    "Location: index.php"
                );

                exit;

            } else {

                $error =
                    "Registration failed. Please try again.";

            }
        }

    } else {

        $error =
            "All fields are required.";

    }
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
        PLAYPLAY.COM - Register
    </title>


    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

</head>


<body
    class="bg-gray-50 flex flex-col min-h-screen"
>


<!-- TOP NAVIGATION -->

<header
    class="bg-white border-b border-gray-200 px-4 py-3 flex justify-between items-center max-w-6xl mx-auto w-full"
>

    <a
        href="index.php"
        class="text-xl font-bold tracking-wider text-sky-500"
    >
        PLAYPLAY.COM
    </a>


    <a
        href="login.php"
        class="px-4 py-1.5 text-sm font-semibold text-sky-600 border border-sky-500 rounded-lg hover:bg-sky-50 transition"
    >
        Login
    </a>

</header>


<!-- REGISTER CONTAINER -->

<div
    class="flex-1 flex items-center justify-center p-4"
>

    <div
        class="bg-white rounded-2xl max-w-md w-full p-8 shadow-sm border border-gray-200"
    >

        <div
            class="w-12 h-12 bg-sky-100 text-sky-500 rounded-full flex items-center justify-center mx-auto mb-4 text-xl"
        >
            <i class="fa-solid fa-user-plus"></i>
        </div>


        <h2
            class="text-2xl font-bold text-gray-900 mb-6 text-center"
        >
            Create Account
        </h2>


        <?php if (!empty($error)): ?>

            <div
                class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded-lg mb-4 text-xs"
            >
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form
            action="register.php"
            method="POST"
            class="space-y-3"
        >

            <div>

                <label
                    class="block text-xs font-semibold text-gray-600 mb-1"
                >
                    Full Name
                </label>

                <input
                    type="text"
                    name="full_name"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-sky-500 transition"
                >

            </div>


            <div>

                <label
                    class="block text-xs font-semibold text-gray-600 mb-1"
                >
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-sky-500 transition"
                >

            </div>


            <div>

                <label
                    class="block text-xs font-semibold text-gray-600 mb-1"
                >
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-sky-500 transition"
                >

            </div>


            <div>

                <label
                    class="block text-xs font-semibold text-gray-600 mb-1"
                >
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-sky-500 transition"
                >

            </div>


            <button
                type="submit"
                class="w-full bg-sky-500 text-white font-semibold py-2.5 rounded-lg hover:bg-sky-600 transition shadow-sm mt-2"
            >
                Register
            </button>

        </form>


        <p
            class="text-xs text-center text-gray-500 mt-6"
        >

            Already have an account?

            <a
                href="login.php"
                class="text-sky-600 font-semibold hover:underline"
            >
                Login
            </a>

        </p>

    </div>

</div>

</body>

</html>