<?php
require __DIR__ . '/../accounts_cart/auth.php';
require_login('admin');

$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];
$start = filter_input(INPUT_GET, 'start_date') ?? date('Y-m-01');
$end = filter_input(INPUT_GET, 'end_date') ?? date('Y-m-d');
$category = filter_input(INPUT_GET, 'category') ?? 'Science';

function valid_report_date($date) {
    if (!is_string($date) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)) {
        return false;
    }
    [$year, $month, $day] = explode('-', $date);
    return $year >= 1000 && checkdate((int) $month, (int) $day, (int) $year);
}

// Leave totals unset when the dates are invalid or out of order.
$sales = null;
if (valid_report_date($start) && valid_report_date($end) && $start <= $end) {
    // COALESCE shows zero when no sales match.
    // Use the receipt price for both checkout and counter sales.
    $sales = query('SELECT COALESCE(SUM(rb.quantity), 0) AS copies,
                           COALESCE(SUM(rb.quantity * rb.unit_price), 0.00) AS total
                    FROM Receipt r JOIN ReceiptBooks rb ON rb.receipt_id = r.receipt_id
                    WHERE r.receipt_date BETWEEN ? AND ?', $start, $end)->fetch_assoc();
}

// Sum each receipt once so a purchase with several titles is counted correctly.
// Rank customer accounts over three months. Walk-in receipts belong to admins.
$customers = query("SELECT u.username, SUM(r.total_price) AS spent
                    FROM Receipt r JOIN UserAccount u ON u.user_id = r.user_id
                    WHERE u.role = 'customer'
                      AND r.receipt_date BETWEEN CURDATE() - INTERVAL 3 MONTH AND CURDATE()
                    GROUP BY u.user_id, u.username
                    ORDER BY spent DESC, u.user_id
                    LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Run the category report only for an allowed category.
$books = null;
if (in_array($category, $categories, true)) {
    // Rank books by copies sold across all receipts. Use ISBN to group books and break ties.
    $books = query('SELECT b.isbn, b.title, SUM(rb.quantity) AS copies
                    FROM Book b JOIN ReceiptBooks rb ON rb.isbn = b.isbn
                    WHERE b.category = ?
                    GROUP BY b.isbn, b.title
                    ORDER BY copies DESC, b.isbn
                    LIMIT 3', $category)->fetch_all(MYSQLI_ASSOC);
}

// Render the shared header and admin navigation.
page_top('Sales reports');
?>
<form method="get">
    <label>Start date <input type="date" name="start_date" value="<?= e((string) $start) ?>" required></label>
    <label>End date <input type="date" name="end_date" value="<?= e((string) $end) ?>" required></label>
    <label>Category
        <select name="category" required>
            <?php foreach ($categories as $option): ?>
                <option <?= $option === $category ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button>Show reports</button>
</form>

<h3>Sales by date range</h3>
<?php if ($sales === null): ?>
    <p role="alert">Enter a valid date range with the start date on or before the end date.</p>
<?php else: ?>
    <table class="order-table">
        <tr><th>Copies sold</th><th>Total sales</th></tr>
        <tr><td><?= e((string) $sales['copies']) ?></td><td><?= e((string) $sales['total']) ?></td></tr>
    </table>
<?php endif; ?>

<h3>Top 5 customers in the last three months</h3>
<?php if (!$customers): ?>
    <p>No customer purchases in this period.</p>
<?php else: ?>
    <table class="order-table">
        <tr><th>Customer</th><th>Total spent</th></tr>
        <?php foreach ($customers as $customer): ?>
            <tr><td><?= e($customer['username']) ?></td><td><?= e((string) $customer['spent']) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3>Top 3 books by category</h3>
<?php if ($books === null): ?>
    <p role="alert">Select a valid category.</p>
<?php elseif (!$books): ?>
    <p>No books sold in this category.</p>
<?php else: ?>
    <table class="order-table">
        <tr><th>ISBN</th><th>Title</th><th>Copies sold</th></tr>
        <?php foreach ($books as $book): ?>
            <tr><td><?= e($book['isbn']) ?></td><td><?= e($book['title']) ?></td><td><?= e((string) $book['copies']) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php page_bottom(); ?>
