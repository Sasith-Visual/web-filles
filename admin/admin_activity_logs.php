<?php
// admin/admin_activity_logs.php
session_start();
require_once '../includes/config.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// Log this page view - FIXED
$action_type = 'page_view';
$description = 'Viewed activity logs and transactions';
$log_stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
$log_stmt->bind_param('isssss', $admin_id, $admin_username, $action_type, $description, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']);
$log_stmt->execute();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'clear_logs') {
        $db->query("TRUNCATE TABLE admin_activity_logs");
        
        // Log the action - FIXED
        $action_type = 'system';
        $description = 'Cleared all activity logs';
        $log_stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
        $log_stmt->bind_param('isssss', $admin_id, $admin_username, $action_type, $description, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']);
        $log_stmt->execute();
        
        $_SESSION['success_msg'] = "All activity logs cleared successfully";
    }
    
    if ($action === 'delete_transactions') {
        $type = $_POST['type'] ?? 'all';
        
        switch($type) {
            case 'mobile':
                $db->query("TRUNCATE TABLE transactions");
                $description = "Deleted all mobile transactions";
                break;
            case 'p2p':
                $db->query("TRUNCATE TABLE p2p_requests");
                $description = "Deleted all P2P transactions";
                break;
            case 'bills':
                $db->query("TRUNCATE TABLE bill_payments");
                $description = "Deleted all bill payments";
                break;
            case 'welfare':
                $db->query("TRUNCATE TABLE welfare_orders");
                $db->query("TRUNCATE TABLE welfare_order_items");
                $description = "Deleted all welfare orders";
                break;
            case 'bank':
                $db->query("TRUNCATE TABLE bank_deposits");
                $description = "Deleted all bank deposits";
                break;
            case 'all':
                $db->query("TRUNCATE TABLE transactions");
                $db->query("TRUNCATE TABLE p2p_requests");
                $db->query("TRUNCATE TABLE bill_payments");
                $db->query("TRUNCATE TABLE welfare_orders");
                $db->query("TRUNCATE TABLE welfare_order_items");
                $db->query("TRUNCATE TABLE bank_deposits");
                $description = "Deleted all transaction history";
                break;
        }
        
        // Log the action - FIXED
        $action_type = 'system';
        $log_stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
        $log_stmt->bind_param('isssss', $admin_id, $admin_username, $action_type, $description, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']);
        $log_stmt->execute();
        
        $_SESSION['success_msg'] = ucfirst($type) . " transactions deleted successfully";
    }
    
    header("Location: admin_activity_logs.php");
    exit();
}

// Get statistics
$stats = [];
$stats['total_logs'] = $db->query("SELECT COUNT(*) as count FROM admin_activity_logs")->fetch_assoc()['count'];
$stats['mobile_tx'] = $db->query("SELECT COUNT(*) as count FROM transactions")->fetch_assoc()['count'];
$stats['p2p_tx'] = $db->query("SELECT COUNT(*) as count FROM p2p_requests")->fetch_assoc()['count'];
$stats['bill_tx'] = $db->query("SELECT COUNT(*) as count FROM bill_payments")->fetch_assoc()['count'];
$stats['welfare_tx'] = $db->query("SELECT COUNT(*) as count FROM welfare_orders")->fetch_assoc()['count'];
$stats['bank_tx'] = $db->query("SELECT COUNT(*) as count FROM bank_deposits")->fetch_assoc()['count'];

// Get recent activity logs
$logs = $db->query("SELECT * FROM admin_activity_logs ORDER BY created_at DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Activity Logs</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <style>
        :root {
            --primary: #4361ee;
            --success: #1aab2a;
            --danger: #d9534f;
            --warning: #f0ad4e;
            --info: #17a2b8;
            --dark: #343a40;
            --light: #f8f9fa;
        }
        
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card.mobile { border-left-color: var(--info); }
        .stat-card.p2p { border-left-color: var(--success); }
        .stat-card.bills { border-left-color: var(--warning); }
        .stat-card.welfare { border-left-color: var(--danger); }
        .stat-card.bank { border-left-color: #6f42c1; }
        .stat-card.logs { border-left-color: #fd7e14; }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: var(--dark);
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            background: var(--light);
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .table th {
            background: var(--light);
            font-weight: 600;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary { background: var(--primary); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: white; }
        .btn-success { background: var(--success); color: white; }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .action-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 600;
        }
        
        .badge-success { background: var(--success); color: white; }
        .badge-danger { background: var(--danger); color: white; }
        .badge-warning { background: var(--warning); color: white; }
        .badge-info { background: var(--info); color: white; }
        .badge-primary { background: var(--primary); color: white; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Admin Activity Logs & Transactions</h1>
            <a href="admin.php" class="btn btn-primary">Back to Admin</a>
        </div>

        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card logs">
                <div class="stat-number"><?php echo $stats['total_logs']; ?></div>
                <div class="stat-label">Activity Logs</div>
            </div>
            <div class="stat-card mobile">
                <div class="stat-number"><?php echo $stats['mobile_tx']; ?></div>
                <div class="stat-label">Mobile Transactions</div>
            </div>
            <div class="stat-card p2p">
                <div class="stat-number"><?php echo $stats['p2p_tx']; ?></div>
                <div class="stat-label">P2P Transactions</div>
            </div>
            <div class="stat-card bills">
                <div class="stat-number"><?php echo $stats['bill_tx']; ?></div>
                <div class="stat-label">Bill Payments</div>
            </div>
            <div class="stat-card welfare">
                <div class="stat-number"><?php echo $stats['welfare_tx']; ?></div>
                <div class="stat-label">Welfare Orders</div>
            </div>
            <div class="stat-card bank">
                <div class="stat-number"><?php echo $stats['bank_tx']; ?></div>
                <div class="stat-label">Bank Deposits</div>
            </div>
        </div>

        <!-- Management Actions -->
        <div class="card">
            <div class="card-header">
                <h3>Management Actions</h3>
            </div>
            <div class="card-body">
                <div class="action-badges">
                    <button class="btn btn-danger" onclick="showDeleteModal('all')">Delete All Transactions</button>
                    <button class="btn btn-warning" onclick="showDeleteModal('mobile')">Delete Mobile Transactions</button>
                    <button class="btn btn-warning" onclick="showDeleteModal('p2p')">Delete P2P Transactions</button>
                    <button class="btn btn-warning" onclick="showDeleteModal('bills')">Delete Bill Payments</button>
                    <button class="btn btn-warning" onclick="showDeleteModal('welfare')">Delete Welfare Orders</button>
                    <button class="btn btn-warning" onclick="showDeleteModal('bank')">Delete Bank Deposits</button>
                    <button class="btn btn-danger" onclick="showClearLogsModal()">Clear Activity Logs</button>
                </div>
            </div>
        </div>

        <!-- Activity Logs -->
        <div class="card">
            <div class="card-header">
                <h3>Recent Activity Logs</h3>
                <div class="search-box">
                    <input type="text" id="searchLogs" placeholder="Search logs...">
                </div>
            </div>
            <div class="card-body">
                <div style="max-height: 600px; overflow-y: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Admin</th>
                                <th>Action Type</th>
                                <th>Description</th>
                                <th>IP Address</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="logsTable">
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['id']; ?></td>
                                <td><?php echo htmlspecialchars($log['admin_username']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        switch($log['action_type']) {
                                            case 'login': echo 'success';
                                            case 'logout': echo 'warning';
                                            case 'system': echo 'danger';
                                            case 'page_view': echo 'info';
                                            default: echo 'primary';
                                        }
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $log['action_type'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Transactions Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Deletion</h3>
            <p id="deleteMessage">Are you sure you want to delete these transactions? This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete_transactions">
                <input type="hidden" name="type" id="deleteType" value="">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-primary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Clear Logs Modal -->
    <div id="clearLogsModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Clear Logs</h3>
            <p>Are you sure you want to clear all activity logs? This action cannot be undone.</p>
            <form method="POST">
                <input type="hidden" name="action" value="clear_logs">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-primary" onclick="closeModal('clearLogsModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Clear Logs</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showDeleteModal(type) {
            const messages = {
                'all': 'ALL transactions (Mobile, P2P, Bills, Welfare, Bank)?',
                'mobile': 'all MOBILE transactions?',
                'p2p': 'all P2P transactions?', 
                'bills': 'all BILL PAYMENTS?',
                'welfare': 'all WELFARE ORDERS?',
                'bank': 'all BANK DEPOSITS?'
            };
            
            document.getElementById('deleteMessage').textContent = 
                'Are you sure you want to delete ' + messages[type];
            document.getElementById('deleteType').value = type;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function showClearLogsModal() {
            document.getElementById('clearLogsModal').style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Search functionality
        document.getElementById('searchLogs').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#logsTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>