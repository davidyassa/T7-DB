<?php
require '../accounts_cart/auth.php';   // hetet nour, starts the session and connects to the database

require_login('customer');             // lw mesh logged in, BARA

if (!isset($_SESSION['user_id'])) {
    die("Please log in first.");
}
$user_id = (int) $_SESSION['user_id'];

$result = mysqli_query($connection,
    "SELECT Receipt.receipt_id, Receipt.receipt_date, Receipt.total_price,
            Book.isbn, Book.title, ReceiptBooks.quantity, ReceiptBooks.unit_price
     FROM Receipt
     JOIN ReceiptBooks ON Receipt.receipt_id = ReceiptBooks.receipt_id
     JOIN Book ON ReceiptBooks.isbn = Book.isbn
     WHERE Receipt.user_id = $user_id
     ORDER BY Receipt.receipt_id DESC");
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Orders</title>
    <link rel="icon" type="image/png" href="../favicon.png">
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>
<body>
    <div class="history-box">
         <a href="javascript:history.back()" class="back-arrow" title="Go back">&larr;</a>
        <?php renderBookstorePageHeader('My Past Orders'); ?>

        <?php
        $current_receipt = 0;

        while ($row = mysqli_fetch_assoc($result)) {

            if ($row['receipt_id'] != $current_receipt) {
                if ($current_receipt != 0) {
                    echo "</table></div>";
                }
                $current_receipt = $row['receipt_id'];

                echo "<div class='order-card'>";
                echo "<h3>Order #" . $row['receipt_id'] . "</h3>";
                echo "<p class='order-info'>Date: " . $row['receipt_date'] . " | Total: " . $row['total_price'] . "</p>";
                echo "<table class='order-table'>";
                echo "<tr><th>ISBN</th><th>Title</th><th>Quantity</th><th>Price</th></tr>";
            }

            //Row l kol ketab fel receipt
            echo "<tr>";
            echo "<td>" . $row['isbn'] . "</td>";
            echo "<td>" . htmlspecialchars($row['title']) . "</td>";
            echo "<td>" . $row['quantity'] . "</td>";
            echo "<td>" . $row['unit_price'] . "</td>";
            echo "</tr>";
        }

        if ($current_receipt == 0) {
            echo "<p class='no-orders'>You have no past orders.</p>";
        } else {
            echo "</table></div>";
        }
        ?>
    </div>
</body>
</html>