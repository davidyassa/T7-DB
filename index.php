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
    <link rel="stylesheet" href="Checkout_and_ordersHistory/style.css">
    <link rel="stylesheet" href="accounts_cart/extra.css">
    <style>
        .bookstore-home {
            box-sizing: border-box;
            padding: clamp(1rem, 5vw, 2rem);
        }

        .bookstore-menu {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .75rem 1rem;
            margin: 0;
        }

        .bookstore-menu a {
            margin: 0;
            padding-block: .5rem;
        }
    </style>
</head>
<body>
    <main class="history-box checkout-form bookstore-home">
        <?php renderBookstoreHeader($role); ?>
    </main>
</body>
</html>
