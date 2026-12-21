<?php
function renderBookstoreHeader(?string $role): void
{
    $menus = [
        'guest' => [
            'Log in' => 'accounts_cart/login.php',
            'Create account' => 'accounts_cart/signup.php',
        ],
        'customer' => [
            'Browse books' => 'accounts_cart/books.php',
            'Cart' => 'accounts_cart/cart.php',
            'Order history' => 'Checkout_and_ordersHistory/order_history.php',
            'Profile' => 'accounts_cart/profile.php',
        ],
        'admin' => [
            'Update stock' => 'inventory_publishers/stockupdate.php',
            'Publishers' => 'inventory_publishers/publishers.php',
            'Pending orders' => 'inventory_publishers/pendingorders.php',
            'Replenishment order count' => 'inventory_publishers/ordercount.php',
            'Profile' => 'accounts_cart/profile.php',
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
                    <button type="submit">Log out</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <?php
}
