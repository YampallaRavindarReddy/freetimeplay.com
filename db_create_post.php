<?php


$host = 'localhost';
$dbname   = 'busy_pag1_busy_page';
$username = 'busy_pag1_busy_page';
$password = 'Busy-pageBusy-page1234';
try {

    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES =>
                false
        ]
    );

} catch (PDOException $e) {

    http_response_code(500);

    die(
        'Database connection failed.'
    );
}