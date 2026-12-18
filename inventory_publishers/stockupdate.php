<?php
require '../accounts_cart/auth.php';
require_login('admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn'] ?? '');
    $sold = (int) ($_POST['sold'] ?? 0);

    $book = query("SELECT quantity FROM Book WHERE isbn=?", $isbn)->fetch_assoc();

    if (!$book) {
        $msg = 'No book with this ISBN.';
    } elseif ($sold < 1) {
        $msg = 'Copies sold must be at least 1.';
    } else {
        try {
            query("UPDATE Book SET quantity = quantity - ? WHERE isbn=?", $sold, $isbn);
            $now = query("SELECT quantity FROM Book WHERE isbn=?", $isbn)->fetch_assoc();
            $msg = 'Updated. Stock is now ' . $now['quantity'] . '.';
        } catch (mysqli_sql_exception $ex) {
            $msg = $ex->getCode() == 1644
                 ? 'Rejected: stock cannot go below zero.'
                 : 'Update failed.';
        }
    }
}

page_top('Update stock');
echo "<link rel='stylesheet' href='../accounts_cart/extra.css'>";
echo "<p>" . e($msg) . "</p>
<form method='post'>
<label>ISBN</label><input name='isbn' required>
<label>Copies sold</label><input type='number' name='sold' value='1' min='1'>
<button>Update stock</button>
</form>";
page_bottom();