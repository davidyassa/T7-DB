<?php
require 'auth.php';
$admin_code = 'admin';   //secret code ll admins


//el hytl3 lel user el fields 
$fields = ['username'=>'Username', 'password'=>'Password', 'first_name'=>'First name',
           'last_name'=>'Last name', 'email'=>'E-mail', 'phone'=>'Phone',
           'shipping_address'=>'Shipping address'];
$error = '';
//lama el user y3ml submit lel form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = [];
    foreach ($fields as $name => $label) {
        $v[$name] = trim($_POST[$name] ?? '');
    }

    if (in_array('', $v, true)) //law feh ay field fadya
         {
        $error = 'All fields are required.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) //law el email msh sah
    {
        $error = 'Invalid e-mail.';
    } elseif (strlen($v['password']) < 8)//law el password a2al mn 8 char
     {
        $error = 'Password needs at least 8 characters.';
    } elseif (trim($_POST['admin_code'] ?? '') !== '' && trim($_POST['admin_code']) !== $admin_code) //law kateb code w hwa ghalat
     {
        $error = 'Wrong admin code.';
    } else //law kol el fields sah
     {
        $role = (trim($_POST['admin_code'] ?? '') === $admin_code) ? 'admin' : 'customer';
        $v['password'] = password_hash($v['password'], PASSWORD_DEFAULT);//hashing the password
        try // insert the new user fel database
        {
            query("INSERT INTO UserAccount (username,password,first_name,last_name,email,phone,shipping_address,role)
            VALUES (?,?,?,?,?,?,?,?)", ...[...array_values($v), $role]);
            header('Location: login.php');
            exit;
        } catch (mysqli_sql_exception $ex)//law feh ay exception
         {
            $error = $ex->getCode() == 1062 ? 'Username or e-mail already used.' : 'Sign up failed.';// error code 1062 da ma3nah en el username aw el email already used
        }
    }
}
//display the form
page_top('Sign up');
?>
<?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form method="post" class="signup-form">
    <div class="account-fields">
        <?php foreach ($fields as $name => $label): ?>
            <label<?= $name === 'shipping_address' ? ' class="wide-field"' : '' ?>>
                <?= e($label) ?>
                <input type="<?= $name === 'password' ? 'password' : 'text' ?>" name="<?= e($name) ?>" required>
            </label>
        <?php endforeach; ?>
    </div>
    <div class="signup-actions">
        <button type="submit">Create account</button>
        <label>Admin code <small>(optional)</small>
            <input type="password" name="admin_code">
        </label>
    </div>
</form>
<p class="account-link"><a href="login.php">I have an account</a></p>
<?php page_bottom(); ?>
