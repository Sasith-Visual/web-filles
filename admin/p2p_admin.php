<?php
// p2p_admin.php
session_start();

// Check admin login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Database connection
require_once 'aconfig.php';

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
    die("Database connection failed: " . $e->getMessage());
}

// Handle transaction processing if POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['action'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action'];
    
    if (in_array($action, ['approve', 'reject'])) {
        try {
            $db->beginTransaction();
            
            // Get transaction details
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
            $adminId = $_SESSION['admin_id'] ?? 1; // Default to admin ID 1 if not set
            
            // Update transaction status
            $stmt = $db->prepare("UPDATE p2p_requests SET 
                status = ?, 
                admin_id = ?, 
                processed_at = NOW() 
                WHERE id = ?");
            $stmt->execute([$newStatus, $adminId, $id]);
            
            // If approved, credit recipient balance
            if ($action === 'approve') {
                $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$transaction['amount'], $transaction['recipient_id']]);
                
                // Add notification for recipient
                $stmt = $db->prepare("SELECT full_name FROM users WHERE id = ?");
                $stmt->execute([$transaction['sender_id']]);
                $sender = $stmt->fetch();
                
                $message = "You received LKR " . number_format($transaction['amount'], 2) . 
                           " from " . ($sender['full_name'] ?? 'Unknown');
                
                $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) 
                                    VALUES (?, 'p2p_received', ?, 0)");
                $stmt->execute([$transaction['recipient_id'], $message]);
            }
            
            // If rejected, return money to sender
            if ($action === 'reject') {
                $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$transaction['amount'], $transaction['sender_id']]);
                
                // Add notification for sender
                $message = "Your P2P transfer of LKR " . number_format($transaction['amount'], 2) . 
                           " was rejected by admin";
                
                $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) 
                                    VALUES (?, 'p2p_rejected', ?, 0)");
                $stmt->execute([$transaction['sender_id'], $message]);
            }
            
            $db->commit();
            
            $_SESSION['admin_message'] = "Transaction #$id has been $newStatus successfully!";
            header("Location: p2p_admin.php");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['admin_message'] = "Error: " . $e->getMessage();
            header("Location: p2p_admin.php");
            exit;
        }
    }
}

// Get P2P statistics
$stmt = $db->query("SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_requests,
    COALESCE(SUM(amount), 0) as total_amount
    FROM p2p_requests");
$stats = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>P2P Transactions - Admin Panel</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 20px auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        h1, h2 {
            color: #4a5568;
            margin-top: 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }
        
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .stat-box h3 {
            margin: 0 0 10px 0;
            color: #4a5568;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
        }
        
        .transactions-table {
            margin-top: 30px;
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .transactions-table th,
        .transactions-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .transactions-table th {
            background: #4a5568;
            color: white;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .transactions-table tr:hover {
            background: #f7fafc;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending {
            background: #fed7d7;
            color: #c53030;
        }
        
        .status-approved {
            background: #c6f6d5;
            color: #276749;
        }
        
        .status-rejected {
            background: #fed7d7;
            color: #c53030;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-approve {
            background: #48bb78;
            color: white;
        }
        
        .btn-approve:hover {
            background: #38a169;
            transform: translateY(-1px);
        }
        
        .btn-reject {
            background: #f56565;
            color: white;
        }
        
        .btn-reject:hover {
            background: #e53e3e;
            transform: translateY(-1px);
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideIn 0.3s ease-out;
        }
        
        .message.success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 4px solid #48bb78;
        }
        
        .message.error {
            background: #fed7d7;
            color: #742a2a;
            border-left: 4px solid #f56565;
        }
        
        .message .close-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .message .close-btn:hover {
            opacity: 1;
            background: rgba(0,0,0,0.1);
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: #a0aec0;
            font-style: italic;
            background: #f7fafc;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .admin-info {
            font-size: 14px;
            color: #4a5568;
            background: #edf2f7;
            padding: 8px 15px;
            border-radius: 20px;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #4a5568;
            text-decoration: none;
            padding: 10px 20px;
            background: #edf2f7;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin-top: 20px;
        }
        
        .back-link:hover {
            background: #4a5568;
            color: white;
            transform: translateX(-3px);
        }
        
        .refresh-btn {
            background: #4299e1;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            margin-left: 10px;
        }
        
        .refresh-btn:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }
        
        .amount-cell {
            font-weight: 600;
            color: #2d3748;
        }
        
        .user-info-cell small {
            display: block;
            color: #718096;
            font-size: 12px;
            margin-top: 3px;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #4299e1;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .search-box {
            margin: 20px 0;
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #4299e1;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .filter-btn {
            padding: 8px 16px;
            background: #edf2f7;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            color: #4a5568;
            transition: all 0.2s ease;
        }
        
        .filter-btn.active {
            background: #4299e1;
            color: white;
            border-color: #4299e1;
        }
        
        .filter-btn:hover {
            border-color: #4299e1;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Admin Header -->
        <div class="admin-header">
            <div>
                <h1>📊 P2P Transactions Monitor</h1>
                <div class="admin-info">
                    Admin: <?php echo $_SESSION['admin_username'] ?? 'Admin'; ?> 
                    | ID: <?php echo $_SESSION['admin_id'] ?? 'N/A'; ?>
                </div>
            </div>
            <button class="refresh-btn" onclick="location.reload()">
                🔄 Refresh
            </button>
        </div>
        
        <!-- Messages -->
        <?php if (isset($_SESSION['admin_message'])): ?>
            <div class="message <?php echo strpos($_SESSION['admin_message'], 'Error') === false ? 'success' : 'error'; ?>">
                <span><?php echo $_SESSION['admin_message']; ?></span>
                <button class="close-btn" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['admin_message']); ?>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-box">
                <h3>Total Requests</h3>
                <div class="stat-value"><?php echo $stats['total_requests']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Pending</h3>
                <div class="stat-value" style="color: #f56565;"><?php echo $stats['pending_requests']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Approved</h3>
                <div class="stat-value" style="color: #48bb78;"><?php echo $stats['approved_requests']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Rejected</h3>
                <div class="stat-value" style="color: #f56565;"><?php echo $stats['rejected_requests']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Total Amount</h3>
                <div class="stat-value" style="color: #4299e1;">LKR <?php echo number_format($stats['total_amount'], 2); ?></div>
            </div>
        </div>
        
        <!-- Filter Buttons -->
        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filterTransactions('all')">All Transactions</button>
            <button class="filter-btn" onclick="filterTransactions('pending')">Pending Only</button>
            <button class="filter-btn" onclick="filterTransactions('approved')">Approved Only</button>
            <button class="filter-btn" onclick="filterTransactions('rejected')">Rejected Only</button>
        </div>
        
        <!-- Search Box -->
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search by ID, Sender, Recipient, or Referral Code..." onkeyup="searchTable()">
        </div>
        
        <!-- Transactions Table -->
        <h2>Recent Transactions</h2>
        <?php
        // Get recent transactions with user details - Fixed query without admins table
        $stmt = $db->query("
            SELECT 
                pr.*,
                s.full_name as sender_name,
                s.username as sender_username,
                s.referral_code as sender_referral,
                r.full_name as recipient_name,
                r.username as recipient_username,
                r.referral_code as recipient_referral
            FROM p2p_requests pr
            LEFT JOIN users s ON pr.sender_id = s.id
            LEFT JOIN users r ON pr.recipient_id = r.id
            ORDER BY pr.created_at DESC
            LIMIT 100
        ");
        $transactions = $stmt->fetchAll();
        
        if (empty($transactions)): ?>
            <div class="no-data">
                <h3>📭 No P2P Transactions Found</h3>
                <p>There are no P2P transactions in the system yet.</p>
            </div>
        <?php else: ?>
            <table class="transactions-table" id="transactionsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date & Time</th>
                        <th>Sender</th>
                        <th>Recipient</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Processed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): 
                        $statusClass = 'status-' . $tx['status'];
                        $statusText = ucfirst($tx['status']);
                        $adminText = $tx['admin_id'] ? 'Admin #' . $tx['admin_id'] : ($tx['status'] === 'pending' ? 'Waiting...' : 'System');
                    ?>
                    <tr class="transaction-row" data-status="<?php echo $tx['status']; ?>">
                        <td>#<?php echo $tx['id']; ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($tx['created_at'])); ?></td>
                        <td class="user-info-cell">
                            <strong><?php echo htmlspecialchars($tx['sender_name']); ?></strong>
                            <small>@<?php echo $tx['sender_username']; ?> | <?php echo $tx['sender_referral']; ?></small>
                        </td>
                        <td class="user-info-cell">
                            <?php if ($tx['recipient_name']): ?>
                                <strong><?php echo htmlspecialchars($tx['recipient_name']); ?></strong>
                                <small>@<?php echo $tx['recipient_username']; ?> | <?php echo $tx['recipient_referral']; ?></small>
                            <?php else: ?>
                                <em>User not found</em><br>
                                <small>Referral: <?php echo $tx['recipient_referral']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="amount-cell">LKR <?php echo number_format($tx['amount'], 2); ?></td>
                        <td>
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </td>
                        <td>
                            <?php echo $adminText; ?>
                            <?php if ($tx['processed_at']): ?>
                                <br><small><?php echo date('Y-m-d H:i', strtotime($tx['processed_at'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="action-buttons">
                            <?php if ($tx['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirmAction(this, <?php echo $tx['id']; ?>, 'approve')">
                                    <input type="hidden" name="id" value="<?php echo $tx['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-approve">✅ Approve</button>
                                </form>
                                <form method="POST" style="display: inline;" onsubmit="return confirmAction(this, <?php echo $tx['id']; ?>, 'reject')">
                                    <input type="hidden" name="id" value="<?php echo $tx['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-reject">❌ Reject</button>
                                </form>
                            <?php else: ?>
                                <span style="color: #a0aec0; font-size: 12px;">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <!-- Back Link -->
        <a href="admin.php" class="back-link">
            ← Back to Admin Dashboard
        </a>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>
    
    <script>
    // Filter transactions
    function filterTransactions(status) {
        const rows = document.querySelectorAll('.transaction-row');
        const buttons = document.querySelectorAll('.filter-btn');
        
        // Update active button
        buttons.forEach(btn => {
            btn.classList.remove('active');
            if (btn.textContent.toLowerCase().includes(status)) {
                btn.classList.add('active');
            }
        });
        
        // Filter rows
        rows.forEach(row => {
            if (status === 'all' || row.dataset.status === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // Search table
    function searchTable() {
        const input = document.getElementById('searchInput');
        const filter = input.value.toLowerCase();
        const rows = document.querySelectorAll('.transaction-row');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }
    
    // Confirm action
    function confirmAction(form, id, action) {
        const message = action === 'approve' 
            ? `Are you sure you want to APPROVE transaction #${id}?\n\nThis will credit the recipient's account.`
            : `Are you sure you want to REJECT transaction #${id}?\n\nThis will return the money to the sender.`;
        
        if (!confirm(message)) {
            return false;
        }
        
        // Show loading overlay
        document.getElementById('loadingOverlay').style.display = 'flex';
        
        // Disable all buttons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.disabled = true;
        });
        
        return true;
    }
    
    // Auto-refresh every 30 seconds
    let refreshInterval = setInterval(() => {
        // Only auto-refresh if user is not interacting with forms
        if (!document.querySelector('form:hover')) {
            location.reload();
        }
    }, 30000);
    
    // Clear interval when page becomes inactive
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            clearInterval(refreshInterval);
        } else {
            refreshInterval = setInterval(() => {
                location.reload();
            }, 30000);
        }
    });
    
    // Display any URL messages
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('message')) {
        alert(urlParams.get('message'));
        // Remove message from URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    
    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        // Add tooltip to status badges
        document.querySelectorAll('.status-badge').forEach(badge => {
            badge.title = 'Click to filter by ' + badge.textContent.toLowerCase() + ' transactions';
            badge.style.cursor = 'pointer';
            badge.addEventListener('click', function() {
                filterTransactions(this.textContent.toLowerCase());
            });
        });
    });
    </script>
</body>
</html>