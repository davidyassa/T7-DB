<?php
require 'auth.php';
require_login('customer');

$id = $_SESSION['user_id'];
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn'] ?? '');

    if (isset($_POST['remove'])) {
        query("DELETE FROM CartItem WHERE user_id=? AND isbn=?", $id, $isbn);
    } else {
        $qty = (int) ($_POST['quantity'] ?? 0);

        $connection->begin_transaction();
        query("SELECT user_id FROM UserAccount WHERE user_id=? FOR UPDATE", $id);
        $book = query("SELECT quantity FROM Book WHERE isbn=?", $isbn)->fetch_assoc();
        $row = query("SELECT quantity FROM CartItem WHERE user_id=? AND isbn=? FOR UPDATE", $id, $isbn)->fetch_assoc();

        if (!$book) {
            $msg = 'No book with this ISBN.';
        } elseif ($qty < 1) {
            $msg = 'Quantity must be at least 1.';
        } elseif ($qty + ($row['quantity'] ?? 0) > $book['quantity']) {
            $msg = 'Not enough stock.';
        } else {
            query("INSERT INTO CartItem (user_id,isbn,quantity) VALUES (?,?,?)
                   ON DUPLICATE KEY UPDATE quantity = quantity + ?", $id, $isbn, $qty, $qty);
            $msg = 'Added.';
        }
        $connection->commit();
    }
}
$items = query("SELECT c.isbn, b.title, c.quantity, b.price, c.quantity*b.price AS line_total
                FROM CartItem c JOIN Book b ON b.isbn=c.isbn
                WHERE c.user_id=?", $id)->fetch_all(MYSQLI_ASSOC);
page_top('My cart');
echo "<p>" . e($msg) . "</p>
<form method='post'>
<label>ISBN</label><input name='isbn' required>
<label>Quantity</label><input type='number' name='quantity' value='1' min='1'>
<button>Add to cart</button></form>";

if (!$items) {
    echo "<p>Your cart is empty.</p>";
} else {
    echo "<table class='order-table'><tr><th>Title</th><th>Qty</th><th>Price</th><th>Total</th><th></th></tr>";
    foreach ($items as $i) {
        echo "<tr><td>" . e($i['title']) . "</td><td>{$i['quantity']}</td><td>{$i['price']}</td><td>{$i['line_total']}</td>
        <td><form method='post'><input type='hidden' name='isbn' value='" . e($i['isbn']) . "'>
        <button name='remove'>Remove</button></form></td></tr>";
    }
    echo "</table><h3>Total: " . number_format(array_sum(array_column($items, 'line_total')), 2) . "</h3>
    <a href='../Checkout_and_ordersHistory/checkout.php'>Checkout</a>";
}
page_bottom();