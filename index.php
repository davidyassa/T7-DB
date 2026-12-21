<?php
session_start();

require_once __DIR__ . '/header.php';

$role = isset($_SESSION['user_id']) ? ($_SESSION['role'] ?? null) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Online Bookstore</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="history-box checkout-form bookstore-home">
        <header>
            <h1><?php renderBookstoreBrand(''); ?></h1>
            <p>Welcome to the bookstore!</p>
        </header>
        <?php renderBookstoreMenu($role, ''); ?>
        <footer class="store-credits">Developed by Haneen, Nour, Malak, and David.</footer>
    </main>
</body>
</html>
