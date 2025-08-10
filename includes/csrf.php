<?php
session_start();

class CSRF {
    private $token_expiry = 3600; // 1 hour in seconds

    // Generate a new CSRF token
    public function generateToken($user_id = null) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time() + $this->token_expiry;
        error_log("CSRF token generated: $token for user_id: " . ($user_id ?? 'null') . " at " . date('Y-m-d H:i:s'));
        return $token;
    }

    // Validate a CSRF token
    public function validateToken($token) {
        if (empty($token)) {
            error_log("CSRF validation failed: No token provided at " . date('Y-m-d H:i:s'));
            return false;
        }

        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            error_log("CSRF validation failed: No session token found at " . date('Y-m-d H:i:s'));
            return false;
        }

        if ($_SESSION['csrf_token_time'] <= time()) {
            error_log("CSRF validation failed: Token expired at " . date('Y-m-d H:i:s'));
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }

        if ($token === $_SESSION['csrf_token']) {
            error_log("CSRF token validated: $token at " . date('Y-m-d H:i:s'));
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']); // One-time use
            return true;
        }

        error_log("CSRF validation failed: Token mismatch. Submitted: $token, Session: " . $_SESSION['csrf_token'] . " at " . date('Y-m-d H:i:s'));
        return false;
    }

    // Get current CSRF token from session
    public function getToken() {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time']) || $_SESSION['csrf_token_time'] <= time()) {
            $token = $this->generateToken();
            error_log("Generated new CSRF token for session: $token at " . date('Y-m-d H:i:s'));
            return $token;
        }
        error_log("Retrieved CSRF token from session: " . $_SESSION['csrf_token'] . " at " . date('Y-m-d H:i:s'));
        return $_SESSION['csrf_token'];
    }
}
?>