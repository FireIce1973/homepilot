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
$categories = [];

// Restrict to admins only
if (!$auth->isAdmin()) {
    header('Location: /account/login.php');
    exit;
}

// Fetch categories
try {
    $categories = $db->getCategories();
} catch (Exception $e) {
    error_log("Error fetching categories in admin/products/add.php: " . $e->getMessage());
    $message = ['type' => 'error', 'text' => 'Failed to load categories.'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if (!$csrf->validateToken($csrf_token)) {
        $message = ['type' => 'error', 'text' => 'Invalid CSRF token.'];
    } else {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);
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

        if (empty($name) || empty($slug) || $price === false || $stock === false || !$category_id) {
            $message = ['type' => 'error', 'text' => 'All fields are required, and price/stock must be valid numbers.'];
        } else {
            $stmt = $conn->prepare("SELECT slug FROM products WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                $message = ['type' => 'error', 'text' => 'Slug already exists.'];
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO products (name, slug, description, price, supplier1, price1, supplier2, price2, image, images, video_url, stock, category_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                try {
                    $images_json = json_encode($images);
                    $stmt->execute([$name, $slug, $description ?: null, $price, $supplier1 ?: null, $price1, $supplier2 ?: null, $price2, $image ?: null, $images_json, $video_url ?: null, $stock, $category_id]);
                    $_SESSION['success'] = 'Product added successfully.';
                    header('Location: /admin/products/');
                    exit;
                } catch (PDOException $e) {
                    error_log("Product add error: " . $e->getMessage());
                    $message = ['type' => 'error', 'text' => 'Failed to add product.'];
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
    <title>Add Product - HomePilot</title>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Add Product</h1>
        <?php if ($message): ?>
            <p class="<?php echo $message['type']; ?>"><?php echo htmlspecialchars($message['text']); ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <div class="form-group">
                <label for="name">Product Name:</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="form-group">
                <label for="slug">Slug:</label>
                <input type="text" id="slug" name="slug" required>
            </div>
            <div class="form-group">
                <label for="description">Description:</label>
                <textarea id="description" name="description"></textarea>
            </div>
            <div class="form-group">
                <label for="price">Price (R):</label>
                <input type="number" id="price" name="price" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="stock">Stock:</label>
                <input type="number" id="stock" name="stock" required>
            </div>
            <div class="form-group">
                <label for="category_id">Category:</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['id']); ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="image">Primary Image URL:</label>
                <input type="text" id="image" name="image">
            </div>
            <div class="form-group">
                <label for="images">Additional Image URLs (comma-separated):</label>
                <input type="text" id="images" name="images" placeholder="e.g., /assets/images/image1.jpg,/assets/images/image2.jpg">
            </div>
            <div class="form-group">
                <label for="video_url">YouTube Video URL:</label>
                <input type="url" id="video_url" name="video_url" placeholder="e.g., https://www.youtube.com/watch?v=VIDEO_ID">
            </div>
            <div class="form-group">
                <label for="supplier1">1st Supplier:</label>
                <textarea id="supplier1" name="supplier1"></textarea>
            </div>
            <div class="form-group">
                <label for="price1">Price (R):</label>
                <input type="number" id="price1" name="price1" step="0.01">
            </div>
			<div class="form-group">
                <label for="supplier2">2nd Supplier:</label>
                <textarea id="supplier2" name="supplier2"></textarea>
            </div>
            <div class="form-group">
                <label for="price2">Price (R):</label>
                <input type="number" id="price2" name="price2" step="0.01">
            </div>
            <button type="submit" class="btn">Add Product</button>
        </form>
        <a href="/admin/products/" class="btn">Back to Products</a>
    </main>

    <?php include '../../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>