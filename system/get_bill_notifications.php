
<?php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check for bill payment notifications
$query = "SELECT * FROM notifications WHERE user_id = ? AND type IN ('bill_payment_approved', 'bill_payment_rejected') AND is_read = 0 ORDER BY created_at DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$has_approved = false;
$has_rejected = false;
$latest_notification = null;

if ($result->num_rows > 0) {
    $notification = $result->fetch_assoc();
    $latest_notification = $notification;
    
    if ($notification['type'] === 'bill_payment_approved') {
        $has_approved = true;
    } elseif ($notification['type'] === 'bill_payment_rejected') {
        $has_rejected = true;
    }
    
    // Mark as read
    $update_query = "UPDATE notifications SET is_read = 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bind_param("i", $notification['id']);
    $update_stmt->execute();
}

echo json_encode([
    'success' => true,
    'has_approved' => $has_approved,
    'has_rejected' => $has_rejected,
    'notification' => $latest_notification
]);
?>
