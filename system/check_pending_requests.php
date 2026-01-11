<?php
// check_pending_requests.php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check for pending requests AND approved/rejected transactions TODAY
$sql = "
    SELECT 
        (SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'pending') as pending_count,
        (SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'approved' AND DATE(created_at) = CURDATE()) as approved_today,
        (SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'rejected' AND DATE(created_at) = CURDATE()) as rejected_today
";

$stmt = $db->prepare($sql);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check if there are any newly approved/rejected transactions TODAY
$has_pending = $res['pending_count'] > 0;
$has_approved = $res['approved_today'] > 0;
$has_rejected = $res['rejected_today'] > 0;

// Get transaction IDs for reference (only today's transactions)
$approved_ids = [];
$rejected_ids = [];

if ($has_approved) {
    $stmt = $db->prepare("SELECT id FROM transactions WHERE user_id = ? AND status = 'approved' AND DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 5");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $approved_ids[] = $row['id'];
    }
    $stmt->close();
}

if ($has_rejected) {
    $stmt = $db->prepare("SELECT id FROM transactions WHERE user_id = ? AND status = 'rejected' AND DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 5");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rejected_ids[] = $row['id'];
    }
    $stmt->close();
}

// Store checked transaction IDs in session to avoid showing multiple times
if (!isset($_SESSION['checked_transactions'])) {
    $_SESSION['checked_transactions'] = [
        'approved' => [],
        'rejected' => []
    ];
}

// Check for NEW approved transactions (not shown before)
$new_approved = array_diff($approved_ids, $_SESSION['checked_transactions']['approved']);
$new_rejected = array_diff($rejected_ids, $_SESSION['checked_transactions']['rejected']);

$has_new_approved = count($new_approved) > 0;
$has_new_rejected = count($new_rejected) > 0;

// Only update session if we actually found new transactions
if ($has_new_approved) {
    $_SESSION['checked_transactions']['approved'] = array_merge($_SESSION['checked_transactions']['approved'], $new_approved);
}

if ($has_new_rejected) {
    $_SESSION['checked_transactions']['rejected'] = array_merge($_SESSION['checked_transactions']['rejected'], $new_rejected);
}

// Return response
echo json_encode([
    'success' => true,
    'has_pending' => $has_pending,
    'has_approved' => $has_new_approved,
    'has_rejected' => $has_new_rejected,
    'pending_count' => $res['pending_count'],
    'approved_count' => count($new_approved),
    'rejected_count' => count($new_rejected),
    'last_check' => date('Y-m-d H:i:s')
]);
?>