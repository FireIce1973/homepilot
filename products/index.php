<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php'; // Add CSRF include

// Initialize database, auth, and CSRF
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
    $csrf = new CSRF();
} catch (Exception $e) {
    error_log("Initialization error in products/index.php: " . $e->getMessage());
    http_response_code(500);
    die("Server error. Please try again later.");
}

// Fetch categories for filter
try {
    $categories = $db->getCategories();
} catch (Exception $e) {
    error_log("Error fetching categories: " . $e->getMessage());
    $categories = [];
}

// Fetch products or single product
$category_slug = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING);
$product_slug = filter_input(INPUT_GET, 'slug', FILTER_SANITIZE_STRING);
$products = [];

if ($product_slug) {
    // Single product view
    $stmt = $conn->prepare("
        SELECT p.id, p.name, p.slug, p.description, p.price, p.image, p.images, p.video_url, p.stock, c.name AS category_name, c.slug AS category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.slug = ?
    ");
    $stmt->execute([$product_slug]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    // Product listing
    $where = '';
    $params = [];
    if ($category_slug) {
        $stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$category_slug]);
        $category = $stmt->fetch();
        if ($category) {
            $where = 'WHERE category_id = ?';
            $params[] = $category['id'];
        }
    }
    $stmt = $conn->prepare("SELECT slug, name, price, image, images, stock, category_id FROM products $where ORDER BY name");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get CSRF token
$csrf_token = $csrf->getToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Products - HomePilot</title>
    <style>
        .product-gallery {
            position: relative;
            max-width: 400px;
            height: 300px;
            margin-bottom: 1rem;
        }
        .product-gallery img {
            max-width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            display: none;
            position: absolute;
            top: 0;
            left: 0;
        }
        .product-gallery img.active {
            display: block;
        }
        .product-video {
            margin-top: 1rem;
            max-width: 400px;
        }
        .product-video iframe {
            width: 100%;
            height: 225px; /* 16:9 aspect ratio for 400px width */
            border-radius: 8px;
        }
        .product-card {
            text-align: center;
        }
        .product-card a.btn {
            display: inline-block;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <h1>Products</h1>
        <?php if (isset($_SESSION['success'])): ?>
            <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if ($product_slug && $product): ?>
            <div class="product-detail">
                <div class="product-image">
                    <div class="product-gallery">
                        <?php
                        // Combine primary image and additional images
                        $images = [];
                        if ($product['image']) {
                            $images[] = $product['image'];
                        }
                        $additional_images = json_decode($product['images'], true) ?: [];
                        $images = array_merge($images, array_filter($additional_images, function($img) {
                            return !empty($img) && $img !== '/assets/images/placeholder.jpg';
                        }));
                        // Fallback to placeholder if no images
                        if (empty($images)) {
                            $images = ['/assets/images/placeholder.jpg'];
                        }
                        foreach ($images as $index => $image): ?>
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>">
                        <?php endforeach; ?>
                    </div>
                    <p>Debug: <?php echo count($images); ?> image(s) loaded.</p>
                </div>
                <div class="product-info">
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    <p class="category">Category: <a href="/products?category=<?php echo htmlspecialchars($product['category_slug']); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></p>
                    <p class="price">R<?php echo number_format($product['price'], 2); ?></p>
                    <p class="stock"><?php echo $product['stock'] > 0 ? 'In Stock: ' . $product['stock'] : 'Out of Stock'; ?></p>
                    <p class="description"><?php echo htmlspecialchars($product['description'] ?: 'No description available.'); ?></p>
                    <?php if ($product['video_url']): ?>
                        <?php
                        // Normalize YouTube URL to embed format
                        $video_url = $product['video_url'];
                        if (preg_match('/(youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                            $video_id = $matches[2];
                            $embed_url = "https://www.youtube.com/embed/$video_id";
                        } else {
                            $embed_url = null;
                        }
                        ?>
                        <?php if ($embed_url): ?>
                            <div class="product-video">
                                <iframe src="<?php echo htmlspecialchars($embed_url); ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                            </div>
                        <?php else: ?>
                            <p class="error">Invalid YouTube video URL.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($product['stock'] > 0): ?>
                        <form action="/cart/add.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="slug" value="<?php echo htmlspecialchars($product['slug']); ?>">
                            <button type="button" class="btn" onclick="window.location.href='/products?category=<?php echo htmlspecialchars($product['category_slug']); ?>'">Back to <?php echo htmlspecialchars($product['category_name']); ?> models</button>
                            <button type="submit" class="btn">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <p class="error">Out of Stock</p>
                    <?php endif; ?>
                </div>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const gallery = document.querySelector('.product-gallery');
                    const images = gallery.querySelectorAll('img');
                    console.log('Carousel initialized with ' + images.length + ' images');
                    if (images.length > 1) {
                        let currentIndex = 0;
                        function rotateImages() {
                            images.forEach(img => img.classList.remove('active'));
                            images[currentIndex].classList.add('active');
                            console.log('Showing image index: ' + currentIndex + ', src: ' + images[currentIndex].src);
                            currentIndex = (currentIndex + 1) % images.length;
                        }
                        rotateImages(); // Show first image
                        setInterval(rotateImages, 4000); // Rotate every 4 seconds
                    } else {
                        console.log('Only one image, no rotation needed');
                        if (images.length > 0) {
                            images[0].classList.add('active');
                        }
                    }
                });
            </script>
        <?php else: ?>
            <div class="category-filter">
                <label for="category">Filter by Category:</label>
                <select id="category" onchange="window.location.href='/products?category=' + this.value;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['slug']); ?>" <?php echo $category_slug === $category['slug'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="product-grid">
                <?php if (empty($products)): ?>
                    <p>No products found.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <?php
                            $images = json_decode($product['images'], true) ?: [];
                            $display_image = $product['image'] ?: (isset($images[0]) ? $images[0] : '/assets/images/placeholder.jpg');
                            ?>
                            <a href="/products/?slug=<?php echo htmlspecialchars($product['slug']); ?>">
                                <img src="<?php echo htmlspecialchars($display_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </a>
                            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                            <p class="price">R<?php echo number_format($product['price'], 2); ?></p>
                            <?php if ($product['stock'] > 0): ?>
                                <a href="/products/?slug=<?php echo htmlspecialchars($product['slug']); ?>" class="btn">View</a>
                            <?php else: ?>
                                <p class="error">Out of Stock</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>