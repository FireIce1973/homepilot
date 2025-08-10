<?php
session_start();
require_once '../includes/auth.php';

$auth = new Auth();

// Restrict to admins only
if (!$auth->isAdmin()) {
    header('Location: /account/login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Admin Dashboard - HomePilot</title>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <h1>Admin Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($auth->getUser()['username']); ?>!</p>
        <ul>
            <li><a href="/admin/products/" class="btn">Manage Products</a></li>
            <li><a href="/admin/categories/" class="btn">Manage Categories</a></li>
            <li><a href="/account/logout.php" class="btn">Logout</a></li>
        </ul>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>