<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

$auth = new Auth();
$csrf = new CSRF();
$db = new Database();

// Restrict to admins only
if (!$auth->isAdmin()) {
    header('Location: /account/login.php');
    exit;
}

// Validate CSRF token
$csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
if (!$csrf->validateToken($csrf_token)) {
    $_SESSION['error'] = 'Invalid CSRF token.';
    header('Location: /admin/products/');
    exit;
}

// Delete product
$slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);
if ($slug) {
    $result = $db->deleteProduct($slug);
    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
} else {
    $_SESSION['error'] = 'No product specified.';
}

header('Location: /admin/products/');
exit;
?>