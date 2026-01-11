<?php
require '../includes/config.php';
require '../includes/site_control.php';

$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();

// Enhanced security - require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user data
$user_id = (int) $_SESSION['user_id'];
$user_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// CSRF token generation for forms (if needed later)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$type = $_GET['type'] ?? 'transaction'; // 'transaction', 'bill', 'bank', 'p2p'

// Validate type parameter
$allowed_types = ['transaction', 'bill', 'bank', 'p2p'];
if (!in_array($type, $allowed_types)) {
    $type = 'transaction';
}

// MODIFIED: helper to fetch last 3 APPROVED transactions only
function fetch_last3($db, $user_id, $type) {
    $rows = [];
    
    // Use prepared statements for security
    if ($type === 'transaction') {
        $stmt = $db->prepare("SELECT id, mobile_number AS target, amount, status, created_at, telecom_provider FROM transactions WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 3");
        $stmt->bind_param("i", $user_id);
    } elseif ($type === 'bill') {
        $stmt = $db->prepare("SELECT id, bill_type AS target, account_number, amount, status, created_at FROM bill_payments WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 3");
        $stmt->bind_param("i", $user_id);
    } elseif ($type === 'bank') {
        $stmt = $db->prepare("SELECT id, bank_name AS target, account_number, amount, status, created_at FROM bank_deposits WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 3");
        $stmt->bind_param("i", $user_id);
    } elseif ($type === 'p2p') {
        // both sender and recipient (limit per user's involvement)
        $stmt = $db->prepare("SELECT id, sender_id, recipient_id, recipient_referral, amount, status, created_at FROM p2p_requests WHERE (sender_id = ? OR recipient_id = ?) AND status = 'approved' ORDER BY created_at DESC LIMIT 3");
        $stmt->bind_param("ii", $user_id, $user_id);
    } else {
        return $rows;
    }

    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    return $rows;
}

$list = fetch_last3($db, $user_id, $type);

// human title
$titles = [
    'transaction' => 'Mobile Reloads',
    'bill' => 'Bill Payments',
    'bank' => 'Bank Deposits',
    'p2p' => 'P2P Transfers'
];

// Check for session messages
$error = isset($_SESSION['error']) ? $_SESSION['error'] : null;
$success = isset($_SESSION['success']) ? $_SESSION['success'] : null;

// Clear the messages after displaying them
unset($_SESSION['error']);
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACINTERNAL - Receipt Center / රිසිට්පත් මධ්‍යස්ථානය</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --border-color: #e0e0e0;
            --card-bg: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Iskoola Pota', Arial, sans-serif;
            direction: ltr;
            margin: 0;
            padding: 0;
            background-color: #c4c5c7ff;
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo-background {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-image: url('https://raw.githubusercontent.com/Sasiya123/macinternal-assets/main/main_logo.jpg');
            background-size: cover;
            background-position: center;
            border: 2px solid white;
        }
        
        .header h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .balance {
            font-size: 16px;
            font-weight: bold;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 6px;
        }
        
        .language-toggle {
            margin-left: 15px;
            font-size: 14px;
            cursor: pointer;
            padding: 5px 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }
        
        .language-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .container {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        /* Messages */
        .messages {
            margin-bottom: 20px;
        }
        
        .error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
            padding: 12px 15px;
            border-radius: 6px;
            border-left: 4px solid var(--danger-color);
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
            padding: 12px 15px;
            border-radius: 6px;
            border-left: 4px solid var(--success-color);
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        /* Back Button */
        .back-button-container {
            margin-bottom: 20px;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background-color: var(--dark-color);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-family: 'Iskoola Pota', Arial, sans-serif;
        }
        
        .back-btn:hover {
            background-color: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .back-btn:active {
            transform: translateY(0);
        }
        
        .back-btn i {
            font-size: 16px;
        }
        
        /* Main Card */
        .main-card {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 25px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 20px;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .main-card h1 {
            color: var(--dark-color);
            font-size: 24px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .main-card .subtitle {
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
        }
        
        /* Controls */
        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .type-selector {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .type-selector label {
            font-weight: 600;
            color: var(--dark-color);
            font-size: 14px;
        }
        
        select {
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Iskoola Pota', Arial, sans-serif;
            background-color: white;
            color: var(--dark-color);
            min-width: 200px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(24, 118, 97, 0.1);
        }
        
        /* Table Styling */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            margin: 20px 0;
            background: white;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        
        .data-table th {
            background-color: var(--dark-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
        }
        
        .data-table tbody tr {
            transition: background-color 0.2s;
        }
        
        .data-table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
        }
        
        .status-approved {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        .status-rejected {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }
        
        /* Download Button */
        .download-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .download-btn:hover {
            background-color: #156c5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Section Title */
        .section-title {
            color: var(--dark-color);
            font-size: 18px;
            margin: 25px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Mobile Bottom Navigation */
        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: var(--dark-color);
            padding: 10px 5px;
            z-index: 1000;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .mobile-nav-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            color: white;
            text-decoration: none;
            padding: 8px 5px;
            font-size: 10px;
            border-radius: 6px;
            transition: background-color 0.2s;
        }
        
        .mobile-nav-item:hover,
        .mobile-nav-item.active {
            background-color: var(--primary-color);
        }
        
        .mobile-nav-item span:first-child {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                flex-direction: column;
            }
            
            .main-content {
                padding: 15px;
                padding-bottom: 70px;
            }
            
            .header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .mobile-bottom-nav {
                display: flex;
                justify-content: space-around;
            }
        }
        
        @media (max-width: 768px) {
            .controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .type-selector {
                flex-direction: column;
                align-items: flex-start;
            }
            
            select {
                width: 100%;
                min-width: unset;
            }
            
            .data-table {
                min-width: 100%;
            }
            
            .data-table th,
            .data-table td {
                padding: 10px;
                font-size: 12px;
            }
            
            .main-card {
                padding: 20px;
            }
            
            .main-card h1 {
                font-size: 20px;
            }
            
            .back-btn {
                padding: 8px 16px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 16px;
            }
            
            .balance {
                font-size: 14px;
                padding: 6px 12px;
            }
            
            .main-card {
                padding: 15px;
            }
            
            .download-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .mobile-nav-item span:first-child {
                font-size: 14px;
            }
            
            .mobile-nav-item .lang-sinhala,
            .mobile-nav-item .lang-english {
                font-size: 8px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/closed_site.php' ?>
    
    <div class="header">
        <div class="logo-container">
            <div class="logo-background"></div>
            <h1>MACINTERNAL - <?php echo htmlspecialchars($user['username']); ?></h1>
        </div>
        <div>
            <div class="balance">LKR <?php echo number_format($user['balance'], 2); ?></div>
            <br>
            <div class="language-toggle" onclick="toggleLanguage()">සිං/EN</div>
        </div>
    </div>
    
    <div class="container">
        <div class="main-content">
            <div class="messages">
                <?php if (isset($error)): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="success"><?php echo $success; ?></div>
                <?php endif; ?>
            </div>

            <!-- Back Button -->
            <div class="back-button-container">
                <a href="dashboard.php" class="back-btn">
                    <span>←</span>
                    <span class="lang-sinhala">ආපසු ප්‍රධාන පුවරුවට</span>
                    <span class="lang-english">Back to Dashboard</span>
                </a>
            </div>

            <!-- Main Content Card -->
            <div class="main-card">
                <h1><span>🧾</span> <span class="lang-sinhala">රිසිට්පත් මධ්‍යස්ථානය</span><span class="lang-english">Receipt Center</span></h1>
                <p class="subtitle">
                    <!-- MODIFIED: Updated subtitle text -->
                    <span class="lang-sinhala">ගනුදෙනු වර්ගයක් තෝරා අනුමත කළ රිසිට්පත් බාගත කරන්න (අවසාන 3)</span>
                    <span class="lang-english">Choose a transaction type and download your approved receipts (last 3)</span>
                </p>
                
                <!-- FORM ADDED HERE - This was missing! -->
                <form method="get" id="typeForm">
                    <div class="controls">
                        <div class="type-selector">
                            <label for="typeSelect">
                                <span class="lang-sinhala">ගනුදෙනු වර්ගය:</span>
                                <span class="lang-english">Transaction Type:</span>
                            </label>
                            <select name="type" id="typeSelect">
                                <option value="transaction" <?php echo $type == 'transaction' ? 'selected' : ''; ?>>
                                    <span class="lang-sinhala">දුරකථන රීලෝඩ්</span>
                                    <span class="lang-english">Mobile Reloads</span>
                                </option>
                                <option value="bill" <?php echo $type == 'bill' ? 'selected' : ''; ?>>
                                    <span class="lang-sinhala">බිල්පත් ගෙවීම්</span>
                                    <span class="lang-english">Bill Payments</span>
                                </option>
                                <option value="bank" <?php echo $type == 'bank' ? 'selected' : ''; ?>>
                                    <span class="lang-sinhala">බැංකු තැන්පතු</span>
                                    <span class="lang-english">Bank Deposits</span>
                                </option>
                                <option value="p2p" <?php echo $type == 'p2p' ? 'selected' : ''; ?>>
                                    <span class="lang-sinhala">පීටුපී ගනුදෙනු</span>
                                    <span class="lang-english">P2P Transfers</span>
                                </option>
                            </select>
                        </div>
                    </div>
                </form>

                <div class="section-title">
                    <span>📋</span>
                    <!-- MODIFIED: Added "Approved" to section title -->
                    <span class="lang-sinhala">අනුමත කළ <?php echo htmlspecialchars($titles[$type] ?? 'ගනුදෙනු'); ?></span>
                    <span class="lang-english">Approved <?php echo htmlspecialchars($titles[$type] ?? 'Transactions'); ?></span>
                </div>

                <?php if(empty($list)): ?>
                    <div class="empty-state">
                        <div>📭</div>
                        <!-- MODIFIED: Updated empty state message -->
                        <p class="lang-sinhala">මෑත අනුමත කළ <?php echo htmlspecialchars($titles[$type] ?? 'ගනුදෙනු'); ?> හමු නොවීය</p>
                        <p class="lang-english">No recent approved <?php echo htmlspecialchars($titles[$type] ?? 'transactions'); ?> found</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><span class="lang-sinhala">ඉන්වොයිසිය</span><span class="lang-english">Invoice</span></th>
                                    <th><span class="lang-sinhala">විස්තර</span><span class="lang-english">Details</span></th>
                                    <th><span class="lang-sinhala">මුදල (LKR)</span><span class="lang-english">Amount (LKR)</span></th>
                                    <th><span class="lang-sinhala">තත්වය</span><span class="lang-english">Status</span></th>
                                    <th><span class="lang-sinhala">දිනය</span><span class="lang-english">Date</span></th>
                                    <th><span class="lang-sinhala">ක්‍රියා</span><span class="lang-english">Action</span></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($list as $r): ?>
                                <?php
                                    $id = (int)$r['id'];
                                    $status = htmlspecialchars($r['status'] ?? '');
                                    $date = date('Y-m-d H:i', strtotime($r['created_at'] ?? 'now'));
                                    $invoice = strtoupper($type) . '-' . $id;
                                    $amount = isset($r['amount']) ? number_format($r['amount'], 2) : '-';
                                    
                                    // Status badge class
                                    $status_class = 'status-' . $status;
                                    
                                    // Detail text per type
                                    if ($type === 'transaction') {
                                        $target = htmlspecialchars($r['target'] ?? $r['mobile_number'] ?? '');
                                        $provider = isset($r['telecom_provider']) ? ' (' . strtoupper($r['telecom_provider']) . ')' : '';
                                        $detail = '<span class="lang-sinhala">දුරකථන: </span><span class="lang-english">Mobile: </span>' . $target . $provider;
                                    } elseif ($type === 'bill') {
                                        $bill_type = ucfirst(htmlspecialchars($r['target'] ?? $r['bill_type'] ?? ''));
                                        $account = htmlspecialchars($r['account_number'] ?? '');
                                        $detail = $bill_type . ' — ' . $account;
                                    } elseif ($type === 'bank') {
                                        $bank_name = htmlspecialchars($r['target'] ?? $r['bank_name'] ?? '');
                                        $account = htmlspecialchars($r['account_number'] ?? '');
                                        $detail = $bank_name . ' — ' . $account;
                                    } elseif ($type === 'p2p') {
                                        // show direction: sent or received
                                        $sent = ($r['sender_id'] == $user_id);
                                        $other_id = $sent ? $r['recipient_id'] : $r['sender_id'];
                                        $dir_text = $sent ? 
                                            '<span class="lang-sinhala">යවන ලදී ID </span><span class="lang-english">Sent to ID </span>' . ($other_id ?? '-') : 
                                            '<span class="lang-sinhala">ලැබුණු ID </span><span class="lang-english">Received from ID </span>' . ($other_id ?? '-');
                                        $detail = $dir_text . ' (ref: ' . htmlspecialchars($r['recipient_referral'] ?? '') . ')';
                                    } else {
                                        $detail = '-';
                                    }
                                    
                                    // Status text translation
                                    $status_text = '';
                                    if ($status == 'pending') {
                                        $status_text = '<span class="lang-sinhala">පොරොත්තුවෙන්</span><span class="lang-english">Pending</span>';
                                    } elseif ($status == 'approved') {
                                        $status_text = '<span class="lang-sinhala">අනුමතයි</span><span class="lang-english">Approved</span>';
                                    } elseif ($status == 'rejected') {
                                        $status_text = '<span class="lang-sinhala">ප්‍රතික්ෂේපයි</span><span class="lang-english">Rejected</span>';
                                    } else {
                                        $status_text = htmlspecialchars($status);
                                    }
                                    
                                    $download_link = "receipt.php?type=" . urlencode($type) . "&id={$id}";
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($invoice); ?></strong></td>
                                    <td><?php echo $detail; ?></td>
                                    <td><strong>LKR <?php echo $amount; ?></strong></td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td><?php echo $date; ?></td>
                                    <td><a class="download-btn" href="<?php echo $download_link; ?>" target="_blank">
                                        <span>⬇️</span>
                                        <span class="lang-sinhala">බාගත කරන්න</span>
                                        <span class="lang-english">Download</span>
                                    </a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="margin-top: 20px; text-align: center;">
                        <!-- MODIFIED: Updated the tip message -->
                        <p class="lang-sinhala" style="color: #666; font-size: 13px;">
                            💡 <strong>අනුමත රිසිට්පත් පමණයි:</strong> මෙහි අවසාන අනුමත කළ ගනුදෙනු 3 පමණක් පෙන්වයි
                        </p>
                        <p class="lang-english" style="color: #666; font-size: 13px;">
                            💡 <strong>Approved receipts only:</strong> Shows only the last 3 approved transactions of this type
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Language toggle
        let currentLanguage = 'sinhala';

        function toggleLanguage() {
            if (currentLanguage === 'sinhala') {
                currentLanguage = 'english';
                document.querySelector('.language-toggle').textContent = 'සිං/EN';
            } else {
                currentLanguage = 'sinhala';
                document.querySelector('.language-toggle').textContent = 'සිං/EN';
            }
            
            // Toggle language visibility
            document.querySelectorAll('.lang-sinhala').forEach(el => {
                el.style.display = currentLanguage === 'sinhala' ? 'inline' : 'none';
            });
            
            document.querySelectorAll('.lang-english').forEach(el => {
                el.style.display = currentLanguage === 'english' ? 'inline' : 'none';
            });
        }

        // Initialize language
        document.addEventListener('DOMContentLoaded', function() {
            toggleLanguage(); // Set default to Sinhala
        });

        // FORM SUBMISSION - Fixed version
        document.getElementById('typeSelect').addEventListener('change', function() {
            // Add loading animation
            const mainCard = document.querySelector('.main-card');
            mainCard.style.opacity = '0.7';
            
            // Submit the form immediately
            document.getElementById('typeForm').submit();
        });

        // Handle browser back button
        window.addEventListener('popstate', function(event) {
            // Redirect to dashboard when back button is pressed
            window.location.href = 'dashboard.php';
        });
        
        // Add a state to history to detect back button press
        history.pushState({ page: 'receipt_center' }, '', window.location.href);
        
        // Enhanced back link with animation
        document.querySelector('.back-btn').addEventListener('click', function(e) {
            e.preventDefault();
            
            // Animate exit
            document.querySelector('.main-card').style.opacity = '0';
            document.querySelector('.main-card').style.transform = 'translateY(20px)';
            
            setTimeout(function() {
                window.location.href = 'dashboard.php';
            }, 300);
        });
        
        // Add loading state for download buttons
        document.querySelectorAll('.download-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                // Add a subtle effect when downloading
                this.style.transform = 'scale(0.95)';
                this.style.opacity = '0.8';
                
                setTimeout(() => {
                    this.style.transform = '';
                    this.style.opacity = '';
                }, 200);
            });
        });

        // Set page to load in Sinhala by default
        document.addEventListener('DOMContentLoaded', function() {
            // Initially hide all English elements, show Sinhala
            document.querySelectorAll('.lang-english').forEach(el => {
                el.style.display = 'none';
            });
            
            document.querySelectorAll('.lang-sinhala').forEach(el => {
                el.style.display = 'inline';
            });
        });

        // Auto-refresh balance
        function refreshBalance() {
            $.ajax({
                url: '../system/get_balance.php',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if(data.success && data.balance !== undefined) {
                        const newBalance = parseFloat(data.balance);
                        const balanceElement = document.querySelector('.balance');
                        if (balanceElement) {
                            balanceElement.textContent = 'LKR ' + newBalance.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Balance refresh failed:', error);
                }
            });
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Start auto-refresh
            setInterval(refreshBalance, 2000);
            setTimeout(refreshBalance, 1000);
            
            // Handle responsive layout
            handleResponsiveLayout();
            window.addEventListener('resize', handleResponsiveLayout);
        });

        // Responsive layout handling
        function handleResponsiveLayout() {
            const mobileNav = document.querySelector('.mobile-bottom-nav');
            
            if (window.innerWidth <= 1024) {
                if (mobileNav) mobileNav.style.display = 'flex';
            } else {
                if (mobileNav) mobileNav.style.display = 'none';
            }
        }

        // Mobile menu toggle
        function toggleMobileMenu() {
            // In a real implementation, this would show a mobile menu
            alert('Mobile menu would open here with all navigation options');
        }
    </script>
</body>
</html>