<?php
// process_p2p.php
require_once __DIR__ . '/../includes/config.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Database connection
require_once __DIR__ . '/aconfig.php';
try {
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? $_POST['id'] ?? 0;
$action = $input['action'] ?? $_POST['action'] ?? '';

error_log("Processing P2P: ID=$id, Action=$action, Admin ID=" . ($_SESSION['admin_id'] ?? 'not set'));

if (!$id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters']);
    exit;
}

try {
    $db->beginTransaction();
    
    // Get transaction details with FOR UPDATE
    $stmt = $db->prepare("SELECT * FROM p2p_requests WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $transaction = $stmt->fetch();
    
    if (!$transaction) {
        throw new Exception('Transaction not found');
    }
    
    if ($transaction['status'] !== 'pending') {
        throw new Exception('Transaction already processed');
    }
    
    $newStatus = $action === 'approve' ? 'approved' : 'rejected';
    $adminId = $_SESSION['admin_id'] ?? 0;
    
    // Update transaction status
    $stmt = $db->prepare("UPDATE p2p_requests SET 
        status = :status, 
        admin_id = :admin_id, 
        processed_at = NOW() 
        WHERE id = :id");
    $stmt->execute([
        ':status' => $newStatus,
        ':admin_id' => $adminId,
        ':id' => $id
    ]);
    
    // If approved, credit recipient balance
    if ($action === 'approve') {
        $stmt = $db->prepare("UPDATE users SET balance = balance + :amount WHERE id = :recipient_id");
        $stmt->execute([
            ':amount' => $transaction['amount'],
            ':recipient_id' => $transaction['recipient_id']
        ]);
        
        // Add notification for recipient
        $stmt = $db->prepare("SELECT full_name FROM users WHERE id = :sender_id");
        $stmt->execute([':sender_id' => $transaction['sender_id']]);
        $sender = $stmt->fetch();
        
        $message = "You received LKR " . number_format($transaction['amount'], 2) . 
                   " from " . ($sender['full_name'] ?? 'Unknown');
        
        $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) 
                             VALUES (:user_id, 'p2p_received', :message, 0)");
        $stmt->execute([
            ':user_id' => $transaction['recipient_id'],
            ':message' => $message
        ]);
    }
    
    // If rejected, return money to sender
    if ($action === 'reject') {
        $stmt = $db->prepare("UPDATE users SET balance = balance + :amount WHERE id = :sender_id");
        $stmt->execute([
            ':amount' => $transaction['amount'],
            ':sender_id' => $transaction['sender_id']
        ]);
        
        // Add notification for sender
        $message = "Your P2P transfer of LKR " . number_format($transaction['amount'], 2) . 
                   " was rejected by admin";
        
        $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) 
                             VALUES (:user_id, 'p2p_rejected', :message, 0)");
        $stmt->execute([
            ':user_id' => $transaction['sender_id'],
            ':message' => $message
        ]);
    }
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => 'Transaction ' . $newStatus . ' successfully']);
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}