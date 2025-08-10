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

// Restrict to admins only
if (!$auth->isAdmin()) {
    header('Location: /account/login.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if (!$csrf->validateToken($csrf_token)) {
        $message = ['type' => 'error', 'text' => 'Invalid CSRF token.'];
    } else {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);
        $image = filter_input(INPUT_POST, 'image', FILTER_SANITIZE_URL);
        $video = filter_input(INPUT_POST, 'video', FILTER_SANITIZE_URL);

        if (empty($name) || empty($slug)) {
            $message = ['type' => 'error', 'text' => 'Name and slug are required.'];
        } else {
            $stmt = $conn->prepare("SELECT slug FROM categories WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                $message = ['type' => 'error', 'text' => 'Slug already exists.'];
            } else {
                $stmt = $conn->prepare("INSERT INTO categories (name, slug, image, video) VALUES (?, ?, ?, ?)");
                try {
                    $stmt->execute([$name, $slug, $image ?: null, $video ?: null]);
                    $_SESSION['success'] = 'Category added successfully.';
                    header('Location: /admin/categories/');
                    exit;
                } catch (PDOException $e) {
                    error_log("Category add error: " . $e->getMessage());
                    $message = ['type' => 'error', 'text' => 'Failed to add category.'];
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
    <title>Add Category - HomePilot</title>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Add Category</h1>
        <?php if ($message): ?>
            <p class="<?php echo $message['type']; ?>"><?php echo htmlspecialchars($message['text']); ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <div class="form-group">
                <label for="name">Category Name:</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="form-group">
                <label for="slug">Slug:</label>
                <input type="text" id="slug" name="slug" required>
            </div>
            <div class="form-group">
                <label for="image">Image URL:</label>
                <input type="url" id="image" name="image">
            </div>
            <div class="form-group">
                <label for="video">Video URL:</label>
                <input type="text" id="video" name="video">
            </div>
            <button type="submit" class="btn">Add Category</button>
        </form>
        <a href="/admin/categories/" class="btn">Back to Categories</a>
    </main>

    <?php include '../../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>