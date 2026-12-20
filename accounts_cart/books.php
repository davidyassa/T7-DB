<?php
require 'auth.php';
require_login('customer');

$id = $_SESSION['user_id'];

// The customer pressed + on a book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn'] ?? '');

    $connection->begin_transaction();
    query("SELECT user_id FROM UserAccount WHERE user_id=? FOR UPDATE", $id);
    $book = query("SELECT title, quantity FROM Book WHERE isbn=?", $isbn)->fetch_assoc();
    $row = query("SELECT quantity FROM CartItem WHERE user_id=? AND isbn=? FOR UPDATE", $id, $isbn)->fetch_assoc();

    if (!$book) {
        $msg = 'No book with this ISBN.';
    } elseif (1 + ($row['quantity'] ?? 0) > $book['quantity']) {
        $msg = 'Not enough stock.';
    } else {
        query("INSERT INTO CartItem (user_id, isbn, quantity) VALUES (?, ?, 1)
               ON DUPLICATE KEY UPDATE quantity = quantity + 1", $id, $isbn);
        $msg = 'Added to cart: ' . $book['title'];
    }
    $connection->commit();

    // Go back to the list, so reload can't add the book again
    $_SESSION['books_msg'] = $msg;
    header('Location: books.php');
    exit;
}

// Message from the last + press (shown once)
$msg = $_SESSION['books_msg'] ?? '';
unset($_SESSION['books_msg']);

$books = query("SELECT isbn, title, price, quantity FROM Book ORDER BY title")->fetch_all(MYSQLI_ASSOC);

page_top('Books');
echo "<p>" . e($msg) . "</p>";

if (!$books) {
    echo "<p>No books yet.</p>";
} else {
    echo "<table class='order-table'>
          <tr><th>Title</th><th>Price</th><th>Available</th><th></th></tr>";
    foreach ($books as $b) {
        echo "<tr>
              <td>" . e($b['title']) . "</td>
              <td>{$b['price']}</td>
              <td>{$b['quantity']}</td>
              <td>";
        if ($b['quantity'] > 0) {
            echo "<form method='post'>
                  <input type='hidden' name='isbn' value='" . e($b['isbn']) . "'>
                  <button title='Add to cart'>+</button>
                  </form>";
        } else {
            echo "Out of stock";
        }
        echo "</td></tr>";
    }
    echo "</table>";
}
page_bottom();