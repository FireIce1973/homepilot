<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
} catch (Exception $e) {
    error_log("Initialization error in header.php: " . $e->getMessage());
}

// Calculate cart item count
$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;

// Fetch categories
try {
    $categories = $db->getCategories();
} catch (Exception $e) {
    error_log("Error fetching categories in header.php: " . $e->getMessage());
    $categories = [];
}

// Debug: Log cart count and session ID
error_log("Header accessed: SID=" . session_id() . ", Cart count=" . $cart_count);
?>

<header>
    <div class="container">
        <h1>Home Pilot - Automate everything!</h1>
        <nav>
            <ul>
                <li><a href="/">Home</a></li>
                <li class="dropdown">
                    <a href="/products" class="dropdown-toggle">Products</a>
                    <ul class="dropdown-menu">
                        <li><a href="/products">All Products</a></li>
                        <?php foreach ($categories as $category): ?>
                            <li><a href="/products?category=<?php echo htmlspecialchars($category['slug']); ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php if ($auth->isLoggedIn()): ?>
                    <li><a href="/account/logout.php">Logout (<?php echo htmlspecialchars($auth->getUser()['username']); ?>)</a></li>
                    <?php if ($auth->isAdmin()): ?>
                        <li><a href="/admin">Admin</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="/account/login.php">Login</a></li>
                <?php endif; ?>
                <li>
                    <a href="/cart" class="cart-link">
                        <i class="fas fa-shopping-cart">&nbsp; &nbsp; &nbsp;</i>
                        <span class="cart-count"><?php echo htmlspecialchars($cart_count); ?></span>
                    </a>
                </li>
                <li>
                    <label class="theme-toggle">
                        <input type="checkbox" id="theme-toggle-checkbox">
                        <span class="slider"></span>
                    </label>
                </li>
            </ul>
        </nav>
    </div>
</header>