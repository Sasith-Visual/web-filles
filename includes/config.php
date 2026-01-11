<?php
// config.php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'macinter_macinternal_db';

// Enable error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // MySQLi connection (current)
    $db = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $db->set_charset("utf8");
    
    // Alias for compatibility
    $conn = $db;
    
    // Optional: PDO connection for future use
    // $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    // $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (Exception $e) {
    error_log("MySQL Connection Error: " . $e->getMessage());
    die("Database connection error. Please contact administrator.");
}

$conn->set_charset("utf8mb4");
$conn->query("SET NAMES 'utf8mb4'");
$conn->query("SET CHARACTER SET utf8mb4");
$conn->query("SET SESSION collation_connection = 'utf8mb4_unicode_ci'");
?>