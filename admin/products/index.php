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

// Fetch all products
$stmt = $conn->prepare("
    SELECT p.id, p.name, p.slug, p.price, p.supplier1, p.price1, p.supplier2, p.price2, p.image, p.images, p.video_url, p.stock, p.created_at, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.created_at DESC
");
$stmt->execute();
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../../includes/head.php'; ?>
    <title>Manage Products - HomePilot</title>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Manage Products</h1>
        <a href="/admin/products/add.php" class="btn">Add New Product</a>
        <?php if (empty($products)): ?>
            <p>No products found.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Price</th>
                        <th>Image</th>
                        <th>Video</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Created At</th>
                        <th>Actions</th>
                        <th>Supplier1</th>
						<th>Price1</th>
						<th>Supplier2</th>
						<th>Price2</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['slug']); ?></td>
                            <td>R<?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <?php
                                $images = json_decode($product['images'], true) ?: [];
                                $display_image = $product['image'] ?: (isset($images[0]) ? $images[0] : '/assets/images/placeholder.jpg');
                                ?>
                                <img src="<?php echo htmlspecialchars($display_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="max-width: 100px; height: auto;">
                            </td>
                            <td><?php echo $product['video_url'] ? '<a href="' . htmlspecialchars($product['video_url']) . '" target="_blank">Video</a>' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($product['stock']); ?></td>
                            <td><?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?></td>
                            <td><?php echo htmlspecialchars($product['created_at']); ?></td>
                            <td>
                                <a href="/admin/products/edit.php?slug=<?php echo htmlspecialchars($product['slug']); ?>" class="btn">Edit</a>
                                <form action="/admin/products/delete.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf->getToken()); ?>">
                                    <input type="hidden" name="slug" value="<?php echo htmlspecialchars($product['slug']); ?>">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this product?');">Delete</button>
                                </form>
                                <td><?php echo htmlspecialchars($product['supplier1']); ?></td>
								<td>R<?php echo number_format($product['price1'], 2); ?></td>
								<td><?php echo htmlspecialchars($product['supplier2']); ?></td>
								<td>R<?php echo number_format($product['price2'], 2); ?></td>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <a href="/admin" class="btn">Back to Dashboard</a>
    </main>

    <?php include '../../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>