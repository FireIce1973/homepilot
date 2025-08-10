<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

$auth = new Auth();
$csrf = new CSRF();
$db = new Database();
$conn = $db->getConnection();
$message = '';
$product = null;
$categories = [];

// Restrict to admins only
if (!$auth->isAdmin()) {
    $_SESSION['error'] = 'Unauthorized access.';
    header('Location: /account/login.php');
    exit;
}

// Get and validate product slug
$slug = filter_input(INPUT_GET, 'slug', FILTER_SANITIZE_STRING);
if (!$slug) {
    $_SESSION['error'] = 'Invalid product slug.';
    error_log("Invalid product slug: " . print_r($_GET, true));
    header('Location: /admin/products/');
    exit;
}

// Fetch product
$stmt = $conn->prepare("SELECT id, name, slug, description, price, supplier1, price1, supplier2, price2, image, images, video_url, stock, category_id FROM products WHERE slug = ?");
$stmt->execute([$slug]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) {
    $_SESSION['error'] = 'Product not found for slug ' . $slug . '.';
    header('Location: /admin/products/');
    exit;
}

// Fetch categories
try {
    $categories = $db->getCategories();
} catch (Exception $e) {
    error_log("Error fetching categories in admin/products/edit.php: " . $e->getMessage());
    $message = ['type' => 'error', 'text' => 'Failed to load categories.'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if (!$csrf->validateToken($csrf_token)) {
        $message = ['type' => 'error', 'text' => 'Invalid CSRF token.'];
        error_log("CSRF validation failed for slug=$slug");
    } else {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $new_slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
        $supplier1 = filter_input(INPUT_POST, 'supplier1', FILTER_SANITIZE_STRING);
        $price1 = filter_input(INPUT_POST, 'price1', FILTER_VALIDATE_FLOAT);
		$supplier2 = filter_input(INPUT_POST, 'supplier2', FILTER_SANITIZE_STRING);
        $price2 = filter_input(INPUT_POST, 'price2', FILTER_VALIDATE_FLOAT);
        $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
        $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $image = filter_input(INPUT_POST, 'image', FILTER_SANITIZE_URL);
        $images = array_filter(array_map('trim', explode(',', filter_input(INPUT_POST, 'images', FILTER_SANITIZE_STRING))));
        $video_url = filter_input(INPUT_POST, 'video_url', FILTER_SANITIZE_URL);

        if (empty($name) || empty($new_slug) || $price === false || $stock === false || !$category_id) {
            $message = ['type' => 'error', 'text' => 'All fields are required, and price/stock must be valid numbers.'];
            error_log("Validation failed for slug=$slug: Invalid fields");
        } else {
            $stmt = $conn->prepare("SELECT slug FROM products WHERE slug = ? AND id != ?");
            $stmt->execute([$new_slug, $product['id']]);
            if ($stmt->fetch()) {
                $message = ['type' => 'error', 'text' => 'Slug already exists.'];
                error_log("Slug conflict for slug=$slug: New slug=$new_slug");
            } else {
                $stmt = $conn->prepare("
                    UPDATE products 
                    SET name = ?, slug = ?, description = ?, price = ?, supplier1 = ?, price1 = ?, supplier2 = ?, price2 = ?, image = ?, images = ?, video_url = ?, stock = ?, category_id = ?
                    WHERE id = ?
                ");
                try {
                    $images_json = json_encode($images);
                    $stmt->execute([$name, $new_slug, $description ?: null, $price, $supplier1 ?: null, $price1, $supplier2 ?: null, $price2, $image ?: null, $images_json, $video_url ?: null, $stock, $category_id, $product['id']]);
                    $_SESSION['success'] = 'Product updated successfully.';
                    error_log("Product updated successfully: slug=$slug, Name=$name, New slug=$new_slug");
                    header('Location: /admin/products/');
                    exit;
                } catch (PDOException $e) {
                    error_log("Product update error: slug=$slug, Error=" . $e->getMessage());
                    $message = ['type' => 'error', 'text' => 'Failed to update product.'];
                }
            }
        }
    }
}

// Get CSRF token
$csrf_token = $csrf->getToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../../includes/head.php'; ?>
    <title>Edit Product - HomePilot</title>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Edit Product (Slug: <?php echo htmlspecialchars($slug); ?>)</h1>
        <?php if ($message): ?>
            <p class="<?php echo $message['type']; ?>"><?php echo htmlspecialchars($message['text']); ?></p>
        <?php endif; ?>
        <?php if ($product): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <div class="form-group">
                    <label for="name">Product Name:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="slug">Slug:</label>
                    <input type="text" id="slug" name="slug" value="<?php echo htmlspecialchars($product['slug']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($product['description'] ?: ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="price">Price (R):</label>
                    <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stock:</label>
                    <input type="number" id="stock" name="stock" value="<?php echo htmlspecialchars($product['stock']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Category:</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category['id']); ?>" <?php echo $product['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="image">Primary Image URL:</label>
                    <input type="text" id="image" name="image" value="<?php echo htmlspecialchars($product['image'] ?: ''); ?>">
                </div>
                <div class="form-group">
                    <label for="images">Additional Image URLs (comma-separated):</label>
                    <input type="text" id="images" name="images" value="<?php echo htmlspecialchars(implode(',', json_decode($product['images'], true) ?: [])); ?>" placeholder="e.g., /assets/images/image1.jpg,/assets/images/image2.jpg">
                </div>
                <div class="form-group">
                    <label for="video_url">YouTube Video URL:</label>
                    <input type="url" id="video_url" name="video_url" value="<?php echo htmlspecialchars($product['video_url'] ?: ''); ?>" placeholder="e.g., https://www.youtube.com/watch?v=VIDEO_ID">
                </div>
                <div class="form-group">
                    <label for="supplier1">1st Supplier:</label>
                    <input type="text" id="supplier1" name="supplier1" value="<?php echo htmlspecialchars($product['supplier1'] ?: ''); ?>">
                </div>
				<div class="form-group">
                    <label for="price1">Price (R):</label>
                    <input type="number" id="price1" name="price1" step="0.01" value="<?php echo htmlspecialchars($product['price1']); ?>">
                </div>
				<div class="form-group">
                    <label for="supplier2">2nd Supplier:</label>
                    <input type="text" id="supplier2" name="supplier2" value="<?php echo htmlspecialchars($product['supplier2'] ?: ''); ?>">
                </div>
				<div class="form-group">
                    <label for="price2">Price (R):</label>
                    <input type="number" id="price2" name="price2" step="0.01" value="<?php echo htmlspecialchars($product['price2']); ?>">
                </div>
                <button type="submit" class="btn">Update Product</button>
            </form>
            <p>Debug: Editing product slug <?php echo htmlspecialchars($product['slug']); ?>, Name: <?php echo htmlspecialchars($product['name']); ?></p>
        <?php else: ?>
            <p class="error">Product not found for slug <?php echo htmlspecialchars($slug); ?>.</p>
        <?php endif; ?>
        <a href="/admin/products/" class="btn">Back to Products</a>
    </main>

    <?php include '../../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>