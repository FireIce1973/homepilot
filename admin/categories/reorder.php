<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

header('Content-Type: application/json');

$auth = new Auth();
$csrf = new CSRF();
$db = new Database();
$conn = $db->getConnection();

// Restrict to admins only
if (!$auth->isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Validate CSRF token
$csrf_token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
if (!$csrf->validateToken($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$items = isset($input['items']) ? $input['items'] : [];

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'No items provided']);
    exit;
}

try {
    $conn->beginTransaction();
    $stmt = $conn->prepare("UPDATE categories SET order_index = ? WHERE id = ?");
    foreach ($items as $item) {
        if (!isset($item['id']) || !isset($item['order_index'])) {
            throw new Exception('Invalid item data');
        }
        $stmt->execute([(int)$item['order_index'], (int)$item['id']]);
    }
    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollBack();
    error_log("Category reorder error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to reorder categories']);
}
exit;