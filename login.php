<?php
require_once 'config/config.php';

// Check if user is already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        try {
            $database = new Database();
            $db = $database->connect();
            
            $query = "SELECT user_id, username, password, first_name, last_name, email, is_active 
                     FROM users 
                     WHERE username = :username OR email = :username";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                if ($user['is_active']) {
                    // Create session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    
                    // Create session record in database
                    $session_id = session_id();
                    $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
                    
                    $sessionQuery = "INSERT INTO user_sessions (session_id, user_id, expires_at) 
                                   VALUES (:session_id, :user_id, :expires_at)
                                   ON DUPLICATE KEY UPDATE expires_at = :expires_at";
                    $sessionStmt = $db->prepare($sessionQuery);
                    $sessionStmt->bindParam(':session_id', $session_id);
                    $sessionStmt->bindParam(':user_id', $user['user_id']);
                    $sessionStmt->bindParam(':expires_at', $expires_at);
                    $sessionStmt->execute();
                    
                    // Redirect to intended page or home
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                    header('Location: ' . $redirect);
                    exit();
                } else {
                    $error = 'Your account has been deactivated. Please contact support.';
                }
            } else {
                $error = 'Invalid username/email or password';
            }
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Pharmacy</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                    <img src="images/logo.svg" alt="E-Pharmacy Logo" class="logo">
                    <span>E-Pharmacy</span>
                </a>
            </div>
            
            <nav class="nav-menu">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php">Products</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
            
            <div class="auth-buttons">
                <a href="register.php" class="btn btn-outline">Register</a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main style="min-height: 70vh; display: flex; align-items: center; padding: 2rem 0;">
        <div class="container">
            <div class="form-container" style="max-width: 400px;">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <i class="fas fa-user-circle" style="font-size: 4rem; color: #3498db; margin-bottom: 1rem;"></i>
                    <h1>Welcome Back</h1>
                    <p style="color: #666;">Please sign in to your account</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" data-validate>
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i>
                            Username or Email
                        </label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               required 
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               placeholder="Enter your username or email">
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Password
                        </label>
                        <div style="position: relative;">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   placeholder="Enter your password">
                            <button type="button" 
                                    class="password-toggle" 
                                    onclick="togglePassword('password')"
                                    style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #666; cursor: pointer;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; cursor: pointer;">
                            <input type="checkbox" name="remember_me" style="width: auto;">
                            Remember me
                        </label>
                        <a href="forgot_password.php" style="color: #3498db; text-decoration: none; font-size: 0.9rem;">
                            Forgot password?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 1rem;">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>

                <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                    <p style="color: #666; margin-bottom: 1rem;">Don't have an account?</p>
                    <a href="register.php" class="btn btn-outline" style="width: 100%;">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </a>
                </div>

                <!-- Demo Credentials -->
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-top: 2rem; font-size: 0.9rem;">
                    <h4 style="color: #2c3e50; margin-bottom: 0.5rem;">Demo Credentials:</h4>
                    <p style="margin: 0.25rem 0; color: #666;">
                        <strong>Username:</strong> john_doe<br>
                        <strong>Password:</strong> password123
                    </p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 E-Pharmacy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="../js/script.js"></script>
    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Auto-fill demo credentials
        document.addEventListener('DOMContentLoaded', function() {
            const demoCredentials = document.querySelector('[style*="background: #f8f9fa"]');
            if (demoCredentials) {
                demoCredentials.addEventListener('click', function() {
                    document.getElementById('username').value = 'john_doe';
                    document.getElementById('password').value = 'password123';
                });
                demoCredentials.style.cursor = 'pointer';
                demoCredentials.title = 'Click to auto-fill demo credentials';
            }
        });
    </script>
</body>
</html>
