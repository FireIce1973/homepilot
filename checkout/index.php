<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

// Debug: Log session state
error_log("checkout/index.php started: SID=" . session_id() . ", User_id=" . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . ", Cart=" . (isset($_SESSION['cart']) ? print_r($_SESSION['cart'], true) : 'Empty'));
file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Checkout cart: " . print_r($_SESSION['cart'] ?? [], true) . "\n", FILE_APPEND);

// Initialize database, auth, and CSRF
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
    $csrf = new CSRF();
} catch (Exception $e) {
    error_log("Initialization error in checkout/index.php: " . $e->getMessage());
    file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Checkout DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $_SESSION['error'] = 'Database error. Please try again or contact support.';
    header('Location: /cart/');
    exit;
}

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    $_SESSION['error'] = 'Please log in to proceed with checkout.';
    header('Location: /account/login.php');
    exit;
}

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['error'] = 'Your cart is empty.';
    header('Location: /cart/');
    exit;
}

// Enrich cart with slugs
$cart = $_SESSION['cart'];
foreach ($cart as $product_id => &$item) {
    try {
        $stmt = $conn->prepare("SELECT slug FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            error_log("Product not found: product_id=$product_id");
            file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Product not found: product_id=$product_id\n", FILE_APPEND);
            $_SESSION['error'] = 'Invalid product in cart.';
            header('Location: /cart/');
            exit;
        }
        $item['slug'] = $product['slug'];
    } catch (PDOException $e) {
        error_log("Error fetching product slug: " . $e->getMessage());
        file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Error fetching product slug: " . $e->getMessage() . "\n", FILE_APPEND);
        $_SESSION['error'] = 'Error processing cart. Please try again.';
        header('Location: /cart/');
        exit;
    }
}
$_SESSION['cart'] = $cart;

// Calculate total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
$total = number_format($total, 2, '.', '');

// PayFast configuration
$payfast_url = 'https://sandbox.payfast.co.za/eng/process'; // Sandbox for testing
$merchant_id = '10041028'; // Replace with your PayFast merchant ID
$merchant_key = 'u6rjn8ka3axic'; // Replace with your PayFast merchant key
$return_url = 'https://homepilot.co.za/checkout/success.php';
$cancel_url = 'https://homepilot.co.za/checkout/cancel.php';
$notify_url = 'https://homepilot.co.za/checkout/notify.php';

// Generate PayFast data
$payfast_data = [
    'merchant_id' => $merchant_id,
    'merchant_key' => $merchant_key,
    'return_url' => $return_url,
    'cancel_url' => $cancel_url,
    'notify_url' => $notify_url,
    'name_first' => $auth->getUser()['first_name'] ?? '',
    'email_address' => $auth->getUser()['email'] ?? '',
    'm_payment_id' => uniqid('ORDER_'),
    'amount' => $total,
    'item_name' => 'HomePilot Order',
    'item_description' => 'Order from HomePilot website',
    'custom_str1' => $auth->getUser()['id'],
    'custom_str2' => json_encode($_SESSION['cart'])
];

// Generate signature
$payfast_data_string = http_build_query($payfast_data);
$signature = md5($payfast_data_string);
// $signature .= '&passphrase=' . urlencode('your_payfast_passphrase'); // Uncomment if passphrase is set
$payfast_data['signature'] = $signature;

// Debug: Log PayFast data
error_log("PayFast data sent: " . print_r($payfast_data, true));
file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - PayFast data sent: " . print_r($payfast_data, true) . "\n", FILE_APPEND);

// Get CSRF token
$csrf_token = $csrf->getToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Checkout - HomePilot</title>
    <style>
        .checkout-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        .checkout-table th, .checkout-table td {
            border: 1px solid #ddd;
            padding: 0.5rem;
            text-align: left;
        }
        .checkout-table th {
            background-color: #f4f4f4;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <main class="container">
        <h1>Checkout</h1>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <table class="checkout-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td>R<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                        <td>R<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="3"><strong>Total</strong></td>
                    <td><strong>R<?php echo number_format($total, 2); ?></strong></td>
                </tr>
            </tbody>
        </table>
        <form action="<?php echo htmlspecialchars($payfast_url); ?>" method="POST">
            <?php foreach ($payfast_data as $key => $value): ?>
                <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
            <?php endforeach; ?>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <button type="submit" class="btn">Proceed to PayFast</button>
            <a href="/cart/" class="btn btn-danger">Back to Cart</a>
        </form>
    </main>
    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>