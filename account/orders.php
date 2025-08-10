<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Debug: Log session state
error_log("account/orders.php started: SID=" . session_id() . ", User_id=" . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . ", Cart=" . (isset($_SESSION['cart']) ? print_r($_SESSION['cart'], true) : 'Empty'));

// Initialize database and auth
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
} catch (Exception $e) {
    error_log("Initialization error in account/orders.php: " . $e->getMessage());
    http_response_code(500);
    die("Server error. Please try again later.");
}

// Require authentication
if (!$auth->isLoggedIn()) {
    $_SESSION['error'] = 'Please log in to view your orders.';
    header('Location: /account/login.php');
    exit;
}

// Get user ID
$user_id = $auth->getUser()['id'];

// Fetch orders
$orders = [];
$order_items = [];
try {
    $stmt = $conn->prepare("
        SELECT id, total, status, created_at, payfast_payment_id
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Debug: Log query and results
    error_log("Orders query: SELECT id, total, status, created_at, payfast_payment_id FROM orders WHERE user_id = $user_id");
    error_log("Raw orders fetched: " . print_r($orders, true));

    // Fetch order items for each order
    foreach ($orders as $order) {
        $stmt = $conn->prepare("
            SELECT oi.quantity, oi.price, p.name, p.slug
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $order_items[$order['id']] = $items;

        // Debug: Log items
        error_log("Order items for order_id={$order['id']}: " . print_r($items, true));
    }
} catch (Exception $e) {
    error_log("Error fetching orders in account/orders.php: " . $e->getMessage());
    $_SESSION['error'] = 'Unable to fetch orders. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Order History - HomePilot</title>
    <style>
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        .orders-table th, .orders-table td {
            border: 1px solid #ddd;
            padding: 0.5rem;
            text-align: left;
        }
        .orders-table th {
            background-color: #f4f4f4;
        }
        .order-items {
            display: none;
            padding-left: 1rem;
        }
        .order-items table {
            width: 100%;
            border-collapse: collapse;
        }
        .order-items th, .order-items td {
            border: 1px solid #ddd;
            padding: 0.3rem;
        }
        .toggle-items {
            cursor: pointer;
            color: #007bff;
            text-decoration: underline;
        }
        .toggle-items:hover {
            color: #0056b3;
        }
        body.dark-theme .orders-table th {
            background-color: #333;
        }
        body.dark-theme .orders-table, body.dark-theme .order-items table {
            border-color: #444;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <main class="container">
        <h1>Order History</h1>
        <?php if (isset($_SESSION['success'])): ?>
            <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (empty($orders)): ?>
            <p>No orders found.</p>
            <a href="/products/" class="btn">Shop Now</a>
        <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['id']); ?></td>
                            <td><?php echo htmlspecialchars(date('d M Y H:i', strtotime($order['created_at']))); ?></td>
                            <td>R<?php echo number_format($order['total'], 2); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($order['status'])); ?></td>
                            <td>
                                <span class="toggle-items" data-order-id="<?php echo $order['id']; ?>">
                                    View Items
                                </span>
                            </td>
                        </tr>
                        <tr class="order-items" id="items-<?php echo $order['id']; ?>">
                            <td colspan="5">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order_items[$order['id']] as $item): ?>
                                            <tr>
                                                <td><a href="/products/?slug=<?php echo htmlspecialchars($item['slug']); ?>">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </a></td>
                                                <td>R<?php echo number_format($item['price'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                                <td>R<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggles = document.querySelectorAll('.toggle-items');
            toggles.forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const orderId = toggle.getAttribute('data-order-id');
                    const itemsRow = document.getElementById(`items-${orderId}`);
                    if (itemsRow.style.display === 'none' || !itemsRow.style.display) {
                        itemsRow.style.display = 'table-row';
                        toggle.textContent = 'Hide Items';
                    } else {
                        itemsRow.style.display = 'none';
                        toggle.textContent = 'View Items';
                    }
                });
            });
        });
    </script>
</body>
</html>