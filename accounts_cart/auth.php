<?php
session_start();
require __DIR__ . '/../db.php';
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES);
}//getting the user id from the session
function query($sql, ...$params) {
    global $connection;
    $stmt = $connection->prepare($sql);
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}//sending quiries to the database w data sepertaly and  preventing sql injection (?)
function require_login($role = null) {
    if (!isset($_SESSION['user_id'])) // law  user is not logged in
        {
        header('Location: ../accounts_cart/login.php');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) //law admin el da5l
        {
        http_response_code(403);
        die('Not allowed.');
    }
}
//3ashn azbot el page title w el nav bar
function page_top($title) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . e($title) . "</title>
    <link rel='icon' type='image/png' href='../favicon.png'>
    <link rel='stylesheet' href='../Checkout_and_ordersHistory/style.css'>
    <link rel='stylesheet' href='../accounts_cart/extra.css'></head><body>
    <div class='history-box checkout-form'><h2><a class='page-title-link' href='../index.php'>" . e($title) . "</a></h2>";
    if (isset($_SESSION['user_id'])) {
        echo "<nav><a href='../accounts_cart/profile.php'>Profile</a>";
        if ($_SESSION['role'] === 'customer') {
            echo "<a href='../accounts_cart/books.php'>Books</a>
            <a href='../accounts_cart/cart.php'>Cart</a>
            <a href='../Checkout_and_ordersHistory/order_history.php'>My orders</a>";
        } else {
            echo "<a href='../accounts_cart/books.php'>Books</a>
            <a href='../catalog/sales_reports.php'>Sales reports</a>
            <a href='../inventory_publishers/pendingorders.php'>Pending orders</a>
            <a href='../inventory_publishers/stockupdate.php'>Update stock</a>
            <a href='../inventory_publishers/publishers.php'>Publishers</a>
            <a href='../inventory_publishers/ordercount.php'>Order count</a>";
        }
        echo "<form method='post' action='../accounts_cart/logout.php'><button>Logout</button></form></nav>";
    }
}
//3ashn azbot el page bottom
function page_bottom() {
    echo "</div></body></html>";
}