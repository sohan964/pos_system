<?php
// Database configuration for POS System
class Database {
    private $host = 'localhost';
    private $db_name = 'pos_system';
    private $username = 'root';
    private $password = '';
    private $conn;

    // Get database connection
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO('mysql:host=' . $this->host . ';dbname=' . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}

// Helper function for BDT currency formatting
function formatBDT($amount) {
    return '৳' . number_format($amount, 2);
}

// Helper function to generate invoice number
function generateInvoiceNo() {
    return 'INV-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Helper function for date formatting
function formatDate($date) {
    return date('d M Y h:i A', strtotime($date));
}

// Helper function for input sanitization
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Get current admin info
function getCurrentAdmin() {
    if (isLoggedIn()) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM admins WHERE id = :id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $_SESSION['admin_id']);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}

// Initialize session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>