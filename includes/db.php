<?php
require_once __DIR__ . '/config.php';

class Database {
    private $conn;

    public function __construct() {
        $config_path = __DIR__ . '/config.php';
        if (!file_exists($config_path)) {
            $error = "config.php not found at: $config_path";
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            throw new Exception("Configuration file missing");
        }

        if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
            $error = "Missing database configuration constants in config.php";
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            throw new Exception("Incomplete database configuration");
        }

        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $this->conn->query("SELECT 1");
            $success = "Database connection successful: host=" . DB_HOST . ", dbname=" . DB_NAME;
            error_log($success);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $success\n", FILE_APPEND);
        } catch (PDOException $e) {
            $error = "Database connection error: " . $e->getMessage() . ", DSN: $dsn";
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }

    public function createOrder($user_id, $total, $payfast_payment_id) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO orders (user_id, total, payfast_payment_id, status)
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->execute([$user_id, $total, $payfast_payment_id]);
            return [
                'success' => true,
                'order_id' => $this->conn->lastInsertId()
            ];
        } catch (PDOException $e) {
            $error = "Order creation error: " . $e->getMessage();
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function addOrderItems($order_id, $items) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($items as $item) {
                $product_stmt = $this->conn->prepare("SELECT id FROM products WHERE slug = ?");
                $product_stmt->execute([$item['slug']]);
                $product = $product_stmt->fetch();
                if (!$product) {
                    $error = "Product not found for slug: {$item['slug']}";
                    error_log($error);
                    file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
                    return [
                        'success' => false,
                        'message' => "Product not found for slug: {$item['slug']}"
                    ];
                }
                $stmt->execute([$order_id, $product['id'], $item['quantity'], $item['price']]);
            }
            return ['success' => true];
        } catch (PDOException $e) {
            $error = "Order items creation error: " . $e->getMessage();
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function updateOrderStatus($payfast_payment_id, $status) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE orders SET status = ? WHERE payfast_payment_id = ?
            ");
            $stmt->execute([$status, $payfast_payment_id]);
            return ['success' => true];
        } catch (PDOException $e) {
            $error = "Order status update error: " . $e->getMessage();
            error_log($error);
            file_put_contents('/var/www/html/payfast_itn.log', date('Y-m-d H:i:s') . " - $error\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>