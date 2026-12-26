<?php
require 'auth.php';
require_login();

$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];
$is_admin = $_SESSION['role'] === 'admin';

function read_book_filters(): array
{
    $filters = [];
    foreach (['isbn', 'title', 'category', 'author', 'publisher', 'year', 'price'] as $field) {
        $value = $_GET[$field] ?? '';
        $filters[$field] = is_string($value) ? trim($value) : '';
    }
    return $filters;
}

function search_books(array $filters): array
{
    // Match identifiers and numeric fields exactly. Accept a formatted ISBN too.
    $conditions = [
        'isbn' => 'b.isbn IN (?, ?)',
        'category' => 'b.category = ?',
        'year' => 'b.publication_year = ?',
        'price' => 'b.price = ?',
        'title' => "b.title LIKE ? ESCAPE '!'",
        'publisher' => "p.name LIKE ? ESCAPE '!'",
        // Filter by an author without removing the other authors from the displayed list.
        'author' => "EXISTS (SELECT 1 FROM BookAuthor a
                             WHERE a.isbn = b.isbn AND a.author_name LIKE ? ESCAPE '!')",
    ];
    $where = [];
    $params = [];
    foreach ($filters as $field => $value) {
        $where[] = $conditions[$field];
        if ($field === 'isbn') {
            $params[] = $value;
            $params[] = strtoupper(str_replace('-', '', $value));
        } elseif (in_array($field, ['title', 'publisher', 'author'], true)) {
            // Treat percent and underscore as ordinary text entered by the user.
            $params[] = '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        } else {
            $params[] = $value;
        }
    }

    $sql = "SELECT b.isbn, b.title, b.price, b.quantity, b.category, b.publication_year,
                   p.name AS publisher,
                   (SELECT GROUP_CONCAT(a.author_name ORDER BY a.author_name SEPARATOR ', ')
                    FROM BookAuthor a WHERE a.isbn = b.isbn) AS authors
            FROM Book b
            JOIN Publisher p ON p.publisher_id = b.publisher_id";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    return query($sql . ' ORDER BY b.title, b.isbn', ...$params)->fetch_all(MYSQLI_ASSOC);
}

$filters = read_book_filters();
// Keep zero as a valid price filter and omit unused filters from the URL.
$active_filters = array_filter($filters, static fn($value) => $value !== '');

// Both roles can browse, but only customers can add a book to their cart.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login('customer');
    $id = $_SESSION['user_id'];
    $isbn = $_POST['isbn'] ?? '';
    $isbn = is_string($isbn) ? trim($isbn) : '';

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

    // Return to the same search results without resubmitting the cart action on refresh.
    $_SESSION['books_msg'] = $msg;
    $search = $active_filters ? '?' . http_build_query($active_filters) : '';
    header('Location: books.php' . $search, true, 303);
    exit;
}

$msg = $_SESSION['books_msg'] ?? '';
unset($_SESSION['books_msg']);

// Validate numeric filters before comparing them with SQL numbers.
$error = '';
if ($filters['category'] !== '' && !in_array($filters['category'], $categories, true)) {
    $error = 'Select a valid category.';
} elseif ($filters['year'] !== '' && !preg_match('/\A[1-9][0-9]{0,3}\z/', $filters['year'])) {
    $error = 'Enter a publication year from 1 to 9999.';
} elseif ($filters['price'] !== '' && !preg_match('/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/', $filters['price'])) {
    $error = 'Enter a price from 0 to 999999.99.';
}
$books = $error === '' ? search_books($active_filters) : [];
$in_cart = $is_admin ? [] : array_column(
    query('SELECT isbn, quantity FROM CartItem WHERE user_id=?', $_SESSION['user_id'])->fetch_all(MYSQLI_ASSOC),
    'quantity', 'isbn');
page_top('Books');
?>
<?php if ($msg !== ''): ?>
    <p role="status"><?= e($msg) ?></p>
<?php endif; ?>
<?php if ($is_admin): ?>
    <p><a href="../catalog/book_form.php">Add book</a></p>
<?php endif; ?>

<?php // GET keeps the search filters in the URL so the results can be revisited. ?>
<form method="get" action="books.php">
    <div class="book-filters">
        <?php foreach (['isbn' => 'ISBN', 'title' => 'Title', 'author' => 'Author', 'publisher' => 'Publisher'] as $field => $label): ?>
            <label><?= $label ?> <input name="<?= $field ?>" value="<?= e($filters[$field]) ?>"></label>
        <?php endforeach; ?>
        <label>Category
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option <?= $filters['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Publication year <input type="number" name="year" min="1" max="9999" value="<?= e($filters['year']) ?>"></label>
        <label>Price <input name="price" inputmode="decimal" value="<?= e($filters['price']) ?>"></label>
    </div>
    <button>Search</button>
    <a href="books.php">Clear</a>
</form>

<?php if ($error !== ''): ?>
    <p role="alert"><?= e($error) ?></p>
<?php elseif (!$books): ?>
    <p><?= $active_filters ? 'No books match your search.' : 'No books yet.' ?></p>
<?php else: ?>
    <?php // Group the book details together to keep the results table compact. ?>
    <div class="book-results">
        <table class="order-table">
            <tr><th>Book</th><th>Authors and publisher</th><th>Price</th><th>Available</th><th>Action</th></tr>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td>
                        <strong><?= e($book['title']) ?></strong><br>
                        <small><?= e($book['isbn']) ?> · <?= e($book['category']) ?> · <?= e($book['publication_year']) ?></small>
                    </td>
                    <td><?= e($book['authors'] ?? '-') ?><br><small><?= e($book['publisher']) ?></small></td>
                    <td><?= e($book['price']) ?></td>
                    <?php $mine = $in_cart[$book['isbn']] ?? 0; $left = max(0, $book['quantity'] - $mine); ?>
                        <td>
                        <?= $left > 0 ? $left : ($mine ? 'All in your cart' : 'Out of stock') ?>
                        <?php if ($mine): ?><br><small><?= $mine ?> in your cart</small><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($is_admin): ?>
                            <a href="../catalog/book_form.php?isbn=<?= rawurlencode($book['isbn']) ?>">Edit</a>
                        <?php elseif ($left > 0): ?>
                            <form method="post">
                                <input type="hidden" name="isbn" value="<?= e($book['isbn']) ?>">
                                <button title="Add to cart" aria-label="Add to cart">+</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>
<?php page_bottom(); ?>
