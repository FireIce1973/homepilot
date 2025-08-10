<?php
session_start();
require_once __DIR__ . '/db.php';

class Auth {
    private $db;
    private $conn;

    public function __construct() {
        try {
            $this->db = new Database();
            $this->conn = $this->db->getConnection();
        } catch (Exception $e) {
            error_log("Auth initialization error: " . $e->getMessage());
            throw $e;
        }
    }

    public function register($username, $email, $password) {
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters.'];
        }

        try {
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username or email already exists.'];
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, 0)");
            $stmt->execute([$username, $email, $hashed_password]);

            error_log("Registration successful: username=$username, email=$email");
            return ['success' => true, 'message' => 'Registration successful. Please log in.'];
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }

    public function login($email, $password) {
        try {
            $stmt = $this->conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                error_log("Login successful: user_id={$user['id']}, email=$email");
                return ['success' => true, 'message' => 'Login successful.'];
            }

            error_log("Login failed: email=$email");
            return ['success' => false, 'message' => 'Invalid email or password.'];
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }

    public function isLoggedIn() {
        $loggedIn = isset($_SESSION['user_id']);
        error_log("isLoggedIn check: " . ($loggedIn ? "Yes, user_id={$_SESSION['user_id']}" : "No"));
        return $loggedIn;
    }

    public function getUser() {
        if (!$this->isLoggedIn()) {
            error_log("getUser: Not logged in");
            return null;
        }
        try {
            $stmt = $this->conn->prepare("SELECT id, username, email, first_name, is_admin FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            error_log("getUser: " . ($user ? print_r($user, true) : "No user found for id={$_SESSION['user_id']}"));
            return $user;
        } catch (PDOException $e) {
            error_log("getUser error: " . $e->getMessage());
            return null;
        }
    }

    public function isAdmin() {
        if (!$this->isLoggedIn()) {
            error_log("isAdmin: Not logged in");
            return false;
        }
        try {
            $stmt = $this->conn->prepare("SELECT is_admin FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $isAdmin = $result && $result['is_admin'] == 1;
            error_log("isAdmin check: user_id={$_SESSION['user_id']}, is_admin=" . ($isAdmin ? "Yes" : "No"));
            return $isAdmin;
        } catch (PDOException $e) {
            error_log("isAdmin error: " . $e->getMessage());
            return false;
        }
    }

    public function logout() {
        error_log("Logout: user_id=" . ($_SESSION['user_id'] ?? 'Not set'));
        session_destroy();
        unset($_SESSION['user_id']);
    }
}
?>