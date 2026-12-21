<?php
session_start();
require_once __DIR__ . '/../header.php';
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
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>" . e($title) . "</title>
    <link rel='icon' type='image/png' href='../favicon.png'>
    <link rel='stylesheet' href='../style.css'></head><body>
    <div class='history-box checkout-form'>";
    renderBookstorePageHeader($title);
}
//3ashn azbot el page bottom
function page_bottom() {
    echo "</div></body></html>";
}