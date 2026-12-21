<?php
function renderBookstoreHeader(?string $role): void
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
    ?>
    <header>
        <h1>Online Bookstore</h1>
        <?php if ($menuRole === 'guest'): ?>
            <p>Log in or create an account to browse books.</p>
        <?php endif; ?>
        <nav class="bookstore-menu" aria-label="Bookstore">
            <?php foreach ($menus[$menuRole] as $label => $path): ?>
                <a href="<?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
            <?php if ($menuRole !== 'guest'): ?>
                <form method="post" action="accounts_cart/logout.php">
                    <button type="submit">Logout</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <?php
}
