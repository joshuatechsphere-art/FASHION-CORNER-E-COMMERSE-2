<?php
/**
 * Database Configuration
 * Update these values to match your MySQL setup
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clothes_store');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
try {
    $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Site settings
define('SITE_NAME', 'StyleHub');
define('SITE_URL', 'http://localhost');
define('UPLOAD_DIR', 'uploads/');

// Helper function to get current user
function getCurrentUser() {
    global $conn;
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    return null;
}

// Helper function to get cart count
function getCartCount() {
    global $conn;
    $session_id = session_id();
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Helper function to format price
function formatPrice($price) {
    return '$' . number_format($price, 2);
}
?>
