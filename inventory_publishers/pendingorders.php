<?php
require '../accounts_cart/auth.php';
require_login('admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int) ($_POST['order_id'] ?? 0);
    query("UPDATE PublisherOrder SET status='Confirmed'
           WHERE order_id=? AND status='Pending'", $order_id);
    $msg = 'Order confirmed.';
}

$orders = query("SELECT order_id, isbn, order_quantity, order_date
                 FROM PublisherOrder
                 WHERE status='Pending'
                 ORDER BY order_date")->fetch_all(MYSQLI_ASSOC);

page_top('Pending publisher orders');
echo "<link rel='stylesheet' href='../accounts_cart/extra.css'>";
echo "<p>" . e($msg) . "</p>";

if (!$orders) {
    echo "<p>No pending orders.</p>";
} else {
    echo "<table class='order-table'>
          <tr><th>Order</th><th>ISBN</th><th>Quantity</th><th>Date</th><th></th></tr>";
    foreach ($orders as $o) {
        echo "<tr>
              <td>{$o['order_id']}</td>
              <td>" . e($o['isbn']) . "</td>
              <td>{$o['order_quantity']}</td>
              <td>{$o['order_date']}</td>
              <td><form method='post'>
                  <input type='hidden' name='order_id' value='{$o['order_id']}'>
                  <button>Confirm</button>
              </form></td>
              </tr>";
    }
    echo "</table>";
}
page_bottom();