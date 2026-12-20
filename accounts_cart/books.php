<?php
require 'auth.php';
require_login('customer');

$id = $_SESSION['user_id'];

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

    //Go back to the list, so reload can't add the book again
    $_SESSION['books_msg'] = $msg;
    header('Location: books.php');
    exit;
}

$msg = $_SESSION['books_msg'] ?? '';
unset($_SESSION['books_msg']);

$books = query("SELECT Book.isbn, Book.title, Book.price, Book.quantity,
                       GROUP_CONCAT(BookAuthor.author_name SEPARATOR ', ') AS authors
                FROM Book
                LEFT JOIN BookAuthor ON Book.isbn = BookAuthor.isbn
                GROUP BY Book.isbn, Book.title, Book.price, Book.quantity
                ORDER BY Book.title")->fetch_all(MYSQLI_ASSOC);

page_top('Books');
echo "<p>" . e($msg) . "</p>";

if (!$books) {
    echo "<p>No books yet.</p>";
} else {
    echo "<table class='order-table'>
          <tr><th>Title</th><th>Author(s)</th><th>Price</th><th>Available</th><th></th></tr>";
    foreach ($books as $b) {
        echo "<tr>
              <td>" . e($b['title']) . "</td>
              <td>" . e($b['authors'] ?? '-') . "</td>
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