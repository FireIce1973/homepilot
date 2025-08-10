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

// Fetch all categories
$stmt = $conn->prepare("SELECT id, name, slug, image, video, order_index, created_at FROM categories ORDER BY order_index, name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get CSRF token
$csrf_token = $csrf->getToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../../includes/head.php'; ?>
    <title>Manage Categories - HomePilot</title>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
</head>
<body>
    <?php include '../../includes/header.php'; ?>

    <main class="container">
        <h1>Manage Categories</h1>
        <p>Drag and drop categories to reorder them.</p>
        <a href="/admin/categories/add.php" class="btn">Add New Category</a>
        <?php if (empty($categories)): ?>
            <p>No categories found.</p>
        <?php else: ?>
            <table class="admin-table" id="category-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Image</th>
                        <th>Video</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="sortable">
                    <?php foreach ($categories as $category): ?>
                        <tr data-id="<?php echo htmlspecialchars($category['id']); ?>">
                            <td><?php echo htmlspecialchars($category['order_index']); ?></td>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td><?php echo htmlspecialchars($category['slug']); ?></td>
                            <td>
                                <?php if ($category['image']): ?>
                                    <img src="<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" style="max-width: 100px; height: auto;">
                                <?php else: ?>
                                    No Image
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($category['video']): ?>
                                    <video src="<?php echo htmlspecialchars($category['video']); ?>" style="max-width: 100px; height: auto;" muted></video>
                                <?php else: ?>
                                    No Video
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($category['created_at']); ?></td>
                            <td>
                                <a href="/admin/categories/edit.php?id=<?php echo htmlspecialchars($category['id']); ?>" class="btn">Edit</a>
                                <form action="/admin/categories/delete.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($category['id']); ?>">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this category? Products in this category will be uncategorized.');">Delete</button>
                                </form>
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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sortableTable = document.getElementById('sortable');
            if (sortableTable) {
                Sortable.create(sortableTable, {
                    animation: 150,
                    handle: 'tr',
                    onEnd: function (evt) {
                        const items = Array.from(sortableTable.querySelectorAll('tr')).map((tr, index) => ({
                            id: tr.getAttribute('data-id'),
                            order_index: index + 1
                        }));
                        fetch('/admin/categories/reorder.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': '<?php echo htmlspecialchars($csrf_token); ?>'
                            },
                            body: JSON.stringify({ items })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Failed to reorder categories: ' . (data.message || 'Unknown error'));
                            }
                        })
                        .catch(error => {
                            console.error('Reorder error:', error);
                            alert('Failed to reorder categories.');
                        });
                    }
                });
            }
        });
    </script>
</body>
</html>