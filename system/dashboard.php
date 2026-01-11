<?php
require '../includes/config.php';
require '../includes/site_control.php';
require '../includes/profit_functions.php';

$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();
header('Content-Type: text/html; charset=utf-8');

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];

// Check for pending requests
$sql = "
    SELECT (
        (SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'pending') +
        (SELECT COUNT(*) FROM bill_payments WHERE user_id = ? AND status = 'pending') +
        (SELECT COUNT(*) FROM bank_deposits WHERE user_id = ? AND status = 'pending') +
        (SELECT COUNT(*) FROM p2p_requests WHERE sender_id = ? AND status = 'pending')
    ) AS total_pending
";

$stmt = $db->prepare($sql);
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

$has_pending_request = $res['total_pending'] > 0;

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: login.php");
    exit();
}
$user = $result->fetch_assoc();

// Fetch current share price
$share_query = $db->query("SELECT price, total_shares FROM shares_price WHERE id = 1");
if ($share_query && $share_query->num_rows > 0) {
    $share_data = $share_query->fetch_assoc();
    $current_price = [
        'price' => $share_data['price'],
        'total_shares' => $share_data['total_shares']
    ];
} else {
    $current_price = ['price' => 5000.00000000, 'total_shares' => 700]; 
}

// Handle form submission - ONLY if no pending requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$has_pending_request) {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid security token / ආරක්ෂක ටෝකනය වලංගු නොවේ";
        header("Location: dashboard.php");
        exit();
    }
    
    $mobile_number = trim($_POST['mobile_number']);
    $amount = floatval(trim($_POST['amount']));
    
    // Detect telecom provider
    $provider_info = detectTelecomProvider($mobile_number);
    
    // Validate inputs
    if (empty($mobile_number)) {
        $_SESSION['error'] = "Please enter mobile number / කරුණාකර දුරකථන අංකය ඇතුලත් කරන්න";
    } elseif (empty($_POST['amount'])) {
        $_SESSION['error'] = "Please enter amount / කරුණාකර මුදල ඇතුලත් කරන්න";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $_SESSION['error'] = "Please enter a valid amount / කරුණාකර වලංගු මුදලක් ඇතුලත් කරන්න";
    } elseif ($amount > $user['balance']) {
        $_SESSION['error'] = "Insufficient balance / ප්‍රමාණවත් ඉතිරියක් නොමැත";
    } elseif ($user['balance'] <= 0) {
        $_SESSION['error'] = "No balance available for transaction / ගනුදෙනු කිරීමට ඉතිරිය නොමැත";
    } elseif ($provider_info['provider'] === 'unknown') {
        $_SESSION['error'] = "Invalid telephone number / වලංගු නොවන දුරකථන අංකයකි";
    } else {
        // Calculate profit only for identified numbers
        $profit_amount = ($amount * $provider_info['profit_percentage']) / 100;
        
        // Start transaction
        $db->begin_transaction();
        
        try {
            // Create pending transaction with provider info
            $stmt = $db->prepare("INSERT INTO transactions (user_id, mobile_number, amount, status, telecom_provider, profit_percentage, profit_amount) VALUES (?, ?, ?, 'pending', ?, ?, ?)");
            $stmt->bind_param("isdssd", $user_id, $mobile_number, $amount, $provider_info['provider'], $provider_info['profit_percentage'], $profit_amount);
            
            if (!$stmt->execute()) {
                throw new Exception("Transaction processing error / ගනුදෙනුව සැකසීමේ දෝෂයක්");
            }
            
            $db->commit();
            $_SESSION['success'] = "Reload request submitted successfully / රීලෝඩ් ඉල්ලීම සාර්ථකව යොමු කරන ලදී. Telecom Provider: " . strtoupper($provider_info['provider']);
            
            // Refresh user data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
        } catch (Exception $e) {
            $db->rollback();
            $_SESSION['error'] = $e->getMessage();
        }
    }
    
    // Redirect to prevent form resubmission
    header("Location: dashboard.php");
    exit();
}

// Check for session messages
$error = isset($_SESSION['error']) ? $_SESSION['error'] : null;
$success = isset($_SESSION['success']) ? $_SESSION['success'] : null;

// Clear the messages after displaying them
unset($_SESSION['error']);
unset($_SESSION['success']);

// Calculate income totals
$family_income_total = $user['family_income'] * $user['shares'];
$group_income_total = $user['group_income'];
$personal_income_total = $user['personal_income'];
$total_income = $family_income_total + $group_income_total + $personal_income_total;

// Get lifetime earnings from database
$lifetime_family = isset($user['lifetime_family_income']) ? (float)$user['lifetime_family_income'] : 0;
$lifetime_group = isset($user['lifetime_group_income']) ? (float)$user['lifetime_group_income'] : 0;
$lifetime_personal = isset($user['lifetime_personal_income']) ? (float)$user['lifetime_personal_income'] : 0;
$lifetime_total = $lifetime_family + $lifetime_group + $lifetime_personal;

// Get today's summary
$today = date('Y-m-d');
$daily_sales = 0;
$daily_profit = 0;
$daily_expenses = 0;

$stmt = $db->prepare("SELECT 
    COALESCE(SUM(amount), 0) as daily_sales,
    COALESCE(SUM(profit_amount), 0) as daily_profit
    FROM transactions 
    WHERE DATE(created_at) = ? AND status = 'approved'");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
if ($summary = $result->fetch_assoc()) {
    $daily_sales = $summary['daily_sales'];
    $daily_profit = $summary['daily_profit'];
}

// Get team members count
$team_count = 0;
if ($user['referral_code']) {
    $stmt = $db->prepare("SELECT COUNT(*) as team_count FROM users WHERE reference_number = ?");
    $stmt->bind_param("s", $user['referral_code']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($team_data = $result->fetch_assoc()) {
        $team_count = $team_data['team_count'];
    }
}

// Get transaction history for top center
$history = $db->query("SELECT *, telecom_provider FROM transactions WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACINTERNAL - User Dashboard / පරිශීලක පුවරුව</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #363307ff;
            --info-color: #3498db;
            --border-color: #e0e0e0;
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
            margin-bottom: 2px;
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
            border-radius: 50px;
        }
        
        .language-toggle {
            margin-top: 5px;
            margin-left: 0px;
            font-size: 14px;
            cursor: pointer;
            padding: 5px 30px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
        }
        
        .language-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .container {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            margin: 4px 10px;
            border-radius: 6px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.05);
        }
        
        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar a.active {
            background: var(--primary-color);
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .left-section {
            grid-column: 1;
        }
        
        .right-section {
            grid-column: 2;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
        }
        
        .card h3 {
            margin: 0 0 5px 0;
            color: var(--dark-color);
            font-size: 15px;
            font-weight: 700;
        }
        
        .card .subtitle {
            margin: 0 0 15px 0;
            color: #666;
            font-size: 12px;
            font-style: italic;
        }
        
        .card .value {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary-color);
            margin: 10px 0;
        }
        
        .card small {
            display: block;
            color: #777;
            font-size: 11px;
            margin-top: 5px;
        }
        
        .transaction-form {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
        }
        
        .transaction-form h3 {
            color: var(--dark-color);
            font-size: 18px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 14px;
        }
        
        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Iskoola Pota', Arial, sans-serif;
        }
        
        input[type="text"]:focus, input[type="number"]:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        
        input:invalid {
            border-color: var(--danger-color);
        }
        
        .error-message {
            color: var(--danger-color);
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Iskoola Pota', Arial, sans-serif;
        }
        
        button:hover {
            background-color: #156c5a;
        }
        
        button:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        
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
        
        .pending-alert {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid var(--warning-color);
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }
        
        .provider-info {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--info-color);
            padding: 12px 15px;
            border-radius: 6px;
            border-left: 4px solid var(--info-color);
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }
        
        .history-section {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
            margin-top: 20px;
        }
        
        .history-section h3 {
            color: var(--dark-color);
            font-size: 18px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .history-table th {
            text-align: left;
            padding: 12px 15px;
            background-color: #f8f9fa;
            color: var(--dark-color);
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .history-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
        }
        
        .history-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-approved {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        .status-pending {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
        }
        
        .status-rejected {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }
        
        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 13px;
            margin-top: 30px;
            border-top: 1px solid var(--border-color);
        }
        
        /* Lifetime income styling */
        .lifetime-income {
            font-size: 10px;
            color: #666;
            margin-top: 3px;
            font-style: italic;
        }
        
        .lifetime-income .lang-sinhala,
        .lifetime-income .lang-english {
            display: block;
            margin-bottom: 2px;
        }

        /* Mobile responsive styles */
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .right-section {
                grid-column: 1;
                grid-template-columns: 1fr;
            }
        }

        @media (min-width: 768px) and (max-width: 1024px) {
            .right-section {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            /* Fix container to handle bottom navigation */
            .container {
                flex-direction: column;
                min-height: 100vh;
                position: relative;
                padding-bottom: 60px; /* Space for bottom nav */
            }
            
            /* Hide desktop sidebar */
            .sidebar {
                display: none;
            }
            
            /* Create mobile bottom navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background-color: var(--dark-color);
                display: flex;
                justify-content: space-around;
                align-items: center;
                padding: 10px 5px;
                z-index: 1000;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.2);
            }
            
            .mobile-bottom-nav a {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: white;
                text-decoration: none;
                padding: 8px 5px;
                font-size: 10px;
                text-align: center;
                flex: 1;
                min-width: 0;
                border-radius: 6px;
                transition: background-color 0.2s;
            }
            
            .mobile-bottom-nav a:hover,
            .mobile-bottom-nav a.active {
                background-color: var(--primary-color);
            }
            
            .mobile-bottom-nav a span:first-child {
                font-size: 16px;
                margin-bottom: 4px;
            }
            
            .mobile-bottom-nav a .lang-sinhala,
            .mobile-bottom-nav a .lang-english {
                font-size: 9px;
                line-height: 1.2;
                display: block;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                width: 100%;
            }
            
            /* Adjust main content */
            .main-content {
                padding: 15px;
                width: 100%;
                flex: 1;
            }
            
            /* Adjust header for mobile */
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .logo-container {
                flex-direction: column;
                gap: 10px;
            }
            
            .header h1 {
                font-size: 16px;
            }
            
            .balance {
                font-size: 14px;
                padding: 6px 12px;
            }
            
            /* Adjust dashboard grid */
            .dashboard-grid {
                gap: 15px;
            }
            
            .left-section, .right-section {
                grid-column: 1;
            }
            
            .right-section {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            /* Adjust cards */
            .card, .transaction-form, .history-section {
                padding: 20px;
            }
            
            .card .value {
                font-size: 18px;
            }
            
            /* Form adjustments */
            input[type="text"], input[type="number"] {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            button {
                padding: 12px;
                font-size: 15px;
            }
            
            /* Table adjustments */
            .history-table th, .history-table td {
                padding: 10px;
                font-size: 12px;
            }
            
            /* Ensure content is scrollable */
            body {
                overflow-x: hidden;
            }
        }

        /* Extra small screens */
        @media (max-width: 480px) {
            .right-section {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .mobile-bottom-nav {
                padding: 8px 3px;
            }
            
            .mobile-bottom-nav a {
                padding: 6px 3px;
                font-size: 9px;
            }
            
            .mobile-bottom-nav a span:first-child {
                font-size: 14px;
            }
            
            .mobile-bottom-nav a .lang-sinhala,
            .mobile-bottom-nav a .lang-english {
                font-size: 8px;
            }
            
            .main-content {
                padding: 10px;
            }
            
            .card, .transaction-form, .history-section {
                padding: 15px;
            }
            
            .card .value {
                font-size: 16px;
            }
            
            .transaction-form h3 {
                font-size: 16px;
            }
            
            .card h3 {
                font-size: 14px;
            }
        }

        /* Landscape orientation */
        @media (max-width: 768px) and (orientation: landscape) {
            .mobile-bottom-nav {
                height: 50px;
                padding: 5px 3px;
            }
            
            .mobile-bottom-nav a {
                flex-direction: row;
                gap: 5px;
                padding: 5px 8px;
            }
            
            .mobile-bottom-nav a span:first-child {
                margin-bottom: 0;
                font-size: 14px;
            }
            
            .mobile-bottom-nav a .lang-sinhala,
            .mobile-bottom-nav a .lang-english {
                font-size: 9px;
            }
            
            .container {
                padding-bottom: 55px;
            }
        }

        /* Mobile full menu styles */
        .mobile-full-menu {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--dark-color);
            z-index: 2000;
            overflow-y: auto;
            padding: 20px;
            display: none;
        }
        
        .mobile-menu-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .mobile-menu-header h3 {
            color: white;
            font-size: 18px;
            margin: 0;
        }
        
        .mobile-menu-items a {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
            padding: 15px;
            text-decoration: none;
            margin: 5px 0;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            font-size: 16px;
        }
        
        .mobile-menu-items a:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .mobile-menu-items a span:first-child {
            font-size: 20px;
        }

        .history-table th {
            text-align: left;
            padding: 8px;
            background-color: #f4f4f4;
        }
        .history-table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        /* In your existing CSS, update the mobile-bottom-nav styles */
        @media (max-width: 768px) {
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background-color: var(--dark-color);
                display: flex;
                justify-content: space-around;
                align-items: center;
                padding: 8px 2px;
                z-index: 1000;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.2);
            }
            
            .mobile-bottom-nav a {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: white;
                text-decoration: none;
                padding: 6px 2px;
                font-size: 9px;
                text-align: center;
                flex: 1;
                min-width: 0;
                border-radius: 4px;
                transition: background-color 0.2s;
            }
            
            .mobile-bottom-nav a span:first-child {
                font-size: 14px;
                margin-bottom: 3px;
            }
            
            .mobile-bottom-nav a .lang-sinhala,
            .mobile-bottom-nav a .lang-english {
                font-size: 8px;
                line-height: 1.1;
                display: block;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                width: 100%;
            }
            
            /* Adjust container padding for 6 items */
            .container {
                padding-bottom: 60px;
            }
        }

        /* For very small screens */
        @media (max-width: 360px) {
            .mobile-bottom-nav a {
                font-size: 8px;
                padding: 5px 1px;
            }
            
            .mobile-bottom-nav a span:first-child {
                font-size: 12px;
            }
            
            .mobile-bottom-nav a .lang-sinhala,
            .mobile-bottom-nav a .lang-english {
                font-size: 7px;
            }
        }

        /* Landscape orientation fix */
        @media (max-width: 768px) and (orientation: landscape) {
            .mobile-bottom-nav {
                height: 45px;
                padding: 4px 1px;
            }
            
            .mobile-bottom-nav a {
                flex-direction: row;
                gap: 3px;
                padding: 4px 6px;
                font-size: 8px;
            }
            
            .mobile-bottom-nav a span:first-child {
                margin-bottom: 0;
                font-size: 12px;
            }
            
            .container {
                padding-bottom: 50px;
            }
        }

        /* Add this to your existing CSS - hide mobile nav by default */
        .mobile-bottom-nav {
            display: none;
        }

        .mobile-full-menu {
            display: none;
        }

        /* Only show mobile nav on mobile screens */
        @media (max-width: 768px) {
            .mobile-bottom-nav {
                display: flex; /* Show on mobile only */
            }
            
            /* Hide desktop sidebar on mobile */
            .sidebar {
                display: none;
            }
            
            .container {
                padding-bottom: 60px;
            }
        }

        /* Show desktop sidebar on larger screens */
        @media (min-width: 769px) {
            .sidebar {
                display: block; /* Show on desktop */
            }
            
            .container {
                padding-bottom: 0;
            }
        }
        
        /* Style for lifetime income text */
        .lifetime-text {
            display: block;
            font-size: 10px;
            color: #666;
            margin-top: 2px;
            font-style: italic;
        }
    </style>
</head>

<body>

<?php include '../includes/closed_site.php' ?>

    <div class="header">
        <div class="logo-container">
            <div class="logo-background"></div>
            <h1>MACINTERNAL - <?php echo htmlspecialchars($user['username']); ?> </h1>
        </div>
        <div>
            <div  class="balance" id="currentBalance">LKR <?php echo number_format($user['balance'], 2); ?></div>
            
            <div class="language-toggle" onclick="toggleLanguage()">සිං/EN</div>
        </div>
    </div>
    
    <div class="container">
        <div class="sidebar">
            <a class="active" href="dashboard.php">
                <span>🏠</span> <span class="lang-sinhala">ප්‍රධාන පුවරුව</span><span class="lang-english">Dashboard</span>
            </a>
            <a href="services/electric_bill.php">
                <span>💡</span> <span class="lang-sinhala">බිල්පත් ගෙවීම</span><span class="lang-english">Bill Payments</span>
            </a>
            <a href="services/shops.php">
                <span>🛍️</span> <span class="lang-sinhala">සාප්පු කිරීම</span><span class="lang-english">Shopping</span>
            </a>
            <a href="services/bank_deposit.php">
                <span>🏦</span> <span class="lang-sinhala">බැංකු තැන්පතු</span><span class="lang-english">Bank Deposits</span>
            </a>
            <a href="services/p2p.php">
                <span>🔁</span> <span class="lang-sinhala">පීටුපී ගනුදෙනු</span><span class="lang-english">P2P</span>
            </a>
            <a href="receipt_center.php">
                <span>🧾</span> <span class="lang-sinhala">රිසිට්පත්</span><span class="lang-english">Receipts</span>
            </a>
            <a href="coming.php">
                <span>💰</span> <span class="lang-sinhala">වාරික ගෙවීම</span><span class="lang-english">Installments</span>
            </a>
            <a href="coming.php">
                <span>📮</span> <span class="lang-sinhala">තැපැල්</span><span class="lang-english">Postal</span>
            </a>
            <a href="profile.php">
                <span>📈</span> <span class="lang-sinhala">කොටස් ආයෝජන</span><span class="lang-english">Share Investment</span>
            </a>
            <a href="services/user_loan.php">
                <span>🏧</span> <span class="lang-sinhala">ණය මුදල්</span><span class="lang-english">Loans</span>
            </a>
            <a href="coming.php">
                <span>🛒</span> <span class="lang-sinhala">සාප්පු මිලදී</span><span class="lang-english">Shop Purchases</span>
            </a>
            <a href="services/services.php">
                <span>🔧</span> <span class="lang-sinhala">අපගේ සේවා</span><span class="lang-english">Our Services</span>
            </a>
            <a href="services/request.php">
                <span>💭</span> <span class="lang-sinhala">ප්‍රතිපෝෂණ</span><span class="lang-english">Feedback</span>
            </a>
            <a href="logout.php">
                <span>🚪</span> <span class="lang-sinhala">ඉවත්වීම</span><span class="lang-english">Logout</span>
            </a>
        </div>
        
        <div class="main-content">
            <div class="messages">
                <?php if (isset($error)): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if ($has_pending_request): ?>
                    <div class="pending-alert">
                        <span class="lang-sinhala">⏳ ඔබගේ ගනුදෙනුව සිදුවෙමින් පවතී. මොහොතක් රැදී සිටින්න...</span>
                        <span class="lang-english">⏳ Your transaction is being processed. Please wait...</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="dashboard-grid">
                <!-- Left Section - Reload Form -->
                <div class="left-section">
                    <div class="transaction-form">
                        <h3><span>📱</span> <span class="lang-sinhala">රීලෝඩ් කිරීම</span><span class="lang-english">Mobile Reload</span></h3>
                        <div id="providerInfo" class="provider-info">
                            <span class="lang-sinhala"><strong>දුරකථන සේවා සපයන්නා:</strong></span>
                            <span class="lang-english"><strong>Telecom Provider:</strong></span>
                            <span id="providerName"></span> | 
                            <span class="lang-sinhala"><strong>ලාභ ප්‍රතිශතය:</strong></span>
                            <span class="lang-english"><strong>Profit Percentage:</strong></span>
                            <span id="profitPercent"></span>%
                        </div>
                        <form action="dashboard.php" method="post" onsubmit="return validateForm()">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div class="form-group">
                                <label>
                                    <span class="lang-sinhala">දුරකථන අංකය</span>
                                    <span class="lang-english">Mobile Number</span>
                                </label>
                                <input type="text" id="mobile_number" name="mobile_number" 
                                       required <?php echo $has_pending_request ? 'disabled' : ''; ?> 
                                       oninput="detectProvider(this.value)"
                                       placeholder="0771234567">
                                <div class="error-message" id="mobileError">
                                    <span class="lang-sinhala">කරුණාකර දුරකථන අංකය ඇතුලත් කරන්න</span>
                                    <span class="lang-english">Please enter mobile number</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <span class="lang-sinhala">මුදල (LKR)</span>
                                    <span class="lang-english">Amount (LKR)</span>
                                </label>
                                <input type="number" id="amount" name="amount" step="0.01" min="0" 
                                       max="<?php echo $user['balance']; ?>" 
                                       required <?php echo $has_pending_request ? 'disabled' : ''; ?> 
                                       oninput="calculateProfit(this.value)"
                                       placeholder="1000.00">
                                <div class="error-message" id="amountError">
                                    <span class="lang-sinhala">කරුණාකර මුදල ඇතුලත් කරන්න</span>
                                    <span class="lang-english">Please enter amount</span>
                                </div>
                                <small>
                                    <span class="lang-sinhala">පවතින ඉතිරිය: LKR <?php echo number_format($user['balance'], 2); ?></span>
                                    <span class="lang-english">Available Balance: LKR <?php echo number_format($user['balance'], 2); ?></span>
                                </small>
                            </div>
                            
                            <div id="profitBreakdown" class="card" style="display: none; margin-top: 15px;">
                                <h3 class="lang-sinhala">ලාභ බෙදීම් විස්තර</h3>
                                <h3 class="lang-english">Profit Distribution Details</h3>
                                <div style="margin-top: 10px;">

                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                                        <span class="lang-sinhala">පෞද්ගලික ආදායම (30%):</span>
                                        <span class="lang-english">Personal Income (30%):</span>
                                        <span id="customerPersonal">LKR 0.00</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                                        <span class="lang-sinhala">කණ්ඩායම් ආදායම (15%):</span>
                                        <span class="lang-english">Group Income (15%):</span>
                                        <span id="referrerGroup">LKR 0.00</span>
                                    </div>
                           <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                                        <span class="lang-sinhala">පව්ල් අදායම (20%):</span>
                                        <span class="lang-english">Family Income (20%):</span>
                                        <span id="familyIncome">LKR 0.00</span>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" <?php echo ($user['balance'] <= 0 || $has_pending_request) ? 'disabled' : ''; ?> style="margin-top: 20px;">
                                <?php if ($has_pending_request): ?>
                                    <span class="lang-sinhala">⏳ පොරොත්තු වන්න...</span>
                                    <span class="lang-english">⏳ Please wait...</span>
                                <?php else: ?>
                                    <span class="lang-sinhala">✅ යොමු කරන්න</span>
                                    <span class="lang-english">✅ Submit Request</span>
                                <?php endif; ?>
                            </button>
                            
                            <?php if ($user['balance'] <= 0): ?>
                                <div class="error" style="margin-top: 15px;">
                                    <span class="lang-sinhala">ගනුදෙනු කිරීමට ඉතිරිය නොමැත</span>
                                    <span class="lang-english">No balance available for transaction</span>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                             <br>        
                    <div class="card">
                        <h3 class="lang-sinhala">ඔබගේ යොමු අංකය</h3>
                        <h3 class="lang-english">Your Referral Code</h3>
                        <div class="value"> <?php echo htmlspecialchars($user['referral_code']); ?> </div>
                    </div>

                </div>

                <!-- Right Section - Cards -->
                <div class="right-section">
                    <div class="card">
                        <h3 class="lang-sinhala">පවුල් ආදායම</h3>
                        <h3 class="lang-english">Family Income</h3>
                        <div class="subtitle">(Per Share: LKR <?php echo number_format($user['family_income'], 8); ?>)</div>
                        <div class="value">LKR <?php echo number_format($family_income_total, 2); ?></div>
                        <small class="lang-sinhala">කොටස් <?php echo $user['shares']; ?> ක් සඳහා</small>
                        <small class="lang-english">For <?php echo $user['shares']; ?> shares</small>
                        <div class="lifetime-income">
                            <span class="lang-sinhala">ජීවිත කාල: LKR <?php echo number_format($lifetime_family, 2); ?></span>
                            <span class="lang-english">Lifetime: LKR <?php echo number_format($lifetime_family, 2); ?></span>
                        </div>
                    </div>                                                      
                                                            
                    <div class="card">
                        <h3 class="lang-sinhala">කණ්ඩායම් ආදායම</h3>
                        <h3 class="lang-english">Team Income</h3>
                        <div class="value">LKR <?php echo number_format($group_income_total, 2); ?></div>
                        <small class="lang-sinhala">සාමාජිකයින්: <?php echo $team_count; ?></small>
                        <small class="lang-english">Members: <?php echo $team_count; ?></small>
                        <div class="lifetime-income">
                            <span class="lang-sinhala">ජීවිත කාල: LKR <?php echo number_format($lifetime_group, 2); ?></span>
                            <span class="lang-english">Lifetime: LKR <?php echo number_format($lifetime_group, 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="card">
                        <h3 class="lang-sinhala">පෞද්ගලික ආදායම</h3>
                        <h3 class="lang-english">Personal Income</h3>
                        <div class="value">LKR <?php echo number_format($personal_income_total, 2); ?></div>
                        <div class="lifetime-income">
                            <span class="lang-sinhala">ජීවිත කාල: LKR <?php echo number_format($lifetime_personal, 2); ?></span>
                            <span class="lang-english">Lifetime: LKR <?php echo number_format($lifetime_personal, 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="card">
                        <h3 class="lang-sinhala">කොටස් මිල</h3>
                        <h3 class="lang-english">Share Price</h3>
                        <div class="value">LKR <?php echo number_format($current_price['price'], 4); ?></div>
                        <small class="lang-sinhala">සමස්ථ කොටස්: <?php echo $current_price['total_shares']; ?></small>
                        <small class="lang-english">Total Shares: <?php echo $current_price['total_shares']; ?></small>
                    </div>
                    
                    <div class="card">
                        <h3 class="lang-sinhala">ඔබගේ කොටස්</h3>
                        <h3 class="lang-english">Your Shares</h3>
                        <div class="value"><?php echo $user['shares']; ?></div>
                        <small class="lang-sinhala">වටිනාකම: LKR <?php echo number_format($user['shares'] * $current_price['price'], 2); ?></small>
                        <small class="lang-english">Value: LKR <?php echo number_format($user['shares'] * $current_price['price'], 2); ?></small>
                    </div>
                    
                    <div class="card">
                        <h3 class="lang-sinhala">මුළු ආදායම</h3>
                        <h3 class="lang-english">Total Income</h3>
                        <div class="value">LKR <?php echo number_format($total_income, 2); ?></div>
                        <div class="lifetime-income">
                            <span class="lang-sinhala">ජීවිත කාල: LKR <?php echo number_format($lifetime_total, 2); ?></span>
                            <span class="lang-english">Lifetime: LKR <?php echo number_format($lifetime_total, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaction History Section -->
            <div class="history-section">
                <h3><span>📋</span> <span class="lang-sinhala">ගනුදෙනු ඉතිහාසය</span><span class="lang-english">Transaction History</span></h3>
                <?php if ($history->num_rows > 0): ?>
                    <div style="overflow-x: auto;">
                        <table class="history-table">
                            <thead>
    <tr>
        <th><span class="lang-sinhala">දිනය</span><br><span class="lang-english">Date</span></th>
        <th><span class="lang-sinhala">දුරකථන අංකය</span><br><span class="lang-english">Mobile Number</span></th>
        <th><span class="lang-sinhala">සේවා සපයන්නා</span><br><span class="lang-english">Provider</span></th>
        <th><span class="lang-sinhala">මුදල</span><br><span class="lang-english">Amount</span></th>
        <th><span class="lang-sinhala">තත්වය</span><br><span class="lang-english">Status</span></th>
    </tr>
</thead>

                            <tbody>
                                <?php while ($payment = $history->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d H:i', strtotime($payment['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($payment['mobile_number']); ?></td>
                                        <td>
                                            <?php if ($payment['telecom_provider']): ?>
                                                <span style="font-size: 11px; font-weight: 600; color: #1976D2;">
                                                    <?php echo strtoupper($payment['telecom_provider']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #666;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 600;">LKR <?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                                <?php if ($payment['status'] == 'approved'): ?>
                                                    <span class="lang-sinhala">අනුමත</span>
                                                    <span class="lang-english">Approved</span>
                                                <?php elseif ($payment['status'] == 'rejected'): ?>
                                                    <span class="lang-sinhala">ප්‍රතික්ෂේප</span>
                                                    <span class="lang-english">Rejected</span>
                                                <?php else: ?>
                                                    <span class="lang-sinhala">පැමිණිලි</span>
                                                    <span class="lang-english">Pending</span>
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 30px; color: #666;">
                        <span class="lang-sinhala">📭 ගනුදෙනු ඉතිහාසය හමු නොවීය</span>
                        <span class="lang-english">📭 No transaction history found</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <footer>
                <div class="lang-sinhala">© <?php echo date('Y'); ?> MACINTERNAL. සියලුම හිමිකම් ඇවිරිණි. macinternal.com මගින් බලගන්වා ඇත</div>
                <div class="lang-english">© <?php echo date('Y'); ?> MACINTERNAL. All rights reserved. Powered by macinternal.com</div>
            </footer>
        </div>
    </div>
    
    <!-- Mobile Bottom Navigation - OUTSIDE the container -->
    <!-- Mobile Bottom Navigation - OUTSIDE the container -->
<div class="mobile-bottom-nav">
    <a href="dashboard.php" class="active">
        <span>🏠</span>
        <span class="lang-sinhala">පුවරුව</span>
        <span class="lang-english">Dashboard</span>
    </a>
    <a href="services/electric_bill.php">
        <span>💡</span>
        <span class="lang-sinhala">බිල්පත්</span>
        <span class="lang-english">Bills</span>
    </a>
    <a href="services/welfare.php">
        <span>🛍️</span>
        <span class="lang-sinhala">සාප්පු</span>
        <span class="lang-english">Shop</span>
    </a>
    <a href="services/bank_deposit.php">
        <span>🏦</span>
        <span class="lang-sinhala">බැංකු</span>
        <span class="lang-english">Bank</span>
    </a>
    <a href="services/p2p.php">
        <span>🔁</span>
        <span class="lang-sinhala">P2P</span>
        <span class="lang-english">P2P</span>
    </a>
    <a href="javascript:void(0);" onclick="toggleMobileMenu()">
        <span>➕</span>
        <span class="lang-sinhala">තවත්</span>
        <span class="lang-english">More</span>
    </a>
</div>

<!-- Mobile Full Menu -->
<div id="mobileFullMenu" class="mobile-full-menu">
    <div class="mobile-menu-header">
        <h3 class="lang-sinhala">සියලුම සේවා</h3>
        <h3 class="lang-english">All Services</h3>
        <button onclick="toggleMobileMenu()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
    </div>
    <div class="mobile-menu-items">
        <a href="receipt_center.php">
            <span>🧾</span>
            <span class="lang-sinhala">රිසිට්පත්</span>
            <span class="lang-english">Receipts</span>
        </a>
        <a href="coming.php">
            <span>💰</span>
            <span class="lang-sinhala">වාරික ගෙවීම</span>
            <span class="lang-english">Installments</span>
        </a>
        <a href="coming.php">
            <span>📮</span>
            <span class="lang-sinhala">තැපැල්</span>
            <span class="lang-english">Postal</span>
        </a>
        <a href="coming.php">
            <span>📈</span>
            <span class="lang-sinhala">කොටස් ආයෝජන</span>
            <span class="lang-english">Share Investment</span>
        </a>
        <a href="coming.php">
            <span>🏧</span>
            <span class="lang-sinhala">ණය මුදල්</span>
            <span class="lang-english">Loans</span>
        </a>
        <a href="coming.php">
            <span>🛒</span>
            <span class="lang-sinhala">සාප්පු මිලදී</span>
            <span class="lang-english">Shop Purchases</span>
        </a>
        <a href="services/services.php">
            <span>🔧</span>
            <span class="lang-sinhala">අපගේ සේවා</span>
            <span class="lang-english">Our Services</span>
        </a>
        <a href="services/request.php">
            <span>💭</span>
            <span class="lang-sinhala">ප්‍රතිපෝෂණ</span>
            <span class="lang-english">Feedback</span>
        </a>
        <a href="logout.php">
            <span>🚪</span>
            <span class="lang-sinhala">ඉවත්වීම</span>
            <span class="lang-english">Logout</span>
        </a>
    </div>
</div>

<script>
// Language toggle
let currentLanguage = 'sinhala';

// Variables for auto-refresh
let pendingCheckInterval = null;
let balanceRefreshInterval = null;
let isCheckingPending = false;
let isRefreshingBalance = false;
let wasPendingOnLoad = <?php echo $has_pending_request ? 'true' : 'false'; ?>;

// Sound system variables
let audioContext = null;
let soundsInitialized = false;

// Initialize Web Audio API
function initAudioContext() {
    if (audioContext) return audioContext;
    
    try {
        audioContext = new (window.AudioContext || window.webkitAudioContext)();
        return audioContext;
    } catch (e) {
        console.log('Web Audio API not supported:', e);
        return null;
    }
}

// Preload and cache sound files
function initSounds() {
    if (soundsInitialized) return;
    
    // Create audio elements
    window.successSound = new Audio('../assets/sounds/notification2.wav');
    window.errorSound = new Audio('../assets/sounds/notificationerror.mp3');
    
    // Set properties
    window.successSound.preload = 'auto';
    window.errorSound.preload = 'auto';
    window.successSound.volume = 0.7;
    window.errorSound.volume = 0.7;
    
    // Try to load them
    window.successSound.load();
    window.errorSound.load();
    
    soundsInitialized = true;
}

// Initialize sounds on user interaction
document.addEventListener('click', function() {
    initAudioContext();
    initSounds();
});
document.addEventListener('touchstart', function() {
    initAudioContext();
    initSounds();
});

// Play sound function
function playSound(soundType) {
    // Initialize sounds if not done
    initSounds();
    
    const sound = soundType === 'success' ? window.successSound : window.errorSound;
    
    if (!sound) {
        playBeep(soundType);
        return;
    }
    
    try {
        sound.currentTime = 0;
        const playPromise = sound.play();
        
        if (playPromise !== undefined) {
            playPromise.catch(error => {
                console.log('File sound failed, using beep');
                playBeep(soundType);
            });
        }
    } catch (error) {
        playBeep(soundType);
    }
}

// Fallback beep sound
function playBeep(type) {
    const ctx = initAudioContext();
    if (!ctx) return;
    
    try {
        const oscillator = ctx.createOscillator();
        const gainNode = ctx.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(ctx.destination);
        
        oscillator.type = 'sine';
        oscillator.frequency.value = type === 'success' ? 800 : 400;
        gainNode.gain.value = 0.3;
        
        gainNode.gain.setValueAtTime(0.3, ctx.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
        
        oscillator.start(ctx.currentTime);
        oscillator.stop(ctx.currentTime + 0.5);
    } catch (error) {
        console.log('Beep failed');
    }
}

function toggleLanguage() {
    if (currentLanguage === 'sinhala') {
        currentLanguage = 'english';
        document.querySelector('.language-toggle').textContent = 'සිං/EN';
    } else {
        currentLanguage = 'sinhala';
        document.querySelector('.language-toggle').textContent = 'සිං/EN';
    }
    
    document.querySelectorAll('.lang-sinhala').forEach(el => {
        el.style.display = currentLanguage === 'sinhala' ? 'inline' : 'none';
    });
    
    document.querySelectorAll('.lang-english').forEach(el => {
        el.style.display = currentLanguage === 'english' ? 'inline' : 'none';
    });
}

// Initialize language
document.addEventListener('DOMContentLoaded', function() {
    toggleLanguage();
});

// Provider detection function
// Provider detection function
// Provider detection function - UPDATED
function detectProvider(mobileNumber) {
    let providerInfo = document.getElementById('providerInfo');
    let providerName = document.getElementById('providerName');
    let profitPercent = document.getElementById('profitPercent');
    
    let cleanNumber = mobileNumber.replace(/[^0-9]/g, '');
    
    // Handle international formats
    if (cleanNumber.startsWith('094')) {
        cleanNumber = cleanNumber.substring(3);
    } else if (cleanNumber.startsWith('94')) {
        cleanNumber = cleanNumber.substring(2);
    } else if (cleanNumber.startsWith('0094')) {
        cleanNumber = cleanNumber.substring(4);
    }
    
    // Add leading 0 if missing
    if (cleanNumber.length > 0 && !cleanNumber.startsWith('0')) {
        cleanNumber = '0' + cleanNumber;
    }
    
    let prefix3 = cleanNumber.substring(0, 3);
    let prefix4 = cleanNumber.substring(0, 4);
    
    let provider = 'unknown';
    let profitPercentage = 0;
    
    // Check 4-digit prefixes first
    switch(prefix4) {
        case '0117':
        case '0114':
            provider = 'Dialog';
            profitPercentage = 4;
            break;
    }
    
    // If not found, check 3-digit prefixes
    if (provider === 'unknown') {
        switch(prefix3) {
            case '074':
            case '076':
            case '077':
            case '033':
            case '021':
            case '091':
            case '096':
            case '092':
            case '081':
            case '086':
            case '082': 
                provider = 'Dialog';
                profitPercentage = 4;
                break;
            case '078':
            case '072':
                provider = 'Hutch';
                profitPercentage = 6;
                break;
            case '070':
            case '071':
                provider = 'Mobitel';
                profitPercentage = 5;
                break;
            case '075':
                provider = 'Airtel';
                profitPercentage = 5;
                break;
            default:
                provider = 'unknown';
                profitPercentage = 0;
        }
    }
    
    // Update the UI
    if (provider !== 'unknown') {
        providerInfo.style.display = 'block';
        providerName.textContent = provider;
        profitPercent.textContent = profitPercentage + '%';
        
        // Trigger profit calculation if amount is already entered
        let amountInput = document.getElementById('amount');
        if (amountInput && amountInput.value && amountInput.value > 0) {
            calculateProfit(amountInput.value);
        }
    } else {
        providerInfo.style.display = 'none';
        document.getElementById('profitBreakdown').style.display = 'none';
    }
}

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

// Profit calculation function
function calculateProfit(amount) {
    let profitBreakdown = document.getElementById('profitBreakdown');
    let providerName = document.getElementById('providerName');
    let profitPercent = document.getElementById('profitPercent');
    
    // If no provider detected, try to detect from mobile number
    if (providerName.textContent === '' || providerName.textContent === 'unknown') {
        let mobileInput = document.getElementById('mobile_number');
        if (mobileInput.value) {
            detectProvider(mobileInput.value);
        } else {
            profitBreakdown.style.display = 'none';
            return;
        }
    }
    
    if (!amount || amount <= 0) {
        profitBreakdown.style.display = 'none';
        return;
    }
    
    // Get profit percentage from the displayed text
    let profitText = profitPercent.textContent;
    let profitPercentage = parseFloat(profitText.replace('%', ''));
    
    if (profitPercentage === 0 || isNaN(profitPercentage) || providerName.textContent === '') {
        profitBreakdown.style.display = 'none';
        return;
    }
    
    // Calculate total profit
    let totalProfit = (amount * profitPercentage) / 100;
    
    // Calculate distribution
    let customerPersonal = totalProfit * 0.30;
    let referrerGroup = totalProfit * 0.15;
    let familyIncome = totalProfit * 0.20;
    
    // Update display
    
    document.getElementById('customerPersonal').textContent = 'LKR ' + customerPersonal.toFixed(2);
    document.getElementById('referrerGroup').textContent = 'LKR ' + referrerGroup.toFixed(2);
    document.getElementById('familyIncome').textContent = 'LKR ' + familyIncome.toFixed(2);
    
    profitBreakdown.style.display = 'block';
}

// Form validation
function validateForm() {
    let mobileNumber = document.getElementById('mobile_number').value;
    let amount = document.getElementById('amount').value;
    let providerName = document.getElementById('providerName').textContent;
    
    if (!mobileNumber) {
        alert(currentLanguage === 'sinhala' ? 'කරුණාකර දුරකථන අංකය ඇතුලත් කරන්න' : 'Please enter mobile number');
        return false;
    }
    
    if (!amount) {
        alert(currentLanguage === 'sinhala' ? 'කරුණාකර මුදල ඇතුලත් කරන්න' : 'Please enter amount');
        return false;
    }
    
    if (providerName === 'unknown') {
        alert(currentLanguage === 'sinhala' ? 'කරුණාකර වලංගු දුරකථන අංකයක් ඇතුලත් කරන්න' : 'Please enter a valid telephone number');
        return false;
    }
    
    return true;
}

// Function to toggle mobile menu
function toggleMobileMenu() {
    const menu = document.getElementById('mobileFullMenu');
    if (menu.style.display === 'none' || menu.style.display === '') {
        menu.style.display = 'block';
    } else {
        menu.style.display = 'none';
    }
}

// Show transaction notification
function showTransactionNotification(status) {
    // Remove any existing notification
    const existingNotification = document.getElementById('transaction-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.id = 'transaction-notification';
    
    if(status === 'approved') {
        notification.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 25px 40px;
            border-radius: 15px;
            z-index: 9999;
            box-shadow: 0 10px 30px rgba(46, 204, 113, 0.3);
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            animation: slideIn 0.5s ease-out;
            border: 3px solid rgba(255, 255, 255, 0.2);
            min-width: 300px;
            max-width: 400px;
        `;
        
        notification.innerHTML = `
            <div style="margin-bottom: 15px;">
                <div style="font-size: 48px; margin-bottom: 10px;">✅</div>
                <div style="font-size: 24px; margin-bottom: 10px;" class="lang-sinhala">සාර්ථකයි!</div>
                <div style="font-size: 24px; margin-bottom: 10px;" class="lang-english">SUCCESS!</div>
            </div>
            <div style="margin-bottom: 15px;">
                <div class="lang-sinhala" style="font-size: 16px; font-weight: normal;">ගනුදෙනුව අනුමත කරන ලදී</div>
                <div class="lang-english" style="font-size: 16px; font-weight: normal;">Transaction Approved</div>
            </div>
            <div style="font-size: 14px; opacity: 0.9; font-weight: normal;">
                <div class="lang-sinhala">පිටුව පූරණය වෙමින් පවතී...</div>
                <div class="lang-english">Refreshing page...</div>
            </div>
        `;
    } else if(status === 'rejected') {
        notification.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 25px 40px;
            border-radius: 15px;
            z-index: 9999;
            box-shadow: 0 10px 30px rgba(231, 76, 60, 0.3);
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            animation: slideIn 0.5s ease-out;
            border: 3px solid rgba(255, 255, 255, 0.2);
            min-width: 300px;
            max-width: 400px;
        `;
        
        notification.innerHTML = `
            <div style="margin-bottom: 15px;">
                <div style="font-size: 48px; margin-bottom: 10px;">❌</div>
                <div style="font-size: 24px; margin-bottom: 10px;" class="lang-sinhala">අසාර්ථකයි!</div>
                <div style="font-size: 24px; margin-bottom: 10px;" class="lang-english">FAILED!</div>
            </div>
            <div style="margin-bottom: 15px;">
                <div class="lang-sinhala" style="font-size: 16px; font-weight: normal;">ගනුදෙනුව ප්‍රතික්ෂේප කරන ලදී</div>
                <div class="lang-english" style="font-size: 16px; font-weight: normal;">Transaction Rejected</div>
            </div>
            <div style="font-size: 14px; opacity: 0.9; font-weight: normal;">
                <div class="lang-sinhala">පිටුව පූරණය වෙමින් පවතී...</div>
                <div class="lang-english">Refreshing page...</div>
            </div>
        `;
    }
    
    document.body.appendChild(notification);
    
    // Set language visibility
    notification.querySelectorAll('.lang-sinhala').forEach(el => {
        el.style.display = currentLanguage === 'sinhala' ? 'block' : 'none';
    });
    notification.querySelectorAll('.lang-english').forEach(el => {
        el.style.display = currentLanguage === 'english' ? 'block' : 'none';
    });
    
    // Play sound after a short delay
    setTimeout(() => {
        playSound(status === 'approved' ? 'success' : 'rejected');
    }, 100);
    
    // Schedule page refresh
    setTimeout(function() {
        location.reload();
    }, 2000);
}

// Check for pending requests status
function checkPendingRequests() {
    if (isCheckingPending) return;
    isCheckingPending = true;
    
    $.ajax({
        url: 'check_pending_requests.php',
        type: 'GET',
        dataType: 'json',
        cache: false,
        success: function(data) {
            isCheckingPending = false;
            
            if(data.success) {
                // Handle approved transactions
                if(data.has_approved) {
                    showTransactionNotification('approved');
                    
                    // Stop further checks
                    if (pendingCheckInterval) {
                        clearInterval(pendingCheckInterval);
                        pendingCheckInterval = null;
                    }
                    return;
                }
                
                // Handle rejected transactions
                if(data.has_rejected) {
                    showTransactionNotification('rejected');
                    
                    // Stop further checks
                    if (pendingCheckInterval) {
                        clearInterval(pendingCheckInterval);
                        pendingCheckInterval = null;
                    }
                    return;
                }
                
                // If user still has pending request, keep checking
                if(data.has_pending) {
                    // Ensure we have an interval running
                    if (!pendingCheckInterval) {
                        pendingCheckInterval = setInterval(checkPendingRequests, 2000);
                    }
                } else {
                    // No pending requests, clear the interval
                    if (pendingCheckInterval) {
                        clearInterval(pendingCheckInterval);
                        pendingCheckInterval = null;
                    }
                }
            }
        },
        error: function(xhr, status, error) {
            isCheckingPending = false;
            console.error('Pending request check failed:', error);
        }
    });
}

// Auto-refresh balance
function refreshBalance() {
    if (isRefreshingBalance) return;
    isRefreshingBalance = true;
    
    $.ajax({
        url: 'get_balance.php',
        type: 'GET',
        dataType: 'json',
        cache: false,
        success: function(data) {
            isRefreshingBalance = false;
            if(data.success && data.balance !== undefined) {
                const balanceElement = document.getElementById('currentBalance');
                if (balanceElement) {
                    balanceElement.textContent = 'LKR ' + parseFloat(data.balance).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }
            }
        },
        error: function(xhr, status, error) {
            isRefreshingBalance = false;
            console.error('Balance refresh failed:', error);
        }
    });
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { 
            opacity: 0; 
            transform: translate(-50%, -60%) scale(0.9); 
        }
        to { 
            opacity: 1; 
            transform: translate(-50%, -50%) scale(1); 
        }
    }
`;
document.head.appendChild(style);

// Initialize everything
document.addEventListener('DOMContentLoaded', function() {
    // Handle responsive layout
    function handleResponsiveLayout() {
        const mobileNav = document.querySelector('.mobile-bottom-nav');
        const desktopSidebar = document.querySelector('.sidebar');
        const container = document.querySelector('.container');
        
        if (window.innerWidth <= 768) {
            if (mobileNav) mobileNav.style.display = 'flex';
            if (desktopSidebar) desktopSidebar.style.display = 'none';
            if (container) container.style.paddingBottom = '60px';
        } else {
            if (mobileNav) mobileNav.style.display = 'none';
            if (desktopSidebar) desktopSidebar.style.display = 'block';
            if (container) container.style.paddingBottom = '0';
        }
    }
    
    handleResponsiveLayout();
    window.addEventListener('resize', handleResponsiveLayout);
    
    // Start auto-refresh balance every 5 seconds
    balanceRefreshInterval = setInterval(refreshBalance, 2000);
    setTimeout(refreshBalance, 1000);
    
    // Initialize sounds on page load
    setTimeout(() => {
        initAudioContext();
        initSounds();
    }, 500);
    
    // If user has pending request, start auto-check
    if (wasPendingOnLoad) {
        // Start checking immediately
        checkPendingRequests();
        // Set up interval for continuous checking
        pendingCheckInterval = setInterval(checkPendingRequests, 2000);
    }
});

// Clean up intervals when page unloads
window.addEventListener('beforeunload', function() {
    if (pendingCheckInterval) clearInterval(pendingCheckInterval);
    if (balanceRefreshInterval) clearInterval(balanceRefreshInterval);
});
</script>

<?php include '../includes/user_auto_refresh.php'; ?>

</body>
</html>