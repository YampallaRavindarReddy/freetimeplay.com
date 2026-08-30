<?php
$host = 'localhost';
$db   = 'busy_pag1_busy_page';
$user = 'busy_pag1_busy_page';
$pass = 'Busy-pageBusy-page1234';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>