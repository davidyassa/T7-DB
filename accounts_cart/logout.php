<?php
require 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']))
     {
    query("DELETE FROM CartItem WHERE user_id=?", $_SESSION['user_id']);
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');