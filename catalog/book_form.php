<?php
require '../accounts_cart/auth.php';
require_login('admin');

// Keep the options aligned with the Book table's category values.
$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];
// Index publisher names by ID for form options and validation.
$publishers = array_column(
    query('SELECT publisher_id, name FROM Publisher ORDER BY name')->fetch_all(MYSQLI_ASSOC),
    'name',
    'publisher_id'
);
$book = [
    'isbn' => '',
    'title' => '',
    'authors' => '',
    'publisher_id' => '',
    'publication_year' => '',
    'price' => '',
    'category' => '',
    'quantity' => '0',
    'threshold' => '0',
];
// An ISBN in the URL switches the form to edit mode.
$editing = isset($_GET['isbn']);
$errors = [];
$year = date('Y');

if ($editing) {
    $record = is_string($_GET['isbn'])
        ? query('SELECT * FROM Book WHERE isbn=?', $_GET['isbn'])->fetch_assoc()
        : null;
    if (!$record) {
        http_response_code(404);
        page_top('Book not found');
        echo '<p>No book matches that ISBN.</p>';
        page_bottom();
        exit;
    }

    $book = array_replace($book, array_map('strval', $record));
    $authors = query(
        'SELECT author_name FROM BookAuthor WHERE isbn=? ORDER BY author_name',
        $book['isbn']
    )->fetch_all(MYSQLI_ASSOC);
    $book['authors'] = implode("\n", array_column($authors, 'author_name'));
}
// Keep the stored ISBN as the edit key.
$isbn = $book['isbn'];
// Generate a per-session token to verify form submissions.
$_SESSION['book_form_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check the submitted token before allowing a save.
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['book_form_csrf'], $token)) {
        $errors[] = 'Reload the form and try again.';
    }

    // Keep submitted text so admins can correct validation errors.
    foreach ($book as $field => $value) {
        $input = $_POST[$field] ?? '';
        $book[$field] = is_string($input) ? trim($input) : '';
    }
    // Preserve the edit key. Normalize new ISBNs by removing hyphens and uppercasing X.
    $book['isbn'] = $isbn = $editing ? $isbn : strtoupper(str_replace('-', '', $book['isbn']));
    // Split authors by line, trim spaces, and remove blanks and exact duplicates.
    $authors = array_unique(array_filter(
        array_map('trim', preg_split('/\R/u', $book['authors']) ?: []),
        static fn($name) => $name !== ''
    ));

    // Check new ISBNs for the ISBN-10 or ISBN-13 format.
    if (!$editing && !preg_match('/\A(?:[0-9]{9}[0-9X]|[0-9]{13})\z/', $isbn)) {
        $errors[] = 'Enter an ISBN-10 or ISBN-13.';
    }
    if (!preg_match('/\A.{1,200}\z/us', $book['title'])) {
        $errors[] = 'Enter a title of up to 200 characters.';
    }
    // Require at least one author and check each name against the column limit.
    if (!$authors) {
        $errors[] = 'Enter at least one author.';
    }
    foreach ($authors as $author) {
        if (!preg_match('/\A.{1,100}\z/u', $author)) {
            $errors[] = 'Each author name must be at most 100 characters.';
            break;
        }
    }
    // Check publisher and category against the options allowed on the server.
    if (!isset($publishers[$book['publisher_id']])) {
        $errors[] = 'Select an existing publisher.';
    }
    if (!in_array($book['category'], $categories, true)) {
        $errors[] = 'Select a category.';
    }
    // Set integer ranges that match publication year and stock limits.
    $integerFields = [
        'publication_year' => ['Publication year', 1, (int) $year],
        'threshold' => ['Stock threshold', 0, 2147483647],
    ];
    if (!$editing) {
        $integerFields['quantity'] = ['Initial quantity', 0, 2147483647];
    }
    // Compare with false explicitly so zero is valid for stock fields.
    foreach ($integerFields as $field => [$label, $min, $max]) {
        if (filter_var($book[$field], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]) === false) {
            $errors[] = "$label must be a whole number from $min to $max.";
        }
    }
    // Validate DECIMAL(8,2) pricing as text to preserve exact cents.
    if (!preg_match('/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/', $book['price'])) {
        $errors[] = 'Enter a price up to 999999.99 with at most two decimal places.';
    }

    if (!$errors) {
        // Keep these values in the same order as the SQL placeholders.
        $details = [
            $book['title'],
            $book['publisher_id'],
            $book['publication_year'],
            $book['price'],
            $book['category'],
            $book['threshold']
        ];
        // Save the book and its full author list in one transaction.
        $connection->begin_transaction();
        try {
            if ($editing) {
                // Lock the book while replacing its authors, including when its details are unchanged.
                if (!query('SELECT isbn FROM Book WHERE isbn=? FOR UPDATE', $isbn)->fetch_assoc()) {
                    throw new RuntimeException('Book no longer exists.');
                }
                query('UPDATE Book SET title=?, publisher_id=?, publication_year=?,
                       price=?, category=?, threshold=? WHERE isbn=?', ...[...$details, $isbn]);
                // Replace the author list as part of the same transaction.
                query('DELETE FROM BookAuthor WHERE isbn=?', $isbn);
            } else {
                query(
                    // Set starting stock when creating the book.
                    'INSERT INTO Book (isbn, title, publisher_id, publication_year,
                       price, category, threshold, quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    ...[$isbn, ...$details, $book['quantity']]
                );
            }

            foreach ($authors as $author) {
                query('INSERT INTO BookAuthor (isbn, author_name) VALUES (?, ?)', $isbn, $author);
            }
            $connection->commit();
        } catch (Throwable $error) {
            // Restore the prior state if any write fails and log the error.
            $connection->rollback();
            error_log($error->getMessage());
            $errors[] = $error instanceof mysqli_sql_exception && $error->getCode() === 1062
                ? 'Check for a duplicate ISBN or author name.'
                : 'Could not save the book.';
        }

        if (!$errors) {
            // Redirect to edit mode so refreshing does not repeat the save.
            $_SESSION['book_form_message'] = $editing ? 'Book updated.' : 'Book added.';
            header('Location: book_form.php?isbn=' . rawurlencode($isbn), true, 303);
            exit;
        }
    }
}

// Read and clear the one-time success message.
$message = $_SESSION['book_form_message'] ?? '';
unset($_SESSION['book_form_message']);
page_top($editing ? 'Edit book' : 'Add book');
?>
<?php // Render the success message or validation errors above the form. ?>
<?php if ($message !== ''): ?>
    <p role="status"><?= e($message) ?></p>
<?php endif; ?>
<?php if ($errors): ?>
    <ul role="alert">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php // Use e() to escape values before putting them into HTML. ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['book_form_csrf']) ?>">
    <label>ISBN <input name="isbn" maxlength="20" value="<?= e($book['isbn']) ?>" required <?= $editing ? 'readonly' : '' ?>></label>
    <label>Title <input name="title" maxlength="200" value="<?= e($book['title']) ?>" required></label>
    <label>Authors (one per line) <textarea name="authors" required><?= e($book['authors']) ?></textarea></label>
    <?php // Keep the chosen publisher selected after loading or validating the form. ?>
    <label>Publisher
        <select name="publisher_id" required>
            <option value="">Select a publisher</option>
            <?php foreach ($publishers as $id => $name): ?>
                <option value="<?= $id ?>" <?= (string) $id === $book['publisher_id'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Publication year <input type="number" name="publication_year" min="1" max="<?= $year ?>" value="<?= e($book['publication_year']) ?>" required></label>
    <label>Price <input name="price" inputmode="decimal" maxlength="9" value="<?= e($book['price']) ?>" required></label>
    <label>Category
        <select name="category" required>
            <option value="">Select a category</option>
            <?php foreach ($categories as $category): ?>
                <option <?= $category === $book['category'] ? 'selected' : '' ?>><?= e($category) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php // Only show starting quantity on add. Later stock changes use inventory. ?>
    <?php if (!$editing): ?>
        <label>Initial quantity <input type="number" name="quantity" min="0" value="<?= e($book['quantity']) ?>" required></label>
    <?php endif; ?>
    <label>Stock threshold <input type="number" name="threshold" min="0" value="<?= e($book['threshold']) ?>" required></label>
    <button><?= $editing ? 'Save changes' : 'Add book' ?></button>
    <?php if ($editing): ?>
        <a href="book_form.php">Add another book</a>
    <?php endif; ?>
</form>
<?php page_bottom(); ?>