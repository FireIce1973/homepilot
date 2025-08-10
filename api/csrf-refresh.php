<?php
header('Content-Type: application/json');
session_start();
require_once '../includes/csrf.php';
require_once '../includes/auth.php';

$auth = new Auth();
$csrf = new CSRF();
$user_id = $auth->isLoggedIn() ? $auth->getUser()['id'] : null;

$token = $csrf->generateToken($user_id);
if ($token) {
    error_log("API CSRF token generated: $token for user_id: " . ($user_id ?? 'null') . " at " . date('Y-m-d H:i:s'));
    echo json_encode(['success' => true, 'csrf_token' => $token]);
} else {
    http_response_code(500);
    error_log("API CSRF token generation failed at " . date('Y-m-d H:i:s'));
    echo json_encode(['success' => false, 'message' => 'Failed to generate CSRF token.']);
}
?>