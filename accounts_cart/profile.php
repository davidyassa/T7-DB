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
?>
<?php if ($msg !== ''): ?>
    <p role="status"><?= e($msg) ?></p>
<?php endif; ?>
<form method="post">
    <div class="account-fields">
        <label>Username
            <input value="<?= e($user['username']) ?>" autocomplete="username" readonly>
        </label>
        <?php foreach (['email', 'first_name', 'last_name', 'phone', 'shipping_address'] as $name): ?>
            <label>
                <?= e($fields[$name]) ?>
                <input name="<?= e($name) ?>" value="<?= e($user[$name]) ?>" required>
            </label>
        <?php endforeach; ?>
        <label>Current password
            <input type="password" name="current_password" autocomplete="current-password" aria-describedby="password-note">
        </label>
        <label>New password
            <input type="password" name="new_password" autocomplete="new-password" aria-describedby="password-note">
        </label>
    </div>
    <p id="password-note">To change your password, enter your current password and a new one of at least 8 characters.</p>
    <button type="submit">Save</button>
</form>
<?php page_bottom(); ?>
