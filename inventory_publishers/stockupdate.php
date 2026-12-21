<?php
require '../accounts_cart/auth.php';
require_login('admin');

$_SESSION['stock_sale_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['sale_token'] ?? '';
    $isbn = $_POST['isbn'] ?? '';
    $isbn = is_string($isbn) ? trim($isbn) : '';
    $sold = filter_var($_POST['sold'] ?? '', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);

    if (!is_string($token) || !hash_equals($_SESSION['stock_sale_token'], $token)) {
        $msg = 'Reload the form and try again.';
    } elseif (!preg_match('/\A.{1,20}\z/u', $isbn)) {
        $msg = 'Enter a valid ISBN.';
    } elseif ($sold === false) {
        $msg = 'Enter a positive whole number of copies.';
    } else {
        try {
            // Attribute walk-in receipts to the signed-in admin.
            query('CALL RecordSale(?, ?, ?)', $_SESSION['user_id'], $isbn, $sold);
            $msg = 'Sale recorded and stock updated.';
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getSqlState() === '45000') {
                $msg = $ex->getMessage();
            } else {
                error_log($ex->getMessage());
                $msg = 'Could not record the sale.';
            }
        }
    }

    // Refreshing the page should not record the same sale again.
    $_SESSION['stock_sale_message'] = $msg;
    header('Location: stockupdate.php', true, 303);
    exit;
}

$msg = $_SESSION['stock_sale_message'] ?? '';
unset($_SESSION['stock_sale_message']);

page_top('Update stock');
?>
<?php if ($msg !== ''): ?>
    <p role="status"><?= e($msg) ?></p>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="sale_token" value="<?= e($_SESSION['stock_sale_token']) ?>">
    <label>ISBN <input name="isbn" maxlength="20" required></label>
    <label>Copies sold <input type="number" name="sold" value="1" min="1" max="2147483647" required></label>
    <button>Record sale</button>
</form>
<?php page_bottom(); ?>
