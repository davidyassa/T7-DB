<?php
require 'auth.php';
require_login();

$id = $_SESSION['user_id'];
$fields = ['first_name'=>'First name', 'last_name'=>'Last name', 'email'=>'E-mail',
           'phone'=>'Phone', 'shipping_address'=>'Shipping address'];
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = [];
    foreach ($fields as $name => $label) {
        $v[$name] = trim($_POST[$name] ?? '');
    }
    $new = $_POST['new_password'] ?? '';
    $hash = query("SELECT password FROM UserAccount WHERE user_id=?", $id)->fetch_row()[0];

    if (in_array('', $v, true) || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $msg = 'Fill all fields with a valid e-mail.';
    } elseif ($new !== '' && (strlen($new) < 8 || !password_verify($_POST['current_password'] ?? '', $hash))) {
        $msg = 'New password needs 8+ characters and the correct current password.';
    } else {
        if ($new !== '') {
            $hash = password_hash($new, PASSWORD_DEFAULT);
        }
        try {
            query("UPDATE UserAccount SET first_name=?,last_name=?,email=?,phone=?,shipping_address=?,password=? WHERE user_id=?",
                  ...[...array_values($v), $hash, $id]);
            $msg = 'Saved.';
        } catch (mysqli_sql_exception $ex) {
            $msg = 'Could not save (e-mail may be in use).';
        }
    }
}
$user = query("SELECT * FROM UserAccount WHERE user_id=?", $id)->fetch_assoc();

page_top('My profile');
echo "<p>" . e($msg) . "</p><form method='post'>";
echo "<label>Username</label><input value='" . e($user['username']) . "' readonly style='background:#5E5E5E; color:#111;'>";
foreach ($fields as $name => $label) {
    echo "<label>$label</label><input name='$name' value='" . e($user[$name]) . "' required>";
}
echo "<label>Current password (only to change it)</label><input type='password' name='current_password'>
<label>New password</label><input type='password' name='new_password'>
<button>Save</button></form>";
page_bottom();