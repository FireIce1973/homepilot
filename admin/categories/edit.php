<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

// Clear any cached category data in session
unset($_SESSION['category']);

// Initialize classes
$auth = new Auth();
$csrf = new CSRF();
$db = new Database();
$conn = $db->getConnection();
$message = '';
$category = null;

// Restrict to admins only
if (!$auth->isAdmin()) {
    $_SESSION['error'] = 'Unauthorized access.';
    header('Location: /account/login.php');
    exit;
}

// Get and validate category ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
error_log("Edit.php accessed with ID: " . ($id !== false ? $id : 'Invalid') . ", GET: " . print_r($_GET, true));

if ($id === false || $id <= 0) {
    $_SESSION['error'] = 'Invalid category ID.';
    error_log("Invalid category ID: " . print_r($_GET, true));
    header('Location: /admin/categories/');
    exit;
}

// Fetch category
$stmt = $conn->prepare("SELECT id, name, slug, image, video FROM categories WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);
error_log("Category fetched for ID=$id: " . ($category ? json_encode($category) : 'Not found'));

if (!$category) {
    $_SESSION['error'] = 'Category not found for ID ' . $id . '.';
    header('Location: /admin/categories/');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if (!$csrf->validateToken($csrf_token)) {
        $message = ['type' => 'error', 'text' => 'Invalid CSRF token.'];
        error_log("CSRF validation failed for ID=$id");
    } else {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $slug = filter_input(INPUT_POST, 'slug', FILTER_SANITIZE_STRING);
        $image = filter_input(INPUT_POST, 'image', FILTER_SANITIZE_URL);
        $video = filter_input(INPUT_POST, 'video', FILTER_SANITIZE_URL);

        if (empty($name) || empty($slug)) {
            $message = ['type' => 'error', 'text' => 'Name and slug are required.'];
            error_log("Validation failed for ID=$id: Name or slug empty");
        } else {
            $stmt = $conn->prepare("SELECT slug FROM categories WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $id]);
            if ($stmt->fetch()) {
                $message = ['type' => 'error', 'text' => 'Slug already exists.'];
                error_log("Slug conflict for ID=$id: Slug=$slug");
            } else {
                $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ?, image = ?, video = ? WHERE id = ?");
                try {
                    $stmt->execute([$name, $slug, $image ?: null, $video ?: null, $id]);
                    $_SESSION['success'] = 'Category updated successfully.';
                    error_log("Category updated successfully: ID=$id, Name=$name, Slug=$slug");
                    header('Location: /admin/categories/');
                    exit;
                } catch (PDOException $e) {
                    error_log("Category update error: ID=$id, Error=" . $e->getMessage());
                    $message = ['type' => 'error', 'text' => 'Failed to update category.'];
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
    <title>Edit Category - HomePilot</title>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Edit Category (ID: <?php echo htmlspecialchars($id); ?>)</h1>
        <?php if ($message): ?>
            <p class="<?php echo $message['type']; ?>"><?php echo htmlspecialchars($message['text']); ?></p>
        <?php endif; ?>
        <?php if ($category): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <div class="form-group">
                    <label for="name">Category Name:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="slug">Slug:</label>
                    <input type="text" id="slug" name="slug" value="<?php echo htmlspecialchars($category['slug']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="image">Image URL:</label>
                    <input type="text" id="image" name="image" value="<?php echo htmlspecialchars($category['image'] ?: ''); ?>">
                </div>
                <div class="form-group">
                    <label for="video">Video URL:</label>
                    <input type="text" id="video" name="video" value="<?php echo htmlspecialchars($category['video'] ?: ''); ?>">
                </div>
                <button type="submit" class="btn">Update Category</button>
            </form>
            <p>Debug: Editing category ID <?php echo htmlspecialchars($category['id']); ?>, Name: <?php echo htmlspecialchars($category['name']); ?></p>
        <?php else: ?>
            <p class="error">Category not found for ID <?php echo htmlspecialchars($id); ?>.</p>
        <?php endif; ?>
        <a href="/admin/categories/" class="btn">Back to Categories</a>
    </main>

    <?php include '../../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>