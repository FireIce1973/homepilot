<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

// Debug: Log session ID and initial cart state
error_log("cart/add.php started: SID=" . session_id() . ", Initial cart=" . (isset($_SESSION['cart']) ? print_r($_SESSION['cart'], true) : 'Empty'));

// Initialize database, auth, and CSRF
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
    $csrf = new CSRF();
} catch (Exception $e) {
    error_log("Initialization error in cart/add.php: " . $e->getMessage());
    http_response_code(500);
    $_SESSION['error'] = 'Server error. Please try again later.';
    header('Location: /products/');
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    $slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);

    // Debug: Log POST data
    error_log("POST data: csrf_token=$csrf_token, slug=$slug");

    if (!$csrf->validateToken($csrf_token)) {
        error_log("CSRF validation failed in cart/add.php");
        $_SESSION['error'] = 'Invalid CSRF token.';
        header('Location: /products/');
        exit;
    }

    if (!$slug) {
        error_log("No slug provided in cart/add.php");
        $_SESSION['error'] = 'Invalid product.';
        header('Location: /products/');
        exit;
    }

    // Fetch product
    $stmt = $conn->prepare("SELECT id, name, price, stock FROM products WHERE slug = ?");
    $stmt->execute([$slug]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        error_log("Product not found for slug: $slug in cart/add.php");
        $_SESSION['error'] = 'Product not found.';
        header('Location: /products/');
        exit;
    }

    if ($product['stock'] <= 0) {
        error_log("Product out of stock for slug: $slug in cart/add.php");
        $_SESSION['error'] = 'Product is out of stock.';
        header('Location: /products/?slug=' . urlencode($slug));
        exit;
    }

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Add or update product in cart
    $product_id = $product['id'];
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']++;
    } else {
        $_SESSION['cart'][$product_id] = [
            'slug' => $slug,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => 1
        ];
    }

    // Debug: Log cart after update
    error_log("Cart updated: SID=" . session_id() . ", Cart=" . print_r($_SESSION['cart'], true));

    $_SESSION['success'] = 'Product added to cart.';
    header('Location: /products/?slug=' . urlencode($slug));
    exit;
} else {
    error_log("Invalid request method in cart/add.php");
    $_SESSION['error'] = 'Invalid request.';
    header('Location: /products/');
    exit;
}