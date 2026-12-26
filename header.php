<?php
function renderBookstoreBrand(string $basePath): void
{
    echo "<script>addEventListener('pageshow', e => { if (e.persisted) location.reload(); });</script>";
    $script = $_SERVER['SCRIPT_NAME'];
    ?>
    <a class="store-brand" href="<?= $basePath ?>index.php" aria-label="Bookstore home">
        <img src="<?= $basePath ?>favicon.png" alt="" width="64" height="64">
        <span>Bookstore</span>
    </a>
    <?php
}

function renderBookstoreMenu(?string $role, string $basePath, string $currentPage = ''): void
{
    $menus = [
        'guest' => [
            'Login' => 'accounts_cart/login.php',
            'Create account' => 'accounts_cart/signup.php',
        ],
        'customer' => [
            'Profile' => 'accounts_cart/profile.php',
            'Books' => 'accounts_cart/books.php',
            'Cart' => 'accounts_cart/cart.php',
            'My orders' => 'Checkout_and_ordersHistory/order_history.php',
        ],
        'admin' => [
            'Profile' => 'accounts_cart/profile.php',
            'Books' => 'accounts_cart/books.php',
            'Sales reports' => 'catalog/sales_reports.php',
            'Pending orders' => 'inventory_publishers/pendingorders.php',
            'Update stock' => 'inventory_publishers/stockupdate.php',
            'Publishers' => 'inventory_publishers/publishers.php',
            'Order count' => 'inventory_publishers/ordercount.php',
        ],
    ];

    $menuRole = $role === 'customer' || $role === 'admin' ? $role : 'guest';

    // Detail pages belong to the tab that opens them.
    $section = [
        'Checkout_and_ordersHistory/checkout.php' => 'accounts_cart/cart.php',
        'catalog/book_form.php' => 'accounts_cart/books.php',
    ][$currentPage] ?? $currentPage;
    ?>
    <nav class="bookstore-menu" aria-label="Bookstore">
        <?php foreach ($menus[$menuRole] as $label => $path): ?>
            <a href="<?= $basePath . $path ?>"<?php if ($path === $section): ?>
                aria-current="<?= $path === $currentPage ? 'page' : 'location' ?>"<?php endif; ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <?php if ($menuRole !== 'guest'): ?>
            <form method="post" action="<?= $basePath ?>accounts_cart/logout.php">
                <button type="submit">Logout</button>
            </form>
        <?php endif; ?>
    </nav>
    <?php
}

function renderBookstorePageHeader(string $title): void
{
    $script = $_SERVER['SCRIPT_NAME'];
    $currentPage = basename(dirname($script)) . '/' . basename($script);
    $role = isset($_SESSION['user_id']) ? ($_SESSION['role'] ?? null) : null;
    renderBookstoreBrand('../');
    ?>
    <h1 class="visually-hidden"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php
    renderBookstoreMenu($role, '../', $currentPage);
}
