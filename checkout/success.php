<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Debug: Log session state
error_log("checkout/success.php started: SID=" . session_id() . ", User_id=" . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . ", GET=" . print_r($_GET, true));
file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Success GET: " . print_r($_GET, true) . "\n", FILE_APPEND);

// Initialize database and auth
try {
    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth();
} catch (Exception $e) {
    error_log("Initialization error in checkout/success.php: " . $e->getMessage());
    file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Success DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
    unset($_SESSION['cart']);
    session_write_close();
    $_SESSION['error'] = 'Database error: ' . htmlspecialchars($e->getMessage()) . '. Please try again or contact support.';
    header('Location: /account/orders.php');
    exit;
}

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    unset($_SESSION['cart']);
    session_write_close();
    $_SESSION['error'] = 'Please log in to view your order.';
    header('Location: /account/login.php');
    exit;
}

$user_id = $auth->getUser()['id'];
$m_payment_id = $_GET['m_payment_id'] ?? null;

if (!$m_payment_id) {
    error_log("Missing m_payment_id in checkout/success.php");
    file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Missing m_payment_id\n", FILE_APPEND);
    unset($_SESSION['cart']);
    session_write_close();
    $_SESSION['error'] = 'Payment processed, but no payment ID received. Please contact support.';
    header('Location: /account/orders.php');
    exit;
}

// Wait for ITN to process (max 15 seconds)
$max_attempts = 15;
$attempt = 0;
while ($attempt < $max_attempts) {
    try {
        $stmt = $conn->prepare("SELECT id FROM orders WHERE user_id = ? AND payfast_payment_id = ? AND status = 'completed'");
        $stmt->execute([$user_id, $m_payment_id]);
        if ($stmt->fetch()) {
            unset($_SESSION['cart']);
            session_write_close();
            error_log("Order found: m_payment_id=$m_payment_id, Cart cleared");
            file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Order found: m_payment_id=$m_payment_id, Cart cleared\n", FILE_APPEND);
            $_SESSION['success'] = 'Payment successful. Your order has been processed.';
            header('Location: /account/orders.php');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Error checking order in checkout/success.php: " . $e->getMessage());
        file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Success order check error: " . $e->getMessage() . "\n", FILE_APPEND);
    }
    $attempt++;
    sleep(1);
}

unset($_SESSION['cart']);
session_write_close();
error_log("Order not found after $max_attempts attempts: m_payment_id=$m_payment_id");
file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - Order not found after $max_attempts attempts: m_payment_id=$m_payment_id\n", FILE_APPEND);
$_SESSION['error'] = 'Payment processed, but order not found. Please contact support with Payment ID: ' . htmlspecialchars($m_payment_id);
header('Location: /account/orders.php');
exit;
?>