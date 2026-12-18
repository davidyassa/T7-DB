<?php
require '../accounts_cart/auth.php';
require_login('admin');

$isbn = trim($_POST['isbn'] ?? '');
$result = null;

if ($isbn !== '') {
    $result = query("SELECT COUNT(order_id) AS times_ordered
                     FROM PublisherOrder
                     WHERE isbn=?", $isbn)->fetch_assoc();
}

page_top('Times a book was ordered');
echo "<link rel='stylesheet' href='../accounts_cart/extra.css'>";
echo "<form method='post'>
      <label>ISBN</label>
      <input name='isbn' value='" . e($isbn) . "' required>
      <button>Search</button>
      </form>";

if ($result !== null) {
    echo "<h3>Book " . e($isbn) . " was ordered from the publisher "
         . $result['times_ordered'] . " time(s).</h3>";
}
page_bottom();