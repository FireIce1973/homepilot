<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php'; // Add CSRF include

// Initialize database, auth, and CSRF
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
    $csrf = new CSRF();
} catch (Exception $e) {
    error_log("Initialization error in cart/index.php: " . $e->getMessage());
    http_response_code(500);
    die("Server error. Please try again later.");
}

// Debug: Log session ID and cart contents
error_log("Cart page accessed: SID=" . session_id() . ", Cart=" . (isset($_SESSION['cart']) ? print_r($_SESSION['cart'], true) : 'Empty'));

// Get CSRF token
$csrf_token = $csrf->getToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Cart - HomePilot</title>
    <style>
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        .cart-table th, .cart-table td {
            border: 1px solid #ddd;
            padding: 0.5rem;
            text-align: left;
        }
        .cart-table th {
            background-color: #f4f4f4;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <h1>Your Cart</h1>
        <?php if (isset($_SESSION['success'])): ?>
            <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (empty($_SESSION['cart'])): ?>
            <p>Your cart is empty.</p>
            <a href="/products/" class="btn">Continue Shopping</a>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total = 0;
                    foreach ($_SESSION['cart'] as $product_id => $item):
                        $item_total = $item['price'] * $item['quantity'];
                        $total += $item_total;
                    ?>
                        <tr>
                            <td><a href="/products/?slug=<?php echo htmlspecialchars($item['slug']); ?>"><?php echo htmlspecialchars($item['name']); ?></a></td>
                            <td>R<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            <td>R<?php echo number_format($item_total, 2); ?></td>
                            <td>
                                <form action="/cart/remove.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product_id); ?>">
                                    <button type="submit" class="btn btn-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3"><strong>Total</strong></td>
                        <td><strong>R<?php echo number_format($total, 2); ?></strong></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
            <a href="/products/" class="btn">Continue Shopping</a>
            <a href="/checkout/" class="btn">Proceed to Checkout</a>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>