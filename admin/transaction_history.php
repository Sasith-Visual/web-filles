<?php
// transaction_history.php - Complete single page solution
session_start();

// Include database configuration
require_once 'aconfig.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("Access denied. Please login as admin.");
}

try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch(PDOException $e) {
    die("Database connection failed.");
}

// Handle search
$search_referral = $_GET['search_referral'] ?? '';
$search_type = $_GET['search_type'] ?? 'all';
$search_status = $_GET['search_status'] ?? 'all';

// Get all transactions first, then filter in PHP for referral code
$sql = "
    SELECT * FROM (
        SELECT 
            t.id, t.user_id, u.username, u.referral_code,
            t.mobile_number, t.amount, t.status, 
            t.receipt_number, t.created_at,
            'mobile_recharge' as type
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        
        UNION ALL
        
        SELECT 
            bp.id, bp.user_id, u.username, u.referral_code,
            CONCAT(bp.bill_type, ' - ', bp.account_number) as mobile_number,
            bp.amount, bp.status, NULL as receipt_number,
            bp.created_at, CONCAT('bill_', bp.bill_type) as type
        FROM bill_payments bp
        LEFT JOIN users u ON bp.user_id = u.id
        
        UNION ALL
        
        SELECT 
            bd.id, bd.user_id, u.username, u.referral_code,
            CONCAT(bd.bank_name, ' - ', bd.account_number) as mobile_number,
            bd.amount, bd.status, NULL as receipt_number,
            bd.created_at, 'bank_deposit' as type
        FROM bank_deposits bd
        LEFT JOIN users u ON bd.user_id = u.id
        
        UNION ALL
        
        SELECT 
            p2p.id, p2p.sender_id as user_id, u.username, u.referral_code,
            CONCAT('P2P to ', p2p.recipient_referral) as mobile_number,
            p2p.amount, p2p.status, NULL as receipt_number,
            p2p.created_at, 'p2p_transfer' as type
        FROM p2p_requests p2p
        LEFT JOIN users u ON p2p.sender_id = u.id
    ) as all_transactions
    ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$all_transactions = $stmt->fetchAll();

// Filter results in PHP
$transactions = [];
foreach ($all_transactions as $transaction) {
    $match = true;
    
    if (!empty($search_referral)) {
        if (stripos($transaction['referral_code'], $search_referral) === false) {
            $match = false;
        }
    }
    
    if ($search_type !== 'all' && $transaction['type'] !== $search_type) {
        $match = false;
    }
    
    if ($search_status !== 'all' && $transaction['status'] !== $search_status) {
        $match = false;
    }
    
    if ($match) {
        $transactions[] = $transaction;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
        }
        .header {
            background: #2c3e50;
            color: white;
            padding: 15px 0;
            margin-bottom: 20px;
        }
        .search-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .status-approved { background-color: #d4edda; color: #155724; }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-rejected { background-color: #f8d7da; color: #721c24; }
        .badge { font-size: 0.75em; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <h1><i class="fas fa-history"></i> Transaction History</h1>
                </div>
                <div class="col-auto">
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['admin_username'] ?? 'Admin'; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Search Form -->
        <div class="search-box">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Search by Referral</label>
                    <input type="text" class="form-control" name="search_referral" 
                           value="<?php echo htmlspecialchars($search_referral); ?>" 
                           placeholder="Enter referral code">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Transaction Type</label>
                    <select class="form-select" name="search_type">
                        <option value="all">All Types</option>
                        <option value="mobile_recharge" <?php echo $search_type == 'mobile_recharge' ? 'selected' : ''; ?>>Mobile Recharge</option>
                        <option value="bill_electricity" <?php echo $search_type == 'bill_electricity' ? 'selected' : ''; ?>>Electricity Bill</option>
                        <option value="bill_water" <?php echo $search_type == 'bill_water' ? 'selected' : ''; ?>>Water Bill</option>
                        <option value="bank_deposit" <?php echo $search_type == 'bank_deposit' ? 'selected' : ''; ?>>Bank Deposit</option>
                        <option value="p2p_transfer" <?php echo $search_type == 'p2p_transfer' ? 'selected' : ''; ?>>P2P Transfer</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="search_status">
                        <option value="all">All Status</option>
                        <option value="approved" <?php echo $search_status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="pending" <?php echo $search_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="rejected" <?php echo $search_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Count -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Found <?php echo count($transactions); ?> transactions</h5>
            <?php if(!empty($search_referral)): ?>
                <span class="badge bg-info">Searching: <?php echo htmlspecialchars($search_referral); ?></span>
            <?php endif; ?>
        </div>

        <!-- Transactions Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Referral</th>
                            <th>Type</th>
                            <th>Details</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($transactions)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                    No transactions found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo $transaction['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($transaction['username']); ?></strong><br>
                                        <small class="text-muted">ID: <?php echo $transaction['user_id']; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($transaction['referral_code']); ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $type_badge = [
                                            'mobile_recharge' => 'primary',
                                            'bill_electricity' => 'warning',
                                            'bill_water' => 'info',
                                            'bank_deposit' => 'success',
                                            'p2p_transfer' => 'dark'
                                        ];
                                        $type_text = [
                                            'mobile_recharge' => 'Mobile',
                                            'bill_electricity' => 'Electricity',
                                            'bill_water' => 'Water',
                                            'bank_deposit' => 'Bank Deposit',
                                            'p2p_transfer' => 'P2P Transfer'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $type_badge[$transaction['type']] ?? 'secondary'; ?>">
                                            <?php echo $type_text[$transaction['type']] ?? $transaction['type']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($transaction['mobile_number']); ?></small>
                                    </td>
                                    <td>
                                        <strong>LKR <?php echo number_format($transaction['amount'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge status-<?php echo $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <?php if($transaction['receipt_number']): ?>
                                            <span class="badge bg-success"><?php echo $transaction['receipt_number']; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Simple Footer -->
        <div class="text-center mt-4 text-muted">
            <small>MACiNTERNAL Admin Panel - Transaction History</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Handle browser back button
window.addEventListener('popstate', function(event) {
    // Redirect to admin page when back button is pressed
    window.location.href = 'admin.php';
});

// Push current state to history
history.pushState(null, null, window.location.href);

// Also add a manual back button in the header if needed
document.addEventListener('DOMContentLoaded', function() {
    // Add back button to header
    const header = document.querySelector('.header .container .row .col');
    header.innerHTML = `
        <div class="d-flex align-items-center">
            <button onclick="goToAdmin()" class="btn btn-light btn-sm me-3">
                <i class="fas fa-arrow-left"></i> Back to Admin
            </button>
            <h1 class="mb-0"><i class="fas fa-history"></i> Transaction History</h1>
        </div>
    `;
});

function goToAdmin() {
    window.location.href = 'admin.php';
}

// Alternative method: Prevent going back to previous page
(function() {
    // Disable back button completely
    history.pushState(null, null, document.URL);
    window.addEventListener('popstate', function() {
        history.pushState(null, null, document.URL);
        window.location.href = 'admin.php';
    });
})();
</script>

</body>
</html>