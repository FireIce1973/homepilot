<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Initialize database and auth
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
} catch (Exception $e) {
    error_log("Initialization error in index.php: " . $e->getMessage());
    http_response_code(500);
    die("Server error. Please try again later.");
}

// Fetch categories
try {
    $categories = $db->getCategories();
} catch (Exception $e) {
    error_log("Error fetching categories in index.php: " . $e->getMessage());
    $categories = [];
}

// Get flash messages
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error_message = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head.php'; ?>
    <title>Home Pilot - Smart Home Solutions</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container">
        <h1>Welcome to Home Pilot</h1>
        <p>Explore our range of smart home solutions by category.</p>
        <?php if ($error_message): ?>
            <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <p class="success"><?php echo htmlspecialchars($success_message); ?></p>
        <?php endif; ?>
        <div class="product-grid">
            <?php if (empty($categories)): ?>
                <p>No categories available.</p>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <div class="product-card">
						<h2><?php echo htmlspecialchars($category['name']); ?></h2>
                        <?php if ($category['video']): ?>
                            <video height="100" width="150" muted="" controlslist="nodownload noremoteplayback" disablepictureinpicture="" disableremoteplayback="" x-webkit-airplay="deny" class="product-video" autoplay muted loop playsinline>
                                <source  src="<?php echo htmlspecialchars($category['video']); ?>" type="video/mp4">
                                <img src="<?php echo htmlspecialchars($category['image'] ?: '/assets/images/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>">
                            </video>
                        <?php else: ?>
                            <img src="<?php echo htmlspecialchars($category['image'] ?: '/assets/images/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>">
                        <?php endif; ?>
                        <a href="/products?category=<?php echo htmlspecialchars($category['slug']); ?>" class="btn">VIEW ALL</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>