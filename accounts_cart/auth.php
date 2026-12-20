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
    <link rel='stylesheet' href='../Checkout_and_ordersHistory/style.css'>
    <link rel='stylesheet' href='extra.css'></head><body>
    <div class='history-box checkout-form'><h2>" . e($title) . "</h2>";
    if (isset($_SESSION['user_id'])) {
        echo "<nav><a href='profile.php'>Profile</a>";
        if ($_SESSION['role'] === 'customer') {
    echo "<a href='books.php'>Books</a>
    <a href='cart.php'>Cart</a>
    <a href='../Checkout_and_ordersHistory/order_history.php'>My orders</a>";
}
        echo "<form method='post' action='logout.php'><button>Logout</button></form></nav>";
    }
}
//3ashn azbot el page bottom
function page_bottom() {
    echo "</div></body></html>";
}