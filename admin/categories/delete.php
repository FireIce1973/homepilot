<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

$auth = new Auth();
$csrf = new CSRF();
$db = new Database();
$conn = $db->getConnection();

// Restrict to admins only
if (!$auth->isAdmin()) {
    header('Location: /account/login.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT);

    if (!$csrf->validateToken($csrf_token)) {
        $_SESSION['error'] = 'Invalid CSRF token.';
    } elseif (!$id) {
        $_SESSION['error'] = 'Invalid category ID.';
    } else {
        try {
            // Set category_id to NULL for products in this category
            $stmt = $conn->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?");
            $stmt->execute([$id]);

            // Delete category
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['success'] = 'Category deleted successfully.';
        } catch (PDOException $e) {
            error_log("Category delete error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to delete category.';
        }
    }
}

header('Location: /admin/categories/');
exit;