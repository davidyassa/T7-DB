<?php
require 'auth.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['user_id'])) {
    query('DELETE FROM CartItem WHERE user_id=?', $_SESSION['user_id']);
    $_SESSION = [];
    session_destroy();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') 
    {
    $user = query("SELECT user_id,password,role FROM UserAccount WHERE username=?",
                  trim($_POST['username']))->fetch_assoc();

    if ($user && password_verify($_POST['password'], $user['password']))//law el user w password sah
         {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        header('Location: ' . ($user['role'] === 'customer' ? 'books.php' : 'profile.php'));
        exit;
    }
    $error = 'Wrong username or password.';
}
page_top('Login');
echo "<p class='error'>" . e($error) . "</p>
<form method='post'>
<label>Username</label><input name='username' required>
<label>Password</label><input type='password' name='password' required>
<button>Login</button></form>
<p><a href='signup.php'>Create an account</a></p>";
page_bottom();

