<?php
require_once '../includes/db.php';

// Debug: Log environment
error_log("checkout/notify.php started: SID=" . session_id() . ", POST=" . print_r($_POST, true));
file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - POST: " . print_r($_POST, true) . "\n", FILE_APPEND);

// Initialize database
try {
    $db = new Database();
    $conn = $db->getConnection();
} catch (Exception $e) {
    error_log("Initialization error in checkout/notify.php: " . $e->getMessage());
    file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    exit("Database initialization failed");
}

// PayFast ITN validation
$payfast_data = $_POST;
$required_fields = ['m_payment_id', 'pf_payment_id', 'payment_status', 'amount_gross', 'signature', 'custom_str1', 'custom_str2'];

// Check required fields
foreach ($required_fields as $field) {
    if (!isset($payfast_data[$field]) || empty($payfast_data[$field])) {
        $error_message = "Missing or empty required field: $field";
        error_log($error_message);
        file_put_contents('../payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'] ?? 'N/A', $payfast_data['pf_payment_id'] ?? 'N/A', $payfast_data['payment_status'] ?? 'N/A', $payfast_data['amount_gross'] ?? 0, $payfast_data['custom_str1'] ?? 'N/A', $payfast_data['custom_str2'] ?? 'N/A', $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        http_response_code(400);
        exit($error_message);
    }
}

// Validate PayFast signature
$payfast_signature = $payfast_data['signature'];
$signature_data = $payfast_data;
unset($signature_data['signature']);
$signature_string = http_build_query($signature_data, '', '&');
$signature_string = str_replace(['%2C', '%7E'], [',', '~'], $signature_string);
// $signature_string .= '&passphrase=' . urlencode('your_payfast_passphrase'); // Uncomment if passphrase is set
$generated_signature = md5($signature_string);
if ($payfast_signature !== $generated_signature) {
    $error_message = "Signature validation failed: received=$payfast_signature, generated=$generated_signature";
    error_log($error_message);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(400);
    exit("Invalid signature");
}
error_log("Signature validated: $payfast_signature");
file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Signature validated: $payfast_signature\n", FILE_APPEND);

// Verify payment status
if ($payfast_data['payment_status'] !== 'COMPLETE') {
    error_log("Payment not completed: status=" . $payfast_data['payment_status']);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Payment status: {$payfast_data['payment_status']}\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], "Payment not completed: {$payfast_data['payment_status']}"]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(200);
    exit("Payment status: {$payfast_data['payment_status']}");
}

// Prevent duplicate processing
try {
    $stmt = $conn->prepare("SELECT id FROM orders WHERE payfast_payment_id = ?");
    $stmt->execute([$payfast_data['m_payment_id']]);
    if ($stmt->fetch()) {
        error_log("Duplicate PayFast m_payment_id: " . $payfast_data['m_payment_id']);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Duplicate m_payment_id: {$payfast_data['m_payment_id']}\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], "Duplicate m_payment_id"]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        http_response_code(200);
        exit("Duplicate payment ID");
    }
} catch (PDOException $e) {
    $error_message = "Duplicate check error: " . $e->getMessage();
    error_log($error_message);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(500);
    exit("Duplicate check error");
}

// Get user_id and cart from PayFast custom fields
$user_id = $payfast_data['custom_str1'];
$cart = json_decode($payfast_data['custom_str2'], true);
if (!$user_id || !is_numeric($user_id) || !is_array($cart) || empty($cart)) {
    $error_message = "Invalid user_id or cart: user_id=$user_id, cart=" . print_r($cart, true);
    error_log($error_message);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(400);
    exit("Invalid user_id or cart");
}

// Validate user exists
try {
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if (!$stmt->fetch()) {
        $error_message = "User not found: user_id=$user_id";
        error_log($error_message);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        http_response_code(400);
        exit("Invalid user_id");
    }
} catch (PDOException $e) {
    $error_message = "User validation error: " . $e->getMessage();
    error_log($error_message);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(500);
    exit("User validation error");
}

// Begin transaction
try {
    $conn->beginTransaction();

    // Calculate total and prepare items
    $total = 0;
    $items = [];
    foreach ($cart as $product_id => $item) {
        if (!isset($item['slug'], $item['quantity'], $item['price']) || !is_numeric($item['quantity']) || !is_numeric($item['price']) || $item['quantity'] <= 0 || $item['price'] < 0) {
            $error_message = "Invalid cart item format: product_id=$product_id, item=" . print_r($item, true);
            error_log($error_message);
            file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
            try {
                $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
            } catch (PDOException $e) {
                error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
            }
            $conn->rollBack();
            http_response_code(400);
            exit("Invalid cart item format");
        }
        $total += $item['price'] * $item['quantity'];
        $items[] = [
            'slug' => $item['slug'],
            'quantity' => $item['quantity'],
            'price' => $item['price']
        ];
    }
    $total = number_format($total, 2, '.', '');

    // Debug: Log totals
    error_log("Cart total: $total, PayFast amount: {$payfast_data['amount_gross']}");
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Cart total: $total, PayFast amount: {$payfast_data['amount_gross']}\n", FILE_APPEND);

    // Verify total matches PayFast amount
    if (abs($total - $payfast_data['amount_gross']) > 0.01) {
        $error_message = "Amount mismatch: cart_total=$total, payfast_amount=" . $payfast_data['amount_gross'];
        error_log($error_message);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        $conn->rollBack();
        http_response_code(400);
        exit("Amount mismatch");
    }

    // Create order
    $result = $db->createOrder($user_id, $total, $payfast_data['m_payment_id']);
    if (!$result['success']) {
        $error_message = "Order creation failed: " . $result['message'];
        error_log($error_message);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        $conn->rollBack();
        http_response_code(500);
        exit("Order creation failed: " . $result['message']);
    }
    $order_id = $result['order_id'];

    // Debug: Log order
    error_log("Order created: order_id=$order_id, user_id=$user_id, total=$total, payfast_payment_id={$payfast_data['m_payment_id']}");
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Order created: order_id=$order_id, user_id=$user_id, total=$total, m_payment_id={$payfast_data['m_payment_id']}\n", FILE_APPEND);

    // Insert order items
    $result = $db->addOrderItems($order_id, $items);
    if (!$result['success']) {
        $error_message = "Order items creation failed: " . $result['message'];
        error_log($error_message);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        $conn->rollBack();
        http_response_code(500);
        exit("Order items creation failed: " . $result['message']);
    }

    // Update stock
    foreach ($cart as $product_id => $item) {
        $stmt = $conn->prepare("SELECT stock, slug FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product || $product['stock'] < $item['quantity']) {
            $error_message = "Insufficient stock: product_id=$product_id, requested={$item['quantity']}, available=" . ($product ? $product['stock'] : 'none');
            error_log($error_message);
            file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
            try {
                $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
            } catch (PDOException $e) {
                error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
            }
            $conn->rollBack();
            http_response_code(400);
            exit("Insufficient stock");
        }
        if ($product['slug'] !== $item['slug']) {
            $error_message = "Slug mismatch: product_id=$product_id, cart_slug={$item['slug']}, db_slug={$product['slug']}";
            error_log($error_message);
            file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
            try {
                $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
            } catch (PDOException $e) {
                error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
            }
            $conn->rollBack();
            http_response_code(400);
            exit("Slug mismatch");
        }
        $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $product_id]);
        error_log("Stock updated: product_id=$product_id, quantity={$item['quantity']}");
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Stock updated: product_id=$product_id, quantity={$item['quantity']}\n", FILE_APPEND);
    }

    // Update order status
    $result = $db->updateOrderStatus($payfast_data['m_payment_id'], 'completed');
    if (!$result['success']) {
        $error_message = "Order status update failed: " . $result['message'];
        error_log($error_message);
        file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
        try {
            $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
        } catch (PDOException $e) {
            error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
        }
        $conn->rollBack();
        http_response_code(500);
        exit("Order status update failed: " . $result['message']);
    }

    // Commit transaction
    $conn->commit();
    error_log("Order completed: order_id=$order_id");
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - Order completed: order_id=$order_id\n", FILE_APPEND);
    http_response_code(200);
} catch (Exception $e) {
    $conn->rollBack();
    $error_message = "Transaction error in checkout/notify.php: " . $e->getMessage();
    error_log($error_message);
    file_put_contents('/tmp/payfast_itn.log', date('Y-m-d H:i:s') . " - $error_message\n", FILE_APPEND);
    try {
        $conn->prepare("INSERT INTO payfast_itn_log (m_payment_id, pf_payment_id, payment_status, amount_gross, custom_str1, custom_str2, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$payfast_data['m_payment_id'], $payfast_data['pf_payment_id'], $payfast_data['payment_status'], $payfast_data['amount_gross'], $payfast_data['custom_str1'], $payfast_data['custom_str2'], $error_message]);
    } catch (PDOException $e) {
        error_log("Failed to log to payfast_itn_log: " . $e->getMessage());
    }
    http_response_code(500);
    exit("Transaction error: " . $e->getMessage());
}
?>