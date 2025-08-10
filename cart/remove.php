<?php
session_start();
require_once '../includes/csrf.php';

// Initialize CSRF
$csrf = new CSRF();

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if (!$csrf->validateToken($csrf_token)) {
        error_log("CSRF validation failed in cart/remove.php");
        $_SESSION['error'] = 'Invalid CSRF token.';
        header('Location: /cart/');
        exit;
    }

    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_STRING);
    if ($product_id && isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        error_log("Product removed from cart: product_id=$product_id, SID=" . session_id());
        $_SESSION['success'] = 'Product removed from cart.';
    } else {
        error_log("Invalid product_id in cart/remove.php: $product_id");
        $_SESSION['error'] = 'Invalid product.';
    }
    header('Location: /cart/');
    exit;
} else {
    error_log("Invalid request method in cart/remove.php");
    $_SESSION['error'] = 'Invalid request.';
    header('Location: /cart/');
    exit;
}