<?php
session_start();
require_once '../includes/config.php';

if (isset($_SESSION['admin_logged_in'])) {
    // Log the logout activity  
    $log_stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) VALUES (?, ?, 'logout', 'Admin logged out', ?, ?)");
    $log_stmt->bind_param('isss', $_SESSION['admin_id'], $_SESSION['admin_username'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']);
    $log_stmt->execute();
}

// Destroy all session data
session_destroy();

// Redirect to login page
header("Location: admin_login.php");
exit();
?>