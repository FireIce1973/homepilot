<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

$auth = new Auth();
$csrf = new CSRF();
$login_message = '';
$register_message = '';

// Generate CSRF token for forms
$csrf_token = $csrf->getToken();
if (!$csrf_token) {
    $login_message = 'Failed to generate CSRF token. Please refresh the page.';
    $register_message = 'Failed to generate CSRF token. Please refresh the page.';
    error_log("Failed to generate CSRF token for form at " . date('Y-m-d H:i:s'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token_post = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    error_log("Submitted CSRF token: $csrf_token_post at " . date('Y-m-d H:i:s'));
    
    if (!$csrf->validateToken($csrf_token_post)) {
        $login_message = 'Invalid or expired CSRF token. Please refresh the page.';
        $register_message = 'Invalid or expired CSRF token. Please refresh the page.';
    } else {
        if (isset($_POST['login'])) {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'] ?? '';
            $result = $auth->login($email, $password);
            $login_message = $result['message'];
            if ($result['success']) {
                $csrf->generateToken($auth->getUser()['id']); // Generate new token for logged-in user
                header('Location: /');
                exit;
            }
        } elseif (isset($_POST['register'])) {
            $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'] ?? '';
            $result = $auth->register($username, $email, $password);
            $register_message = $result['message'];
            if ($result['success']) {
                $login_message = 'Registration successful. Please log in.';
            }
        }
    }
    // Generate new token after form submission
    $csrf_token = $csrf->getToken();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>Login or Register - HomePilot</title>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <div class="auth-container">
            <div class="auth-form">
                <h2>Login</h2>
                <?php if ($login_message): ?>
                    <p class="<?php echo strpos($login_message, 'successful') !== false ? 'success' : 'error'; ?>">
                        <?php echo htmlspecialchars($login_message); ?>
                    </p>
                <?php endif; ?>
                <form method="POST" id="login-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <div class="form-group">
                        <label for="login-email">Email:</label>
                        <input type="email" id="login-email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="login-password">Password:</label>
                        <input type="password" id="login-password" name="password" required>
                    </div>
                    <button type="submit" name="login" class="btn">Login</button>
                </form>
            </div>
            <div class="auth-form">
                <h2>Register</h2>
                <?php if ($register_message): ?>
                    <p class="<?php echo strpos($register_message, 'successful') !== false ? 'success' : 'error'; ?>">
                        <?php echo htmlspecialchars($register_message); ?>
                    </p>
                <?php endif; ?>
                <form method="POST" id="register-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <div class="form-group">
                        <label for="register-username">Username:</label>
                        <input type="text" id="register-username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="register-email">Email:</label>
                        <input type="email" id="register-email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="register-password">Password:</label>
                        <input type="password" id="register-password" name="password" required>
                    </div>
                    <button type="submit" name="register" class="btn">Register</button>
                </form>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="/assets/js/main.js"></script>
</body>
</html>