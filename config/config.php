<?php
// Database configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'e_pharmacy';
    private $username = 'root'; // Change as needed
    private $password = ''; // XAMPP default empty password
    private $conn;

    public function connect() {
        $this->conn = null;
        
        try {
            // Try with empty password first (XAMPP default)
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            // If empty password fails, try with 'root' password
            try {
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                    $this->username,
                    'root'
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch(PDOException $e2) {
                // If both fail, try without database name to create it
                try {
                    $this->conn = new PDO(
                        "mysql:host=" . $this->host,
                        $this->username,
                        ''
                    );
                    $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    // Create database if it doesn't exist
                    $this->conn->exec("CREATE DATABASE IF NOT EXISTS " . $this->db_name);
                    $this->conn->exec("USE " . $this->db_name);
                    
                } catch(PDOException $e3) {
                    echo "Connection Error: " . $e3->getMessage();
                    return null;
                }
            }
        }
        
        return $this->conn;
    }
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Base URL configuration
define('BASE_URL', 'http://localhost/st/');

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

// Set timezone
date_default_timezone_set('America/New_York');
?>
