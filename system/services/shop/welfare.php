<?php
require '../../../includes/config.php';
require '../../../includes/site_control.php';

$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user data
$user_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get user balance
$user_balance = $user['balance'] ?? 0;

// Check for pending requests (excluding welfare)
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

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle AJAX request for order details
if (isset($_GET['ajax']) && isset($_GET['view_order'])) {
    $order_id = intval($_GET['view_order']);
    $details_stmt = $db->prepare("
        SELECT woi.*, wi.item_name 
        FROM welfare_order_items woi 
        JOIN welfare_items wi ON woi.item_id = wi.id 
        WHERE woi.order_id = ?
    ");
    $details_stmt->bind_param("i", $order_id);
    $details_stmt->execute();
    $details_result = $details_stmt->get_result();
    $order_details = $details_result->fetch_all(MYSQLI_ASSOC);
    
    if (!empty($order_details)) {
        ?>
        <div class="order-details">
            <h3>
                <span class="lang-sinhala">ඇණවුම් විස්තර - #<?= $order_id ?></span>
                <span class="lang-english">Order Details - #<?= $order_id ?></span>
            </h3>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><span class="lang-sinhala">භාණ්ඩය</span><span class="lang-english">Item</span></th>
                            <th><span class="lang-sinhala">ප්‍රමාණය</span><span class="lang-english">Quantity</span></th>
                            <th><span class="lang-sinhala">කඩේ මිල</span><span class="lang-english">Store Price</span></th>
                            <th><span class="lang-sinhala">අපේ මිල</span><span class="lang-english">MAC Price</span></th>
                            <th><span class="lang-sinhala">මුළු මිල</span><span class="lang-english">Total</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $order_total = 0;
                        foreach ($order_details as $item): 
                            $item_total = $item['mac_price'] * $item['quantity'];
                            $order_total += $item_total;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($item['item_name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>LKR <?= number_format($item['store_price'], 2) ?></td>
                            <td>LKR <?= number_format($item['mac_price'], 2) ?></td>
                            <td>LKR <?= number_format($item_total, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="4" style="text-align: right;">
                                <span class="lang-sinhala">මුළු මිල:</span>
                                <span class="lang-english">Total Amount:</span>
                            </td>
                            <td><strong>LKR <?= number_format($order_total, 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
    exit();
}

// Handle Order Submission
if (isset($_POST['place_order']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid security token / ආරක්ෂක ටෝකනය වලංගු නොවේ";
        header("Location: welfare.php");
        exit();
    }

    $total = filter_var($_POST['total_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    
    // Validate total amount
    if ($total <= 0) {
        $_SESSION['error'] = "Invalid order amount / වලංගු නොවන ඇණවුම් මුදලකි";
        header("Location: welfare.php");
        exit();
    }

    // Check user balance
    if ($user_balance < $total) {
        $_SESSION['error'] = "Insufficient balance for this order / මෙම ඇණවුම සඳහා ප්‍රමාණවත් ඉතිරියක් නොමැත";
        header("Location: welfare.php");
        exit();
    }

    // Start transaction
    $db->begin_transaction();

    try {
        // Insert into orders
        $stmt = $db->prepare("INSERT INTO welfare_orders (user_id, total, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("id", $user_id, $total);
        $stmt->execute();
        $order_id = $stmt->insert_id;

        // Process only items with quantity > 0
        $item_ids = $_POST['item_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $store_prices = $_POST['store_price'] ?? [];
        $mac_prices = $_POST['mac_price'] ?? [];
        
        $items_processed = 0;
        
        foreach ($item_ids as $index => $item_id) {
            $quantity = intval($quantities[$index] ?? 0);
            
            // Only process if quantity > 0 and all required data exists
            if ($quantity > 0 && isset($store_prices[$index]) && isset($mac_prices[$index])) {
                $item_id = intval($item_id);
                $store_price = floatval($store_prices[$index]);
                $mac_price = floatval($mac_prices[$index]);
                $profit = $store_price - $mac_price;

                // Insert order item
                $stmt = $db->prepare("INSERT INTO welfare_order_items (order_id, item_id, quantity, store_price, mac_price, profit) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiddd", $order_id, $item_id, $quantity, $store_price, $mac_price, $profit);
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert order item / ඇණවුම් අයිතමය ඇතුළත් කිරීමට නොහැකි විය");
                }
                $items_processed++;

                // Update stock
                $stmt = $db->prepare("UPDATE welfare_items SET stock = stock - ? WHERE id = ? AND stock >= ?");
                $stmt->bind_param("iii", $quantity, $item_id, $quantity);
                $stmt->execute();
                
                if ($stmt->affected_rows === 0) {
                    throw new Exception("Insufficient stock for item ID / අයිතමය සඳහා ප්‍රමාණවත් තොගයක් නොමැත: $item_id");
                }
            }
        }
        
        // Check if at least one item was processed
        if ($items_processed === 0) {
            throw new Exception("No valid items in order / ඇණවුමේ වලංගු අයිතම නොමැත");
        }

        // Deduct from user balance
        $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
        $stmt->bind_param("did", $total, $user_id, $total);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception("Balance deduction failed / ශේෂය අඩු කිරීම අසාර්ථක විය");
        }

        $db->commit();
        $_SESSION['success'] = "Your order has been placed successfully! Order ID: #$order_id / ඔබගේ ඇණවුම සාර්ථකව ඉදිරිපත් කරන ලදී! ඇණවුම් අංකය: #$order_id";
        header("Location: welfare.php");
        exit();
    } catch (Exception $e) {
        $db->rollback();
        error_log("Order processing error: " . $e->getMessage());
        $_SESSION['error'] = "Order failed: " . $e->getMessage();
        header("Location: welfare.php");
        exit();
    }
}

// Get user orders for history
$orders_stmt = $db->prepare("
    SELECT wo.*, 
           COUNT(woi.id) as item_count,
           SUM(woi.quantity) as total_quantity
    FROM welfare_orders wo 
    LEFT JOIN welfare_order_items woi ON wo.id = woi.order_id 
    WHERE wo.user_id = ? 
    GROUP BY wo.id 
    ORDER BY wo.created_at DESC
");
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$user_orders = $orders_result->fetch_all(MYSQLI_ASSOC);

// Get items (only active)
$items_res = $db->query("SELECT * FROM welfare_items WHERE status = 1 ORDER BY item_name");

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
    <title>MACINTERNAL - Welfare Shop / සුභසාධන වෙළදසැල</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="icon" type="image/png" href="../../assets/images/tl.png">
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


        #welfareProfitBreakdown {
    background-color: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e0e0e0;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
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
            overflow-y: auto;
        }
        
        /* Cards */
        .card {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 20px;
        }

        /* Add this to your CSS */
#sticky-table-header {
    transition: all 0.3s ease;
}

/* Ensure table container has relative positioning for proper calculations */
.table-container {
    position: relative;
}

/* Make sure the original table header is visible when not sticky */
.data-table thead th {
    background-color: var(--dark-color);
}

/* Mobile adjustments for sticky header */
@media (max-width: 768px) {
    #sticky-table-header {
        display: none !important; /* Hide sticky header on mobile if needed */
    }
    
    /* You might want to disable sticky header on mobile */
    .data-table th {
        position: sticky;
        top: 70px; /* Just below main header */
        z-index: 10;
    }
}
        
        .card h3 {
            margin: 0 0 15px 0;
            color: var(--dark-color);
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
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
        
        .pending-alert {
            background: linear-gradient(135deg, #ffeaa7, #fdcdffff);
            color: var(--warning-color);
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid var(--warning-color);
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .tab {
            padding: 12px 25px;
            cursor: pointer;
            background-color: var(--light-color);
            border: 1px solid var(--border-color);
            border-bottom: none;
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 14px;
        }
        
        .tab.active {
            background-color: white;
            border-color: var(--primary-color);
            color: var(--primary-color);
            border-bottom: 2px solid white;
            margin-bottom: -1px;
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Back Button Styles */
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

/* For mobile */
@media (max-width: 768px) {
    .back-btn {
        padding: 8px 16px;
        font-size: 13px;
    }
    
    .back-button-container {
        margin-bottom: 15px;
    }
}

/* Add this to your existing CSS */
.data-table th:nth-child(6), 
.data-table td:nth-child(6) {
    min-width: 100px; /* Select column width */
}

.data-table th:nth-child(7), 
.data-table td:nth-child(7) {
    min-width: 120px; /* Quantity column width */
}

/* Style for the checkbox */
.item-check {
    transform: scale(1.5);
    cursor: pointer;
    margin: 0 auto;
    display: block;
}

.item-select {
    text-align: center;
    padding: 5px;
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
        
        .data-table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .total-row {
            background-color: var(--light-color);
            font-weight: bold;
        }
        
        /* Form Elements */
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
        
        input[type="number"] {
            width: 80px;
            padding: 8px 10px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            text-align: center;
            font-family: 'Iskoola Pota', Arial, sans-serif;
        }
        
        input[type="number"]:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(24, 118, 97, 0.1);
        }
        
        .item-select {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        input[type="checkbox"] {
            transform: scale(1.2);
            cursor: pointer;
        }
        
        .qty[readonly] {
            background-color: #f5f5f5;
            color: #666;
            cursor: not-allowed;
        }
        
        /* Button Styling */
        .btn {
            padding: 12px 24px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Iskoola Pota', Arial, sans-serif;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            background-color: #156c5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .btn-secondary {
            background-color: var(--dark-color);
        }
        
        .btn-secondary:hover {
            background-color: #1a252f;
        }
        
        /* Total Summary */
        .total-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .total-box {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
        }

        /* Add these mobile-specific styles */
@media (max-width: 768px) {
    .table-container {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        touch-action: pan-x;
        margin: 15px -10px;
        border-radius: 0;
        border-left: none;
        border-right: none;
        width: calc(100% + 20px);
        left: -10px;
        position: relative;
    }
    
    .data-table {
        min-width: 800px; /* Ensure table is wide enough */
    }
    
    .data-table th,
    .data-table td {
        padding: 10px 8px !important;
        font-size: 12px !important;
        white-space: nowrap;
        min-width: 80px;
    }
    
    /* Make form elements larger on mobile */
    .item-check {
        transform: scale(1.4);
        margin: 0 auto;
        display: block;
    }
    
    .qty {
        width: 70px !important;
        padding: 12px !important;
        font-size: 14px !important;
        min-height: 44px; /* Minimum touch target size */
    }
    
    /* Sticky header for mobile */
    #sticky-header-container-mobile {
        position: fixed;
        top: 70px; /* Below main header */
        left: 0;
        right: 0;
        z-index: 99;
        background-color: #2c3e50;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        display: none;
    }
    
    #sticky-table-header-mobile {
        margin: 0;
        padding: 0;
        border-collapse: collapse;
        min-width: 800px;
    }
    
    #sticky-table-header-mobile th {
        background-color: #2c3e50 !important;
        color: white !important;
        padding: 8px 10px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        white-space: nowrap !important;
        border: none !important;
        min-width: 80px;
    }
    
    /* Adjust card padding on mobile */
    .card {
        padding: 15px 10px;
    }
    
    /* Make totals more visible */
    .total-summary {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .total-box {
        padding: 15px;
    }
    
    .total-amount {
        font-size: 18px;
    }
    
    /* Improve button touch targets */
    .btn {
        padding: 12px 20px;
        font-size: 14px;
        min-height: 44px;
    }
}

/* Desktop styles */
@media (min-width: 769px) {
    #sticky-header-container {
        position: fixed;
        top: 70px;
        left: 0;
        right: 0;
        z-index: 99;
        background-color: #2c3e50;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        overflow-x: auto;
        display: none;
    }
    
    #sticky-table-header {
        margin: 0;
        padding: 0;
        border-collapse: collapse;
    }
    
    #sticky-table-header th {
        background-color: #2c3e50 !important;
        color: white !important;
        padding: 10px 15px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        white-space: nowrap !important;
        border: none !important;
    }
}
        
        .total-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }


        
        
        .total-amount {
            font-size: 22px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            animation: modalSlide 0.3s ease;
        }
        
        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal h3 {
            margin-bottom: 20px;
            color: var(--dark-color);
        }
        
        .modal-content {
            margin: 20px 0;
        }
        
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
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

        /* Add this to your existing CSS */
#sticky-header-container {
    position: fixed;
    top: 70px; /* Height of main header */
    left: 0;
    right: 0;
    z-index: 99;
    background-color: #2c3e50;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    display: none;
}

#sticky-table-header {
    margin: 0;
    padding: 0;
    border-collapse: collapse;
}

#sticky-table-header th {
    background-color: #2c3e50 !important;
    color: white !important;
    padding: 10px 15px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    white-space: nowrap !important;
    border: none !important;
}

/* Mobile specific adjustments */
@media (max-width: 768px) {
    #sticky-header-container {
        top: 70px; /* Adjust based on your main header height */
    }
    
    #sticky-table-header th {
        padding: 8px 10px !important;
        font-size: 11px !important;
        min-width: 80px;
    }
    
    .table-container {
        -webkit-overflow-scrolling: touch;
        touch-action: pan-x;
    }
}

/* Desktop adjustments */
@media (min-width: 769px) {
    #sticky-header-container {
        top: 70px;
    }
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
            
            .sidebar {
                display: none;
            }
            
            .mobile-bottom-nav {
                display: flex;
                justify-content: space-around;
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
        }
        
        @media (max-width: 768px) {
            .total-summary {
                grid-template-columns: 1fr;
            }
            
            .data-table {
                min-width: 100%;
            }
            
            .data-table th,
            .data-table td {
                padding: 10px;
                font-size: 12px;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                margin-right: 0;
                margin-bottom: 5px;
                border-radius: 8px;
            }
            
            .modal {
                width: 95%;
                padding: 20px;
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
            
            .card {
                padding: 15px;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .mobile-nav-item span:first-child {
                font-size: 14px;
            }
            
            .mobile-nav-item .lang-sinhala,
            .mobile-nav-item .lang-english {
                font-size: 8px;
            }
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php include '../../../includes/closed_site.php' ?>
    
    <div class="header">
        <div class="logo-container">
            <div class="logo-background"></div>
            <h1>MACINTERNAL - <?php echo htmlspecialchars($user['username']); ?></h1>
        </div>
        <div>
            <div class="balance" id="currentBalance">LKR <?php echo number_format($user_balance, 2); ?></div>
            <br>
            <div class="language-toggle" onclick="toggleLanguage()">සිං/EN</div>
        </div>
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
            <!-- Add this right after the messages section in your main-content div -->
<div class="back-button-container">
    <a href="../shops.php" class="back-btn">
        <span>←</span>
        <span class="lang-sinhala">ආපසු </span>
        <span class="lang-english">Back to Shops</span>
    </a>
</div>

            <div class="card">
                <h3><span>🛍️</span> <span class="lang-sinhala">සුභසාධන වෙළදසැල</span><span class="lang-english">Welfare Shop</span></h3>
                
                <div id="balanceError" class="error" style="display: none;">
                    <span class="lang-sinhala">ඔබගේ ශේෂය ප්‍රමාණවත් නොවේ. කරුණාකර ඔබගේ ඇණවුම් මුදල ඔබගේ ශේෂයට වඩා අඩු කරන්න.</span>
                    <span class="lang-english">Your balance is insufficient. Please reduce your order amount below your balance.</span>
                </div>
                
                <div class="tabs">
                    <div class="tab active" data-tab="shop">
                        <span class="lang-sinhala">🛒 සාප්පු කිරීම</span>
                        <span class="lang-english">🛒 Shopping</span>
                    </div>
                    <div class="tab" data-tab="history">
                        <span class="lang-sinhala">📋 මගේ ඇණවුම්</span>
                        <span class="lang-english">📋 My Orders</span>
                    </div>
                </div>
                
                <!-- Shop Tab -->
                <div class="tab-content active" id="shop-tab">
                    <form method="POST" id="orderForm" <?php echo $has_pending_request ? 'onsubmit="return false;"' : ''; ?>>
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="place_order" value="1">
                        
                        <div class="table-container">
                            <!-- Update the table header and structure -->
`                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th><span class="lang-sinhala">තෝරන්න</span><span class="lang-english">Select</span></th>
                                                    <th><span class="lang-sinhala">ප්‍රමාණය</span><span class="lang-english">Quantity</span></th>
                                                    <th><span class="lang-sinhala">භාණ්ඩය</span><span class="lang-english">Item</span></th>
                                                    <th><span class="lang-sinhala">කඩේ මිල</span><span class="lang-english">Store Price</span></th>
                                                    <th><span class="lang-sinhala">අපේ මිල</span><span class="lang-english">MAC Price</span></th>
                                                    <th><span class="lang-sinhala">ලාභය</span><span class="lang-english">Profit</span></th>
                                                    <th><span class="lang-sinhala">තොග</span><span class="lang-english">Stock</span></th>  
                                                    <th><span class="lang-sinhala">මුළු මිල</span><span class="lang-english">Total</span></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($row = $items_res->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="item-select">
                                                            <input type="checkbox" class="item-check" <?php echo $has_pending_request ? 'disabled' : ''; ?>>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="quantity[]" min="0" max="<?= $row['stock'] ?>" value="" class="qty" readonly <?php echo $has_pending_request ? 'disabled' : ''; ?>>
                                                    </td>
                                                    
                                                    <td><?= htmlspecialchars($row['item_name']) ?></td>
                                                    <td>LKR <?= number_format($row['store_price'], 2) ?></td>
                                                    <td>LKR <?= number_format($row['mac_price'], 2) ?></td>
                                                    <td>LKR <?= number_format($row['store_price'] - $row['mac_price'], 2) ?></td>
                                                    <td><?= $row['stock'] ?></td>

                                                    
                                                    <td class="item-total">0.00</td>
                                                    <input type="hidden" name="item_id[]" value="<?= $row['id'] ?>">
                                                    <input type="hidden" name="store_price[]" value="<?= $row['store_price'] ?>">
                                                    <input type="hidden" name="mac_price[]" value="<?= $row['mac_price'] ?>">
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                                </div>
                         <form>
                     <dive>  
                        <div class="total-summary">
                            <div class="total-box">
                                <div class="total-label">
                                    <span class="lang-sinhala">කඩේ මුළු මිල</span>
                                    <span class="lang-english">Store Total</span>
                                </div>
                                <div class="total-amount">
                                    LKR <span id="storeTotalAmount">0.00</span>
                                </div>
                            </div>
                            
                            <div class="total-box">
                                <div class="total-label">
                                    <span class="lang-sinhala">අපේ මුළු මිල</span>
                                    <span class="lang-english">MAC Total</span>
                                </div>
                                <div class="total-amount">
                                    LKR <span id="macTotalAmount">0.00</span>
                                </div>
                            </div>
                            
                            <div class="total-box">
                                <div class="total-label">
                                    <span class="lang-sinhala">මුළු ලාභය</span>
                                    <span class="lang-english">Total Profit</span>
                                </div>
                                <div class="total-amount">
                                    LKR <span id="profitTotalAmount">0.00</span>
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" name="total_amount" id="total_amount_input" value="0">
                        
                        <div id="formError" class="error" style="display: none;">
                            <span class="lang-sinhala">කරුණාකර අවම වශයෙන් එක් භාණ්ඩයක් හෝ තෝරන්න (ප්‍රමාණය > 0)</span>
                            <span class="lang-english">Please select at least one item with quantity greater than 0</span>
                        </div>
                        
                        <button type="button" id="submitBtn" class="btn" disabled <?php echo ($user_balance <= 0 || $has_pending_request) ? 'disabled' : ''; ?>>
                            <span class="lang-sinhala">✅ ඇණවුම් කරන්න</span>
                            <span class="lang-english">✅ Place Order</span>
                        </button>
                        
                        <?php if ($user_balance <= 0): ?>
                            <div class="error" style="margin-top: 15px;">
                                <span class="lang-sinhala">ගනුදෙනු කිරීමට ඉතිරිය නොමැත</span>
                                <span class="lang-english">No balance available for transaction</span>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- History Tab -->
                <div class="tab-content" id="history-tab">
                    <?php if (empty($user_orders)): ?>
                        <div style="text-align: center; padding: 30px; color: #666;">
                            <span class="lang-sinhala">📭 ඔබගේ ඇණවුම් නොමැත</span>
                            <span class="lang-english">📭 You have no orders</span>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><span class="lang-sinhala">ඇණවුම් අංකය</span><span class="lang-english">Order ID</span></th>
                                        <th><span class="lang-sinhala">දිනය</span><span class="lang-english">Date</span></th>
                                        <th><span class="lang-sinhala">මුළු මිල</span><span class="lang-english">Total Amount</span></th>
                                        <th><span class="lang-sinhala">භාණ්ඩ</span><span class="lang-english">Items</span></th>
                                        <th><span class="lang-sinhala">තත්වය</span><span class="lang-english">Status</span></th>
                                        <th><span class="lang-sinhala">ක්‍රියා</span><span class="lang-english">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_orders as $order): ?>
                                    <tr>
                                        <td>#<?= $order['id'] ?></td>
                                        <td><?= date('Y-m-d H:i', strtotime($order['created_at'])) ?></td>
                                        <td>LKR <?= number_format($order['total'], 2) ?></td>
                                        <td><?= $order['item_count'] ?> <span class="lang-sinhala">භාණ්ඩ</span><span class="lang-english">items</span> (<?= $order['total_quantity'] ?> <span class="lang-sinhala">කෑලි</span><span class="lang-english">pcs</span>)</td>
                                        <td>
                                            <?php 
                                            $status_class = 'status-' . $order['status'];
                                            if ($order['status'] == 'pending') {
                                                $status_text_si = 'පොරොත්තුවෙන්';
                                                $status_text_en = 'Pending';
                                            } elseif ($order['status'] == 'approved') {
                                                $status_text_si = 'අනුමතයි';
                                                $status_text_en = 'Approved';
                                            } else {
                                                $status_text_si = 'ප්‍රතික්ෂේපයි';
                                                $status_text_en = 'Rejected';
                                            }
                                            ?>
                                            <span class="status-badge <?= $status_class ?>">
                                                <span class="lang-sinhala"><?= $status_text_si ?></span>
                                                <span class="lang-english"><?= $status_text_en ?></span>
                                            </span>
                                        </td>
                        <td>
                            <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                <a href="javascript:void(0);" onclick="viewOrderDetails(<?= $order['id'] ?>)" class="btn" style="padding: 5px 10px; font-size: 12px;">
                                    <span class="lang-sinhala">👁️ බලන්න</span>
                                    <span class="lang-english">👁️ View</span>
                                </a>
                                <?php if ($order['status'] == 'approved'): ?>
                                <a href="welfare_receipt_html.php?order_id=<?= $order['id'] ?>" target="_blank" class="btn" style="padding: 5px 10px; font-size: 12px; background-color: #28a745;">
                                    <span class="lang-sinhala">🧾 රසීතුව</span>
                                    <span class="lang-english">🧾 Receipt</span>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div id="orderDetailsContainer"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    


    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="confirmationModal">
        <div class="modal">
            <h3>
                <span class="lang-sinhala">✅ ඇණවුම තහවුරු කරන්න</span>
                <span class="lang-english">✅ Confirm Order</span>
            </h3>
            <div class="modal-content">
                <p>
                    <span class="lang-sinhala">මෙම ඇණවුම නැවත වෙනස් කිරීමට අපහසු බැවින් නැවත පරීක්ෂා කර බලා තහවුරු කිරීමට කාරුණික වන්න</span>
                    <span class="english">Please check and confirm again as this order is difficult to change.</span>
                </p>
                <br>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span class="lang-sinhala">මුළු මුදල:</span>
                        <span class="lang-english">Total Amount:</span>
                        <strong>LKR <span id="modalTotalAmount">0.00</span></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span class="lang-sinhala">වත්මන් ශේෂය:</span>
                        <span class="lang-english">Current Balance:</span>
                        <strong>LKR <span id="modalBalanceAmount"><?= number_format($user_balance, 2) ?></span></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: var(--primary-color);">
                        <span class="lang-sinhala">නව ශේෂය:</span>
                        <span class="lang-english">New Balance:</span>
                        <strong>LKR <span id="modalNewBalanceAmount"><?= number_format($user_balance, 2) ?></span></strong>
                    </div>
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" id="cancelBtn">
                    <span class="lang-sinhala">↩️ නැවත පරීක්ෂා කරන්න</span>
                    <span class="lang-english">↩️ Check Again</span>
                </button>
                <button class="btn" id="confirmBtn">
                    <span class="lang-sinhala">✅ තහවුරු කරන්න</span>
                    <span class="lang-english">✅ Confirm</span>
                </button>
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
        
        document.querySelectorAll('.lang-sinhala').forEach(el => {
            el.style.display = currentLanguage === 'sinhala' ? 'inline' : 'none';
        });
        
        document.querySelectorAll('.lang-english').forEach(el => {
            el.style.display = currentLanguage === 'english' ? 'inline' : 'none';
        });
        
        // Update sticky header language if it exists
        updateStickyHeaderLanguage();
    }

    // Update sticky header language
    function updateStickyHeaderLanguage() {
        const stickyHeader = document.getElementById('sticky-table-header') || 
                            document.getElementById('sticky-table-header-mobile');
        if (stickyHeader) {
            stickyHeader.querySelectorAll('.lang-sinhala').forEach(el => {
                el.style.display = currentLanguage === 'sinhala' ? 'inline' : 'none';
            });
            
            stickyHeader.querySelectorAll('.lang-english').forEach(el => {
                el.style.display = currentLanguage === 'english' ? 'inline' : 'none';
            });
        }
    }

    // Add this function to your existing JavaScript
function calculateWelfareProfit() {
    const earningsContainer = document.getElementById('welfareProfitBreakdown');
    if (!earningsContainer) return;
    
    let totalProfit = 0;
    let selectedItems = 0;
    
    // Calculate total profit from selected items
    document.querySelectorAll('.item-check').forEach((checkbox, index) => {
        if (checkbox.checked) {
            const quantity = parseInt(document.querySelectorAll('.qty')[index].value) || 0;
            const storePrice = parseFloat(document.getElementsByName('store_price[]')[index].value);
            const macPrice = parseFloat(document.getElementsByName('mac_price[]')[index].value);
            
            if (quantity > 0) {
                totalProfit += (storePrice - macPrice) * quantity;
                selectedItems++;
            }
        }
    });
    
    if (selectedItems > 0 && totalProfit > 0) {
        // Calculate distribution (same as dashboard.php)
        const customerPersonal = totalProfit * 0.30;
        const referrerGroup = totalProfit * 0.15;
        const familyIncome = totalProfit * 0.20;
        
        earningsContainer.innerHTML = `
            <h3 class="lang-sinhala">ලාභ බෙදීම් විස්තර</h3>
            <h3 class="lang-english">Profit Distribution Details</h3>
            <div style="margin-top: 10px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 13px;">
                    <span class="lang-sinhala">මුළු ලාභය:</span>
                    <span class="lang-english">Total Profit:</span>
                    <span>LKR ${totalProfit.toFixed(2)}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                    <span class="lang-sinhala">පෞද්ගලික ආදායම (30%):</span>
                    <span class="lang-english">Personal Income (30%):</span>
                    <span>LKR ${customerPersonal.toFixed(2)}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                    <span class="lang-sinhala">කණ්ඩායම් ආදායම (15%):</span>
                    <span class="lang-english">Group Income (15%):</span>
                    <span>LKR ${referrerGroup.toFixed(2)}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; color: #666;">
                    <span class="lang-sinhala">පව්ල් අදායම (20%):</span>
                    <span class="lang-english">Family Income (20%):</span>
                    <span>LKR ${familyIncome.toFixed(2)}</span>
                </div>
            </div>
        `;
        earningsContainer.style.display = 'block';
    } else {
        earningsContainer.style.display = 'none';
    }
}

// Create the profit breakdown container
function createProfitBreakdown() {
    const form = document.querySelector('.tab-content.active form');
    if (!form) return;
    
    // Check if it already exists
    if (document.getElementById('welfareProfitBreakdown')) return;
    
    const profitBreakdown = document.createElement('div');
    profitBreakdown.id = 'welfareProfitBreakdown';
    profitBreakdown.className = 'card';
    profitBreakdown.style.display = 'none';
    profitBreakdown.style.marginTop = '15px';
    
    // Insert after the total-summary or before the submit button
    const totalSummary = form.querySelector('.total-summary');
    const submitBtn = form.querySelector('#submitBtn');
    
    if (totalSummary) {
        totalSummary.parentNode.insertBefore(profitBreakdown, totalSummary.nextSibling);
    } else if (submitBtn) {
        submitBtn.parentNode.insertBefore(profitBreakdown, submitBtn);
    } else {
        form.appendChild(profitBreakdown);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Create the profit breakdown container
    createProfitBreakdown();
    
    // Add event listeners to checkboxes and quantity inputs
    document.querySelectorAll('.item-check').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            setTimeout(calculateWelfareProfit, 100);
        });
    });
    
    document.querySelectorAll('.qty').forEach(input => {
        input.addEventListener('input', function() {
            setTimeout(calculateWelfareProfit, 100);
        });
    });
    
    // Initial calculation
    setTimeout(calculateWelfareProfit, 300);
});

// Also update your existing updateTotals function
function updateTotals() {
    // ... your existing updateTotals code ...
    
    // Also calculate profit breakdown
    calculateWelfareProfit();
}

    

    // Initialize everything
    document.addEventListener('DOMContentLoaded', function() {
        toggleLanguage();
        hideOutOfStockItems();
        initializeEventListeners();
        initializeStickyHeader();
        
        window.addEventListener('scroll', handleStickyHeader);
        window.addEventListener('resize', function() {
            setTimeout(initializeStickyHeader, 100);
            handleResponsiveLayout();
        });
        
        // Initial setup
        setTimeout(() => {
            handleStickyHeader();
            updateTotals();
        }, 500);
        
        // Start auto-refresh
        setInterval(refreshWelfareBalance, 2000);
        setTimeout(refreshWelfareBalance, 1000);
        
        // Start checking pending requests
        setInterval(checkPendingRequests, 5000);
        
        handleResponsiveLayout();
    });

    // Initialize sticky header based on device
    function initializeStickyHeader() {
        const isMobile = window.innerWidth <= 768;
        
        // Remove existing sticky headers
        const existingDesktop = document.getElementById('sticky-header-container');
        const existingMobile = document.getElementById('sticky-header-container-mobile');
        if (existingDesktop) existingDesktop.remove();
        if (existingMobile) existingMobile.remove();
        
        const tableContainer = document.querySelector('.table-container');
        if (!tableContainer) return;
        
        const table = tableContainer.querySelector('.data-table');
        if (!table) return;
        
        const thead = table.querySelector('thead');
        if (!thead) return;
        
        const headerRow = thead.querySelector('tr');
        if (!headerRow) return;
        
        // Get main header height
        const mainHeader = document.querySelector('.header');
        const mainHeaderHeight = mainHeader ? mainHeader.offsetHeight : 70;
        
        // Clone header row
        const stickyHeader = headerRow.cloneNode(true);
        const containerId = isMobile ? 'sticky-header-container-mobile' : 'sticky-header-container';
        const headerId = isMobile ? 'sticky-table-header-mobile' : 'sticky-table-header';
        
        stickyHeader.id = headerId;
        
        // Create container
        const stickyContainer = document.createElement('div');
        stickyContainer.id = containerId;
        stickyContainer.style.cssText = `
            position: fixed;
            top: ${mainHeaderHeight}px;
            left: 0;
            right: 0;
            z-index: 99;
            background-color: #2c3e50;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            display: none;
        `;
        
        // Create table for sticky header
        const stickyTable = document.createElement('table');
        stickyTable.style.cssText = `
            border-collapse: collapse;
            margin: 0;
            padding: 0;
            min-width: ${table.offsetWidth}px;
        `;
        
        stickyTable.appendChild(stickyHeader);
        stickyContainer.appendChild(stickyTable);
        document.body.appendChild(stickyContainer);
        
        // Style the cells
        const stickyCells = stickyHeader.querySelectorAll('th');
        stickyCells.forEach(cell => {
            cell.style.cssText = `
                background-color: #2c3e50 !important;
                color: white !important;
                padding: ${isMobile ? '8px 10px' : '10px 15px'} !important;
                font-size: ${isMobile ? '11px' : '13px'} !important;
                font-weight: 600 !important;
                text-align: left !important;
                border: none !important;
                white-space: nowrap !important;
                min-width: ${isMobile ? '80px' : 'auto'};
            `;
        });
        
        // Update language display
        updateStickyHeaderLanguage();
        
        // Store data
        window.stickyHeaderData = {
            stickyContainer: stickyContainer,
            stickyTable: stickyTable,
            tableContainer: tableContainer,
            table: table,
            mainHeaderHeight: mainHeaderHeight,
            isMobile: isMobile,
            isSticky: false
        };
        
        // Sync horizontal scroll
        tableContainer.addEventListener('scroll', function() {
            if (stickyContainer.style.display === 'block') {
                stickyContainer.scrollLeft = this.scrollLeft;
            }
        });
        
        stickyContainer.addEventListener('scroll', function() {
            tableContainer.scrollLeft = this.scrollLeft;
        });
    }

    // Handle scroll to show/hide sticky header
    function handleStickyHeader() {
        if (!window.stickyHeaderData) return;
        
        const { stickyContainer, tableContainer, mainHeaderHeight, isMobile } = window.stickyHeaderData;
        const scrollY = window.pageYOffset;
        
        const tableRect = tableContainer.getBoundingClientRect();
        const tableTop = tableRect.top + scrollY;
        const tableBottom = tableTop + tableContainer.offsetHeight;
        
        // Calculate if we should show sticky header
        const shouldShowSticky = scrollY + mainHeaderHeight >= tableTop && 
                                 scrollY + mainHeaderHeight < tableBottom - 50;
        
        if (shouldShowSticky && !window.stickyHeaderData.isSticky) {
            // Show sticky header
            stickyContainer.style.display = 'block';
            
            // Update width
            window.stickyHeaderData.stickyTable.style.minWidth = `${window.stickyHeaderData.table.offsetWidth}px`;
            
            // Position it correctly
            if (isMobile) {
                // On mobile, make it full width
                stickyContainer.style.left = '0';
                stickyContainer.style.right = '0';
                stickyContainer.style.width = '100%';
            } else {
                // On desktop, align with table container
                const tableContainerRect = tableContainer.getBoundingClientRect();
                stickyContainer.style.left = `${tableContainerRect.left}px`;
                stickyContainer.style.width = `${tableContainerRect.width}px`;
            }
            
            // Sync scroll position
            stickyContainer.scrollLeft = tableContainer.scrollLeft;
            
            window.stickyHeaderData.isSticky = true;
            
        } else if (!shouldShowSticky && window.stickyHeaderData.isSticky) {
            // Hide sticky header
            stickyContainer.style.display = 'none';
            window.stickyHeaderData.isSticky = false;
        }
        
        // Update while scrolling
        if (window.stickyHeaderData.isSticky) {
            // Keep syncing scroll
            stickyContainer.scrollLeft = tableContainer.scrollLeft;
            
            // Update position for responsiveness
            if (isMobile) {
                stickyContainer.style.left = '0';
                stickyContainer.style.right = '0';
                stickyContainer.style.width = '100%';
            } else {
                const tableContainerRect = tableContainer.getBoundingClientRect();
                stickyContainer.style.left = `${Math.max(0, tableContainerRect.left)}px`;
                stickyContainer.style.width = `${Math.min(window.innerWidth, tableContainerRect.width)}px`;
            }
            
            // Update table width if changed
            window.stickyHeaderData.stickyTable.style.minWidth = `${window.stickyHeaderData.table.offsetWidth}px`;
        }
    }

    // Function to hide rows with stock <= 0
    function hideOutOfStockItems() {
        document.querySelectorAll('.data-table tbody tr').forEach(row => {
            const stockCell = row.querySelector('td:nth-child(7)');
            if (stockCell) {
                const stockText = stockCell.textContent.trim();
                const stock = parseInt(stockText);
                if (stock <= 0) {
                    row.style.display = 'none';
                }
            }
        });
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

    // Tab functionality
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabId + '-tab').classList.add('active');
            
            setTimeout(() => {
                initializeStickyHeader();
                handleStickyHeader();
            }, 100);
        });
    });

    // Initialize all event listeners
    function initializeEventListeners() {
        // Item selection and calculation
        document.querySelectorAll('.item-check').forEach((check, index) => {
            check.addEventListener('change', function() {
                const qtyInput = document.querySelectorAll('.qty')[index];
                const maxStock = parseInt(qtyInput.max);
                
                if (this.checked) {
                    const initialQuantity = maxStock > 0 ? Math.min(1, maxStock) : 0;
                    qtyInput.value = initialQuantity;
                    qtyInput.readOnly = false;
                    qtyInput.style.backgroundColor = '';
                    qtyInput.style.color = '';
                    
                    if (initialQuantity > 0) {
                        setTimeout(() => {
                            qtyInput.focus();
                            qtyInput.select();
                        }, 100);
                        
                        calculateItemTotal(index, initialQuantity);
                        updateTotals();
                    }
                } else {
                    qtyInput.value = 0;
                    qtyInput.readOnly = true;
                    qtyInput.style.backgroundColor = '#f5f5f5';
                    qtyInput.style.color = '#666';
                    calculateItemTotal(index, 0);
                    updateTotals();
                }
            });
        });

        // Quantity input handling
        document.querySelectorAll('.qty').forEach((qtyInput, index) => {
            qtyInput.addEventListener('input', function() {
                const max = parseInt(this.max);
                let value = parseInt(this.value) || 0;
                const checkbox = document.querySelectorAll('.item-check')[index];
                
                if (value > 0 && !checkbox.checked) {
                    checkbox.checked = true;
                    this.readOnly = false;
                    this.style.backgroundColor = '';
                    this.style.color = '';
                }
                
                if (value === 0 && checkbox.checked) {
                    checkbox.checked = false;
                    this.readOnly = true;
                    this.style.backgroundColor = '#f5f5f5';
                    this.style.color = '#666';
                }
                
                if (value > max) {
                    this.value = max;
                    value = max;
                }
                
                if (value < 0) {
                    this.value = 0;
                    value = 0;
                }
                
                calculateItemTotal(index, value);
                updateTotals();
            });
            
            // Mobile touch optimization
            if (window.innerWidth <= 768) {
                qtyInput.addEventListener('touchstart', function() {
                    this.style.fontSize = '16px';
                });
                
                qtyInput.addEventListener('blur', function() {
                    this.style.fontSize = '';
                });
            }
        });
    }

    // Calculate individual item total
    function calculateItemTotal(index, quantity) {
        const storePrice = parseFloat(document.getElementsByName('store_price[]')[index].value);
        const macPrice = parseFloat(document.getElementsByName('mac_price[]')[index].value);
        const itemTotal = macPrice * quantity;
        const totalCell = document.querySelectorAll('.item-total')[index];
        if (totalCell) {
            totalCell.textContent = itemTotal.toFixed(2);
        }
    }

    // Update all totals
    function updateTotals() {
        let macTotal = 0;
        let storeTotal = 0;
        let profitTotal = 0;
        
        const quantityInputs = document.getElementsByName('quantity[]');
        
        quantityInputs.forEach((input, index) => {
            const quantity = parseInt(input.value) || 0;
            if (quantity > 0) {
                const storePrice = parseFloat(document.getElementsByName('store_price[]')[index].value);
                const macPrice = parseFloat(document.getElementsByName('mac_price[]')[index].value);
                
                macTotal += macPrice * quantity;
                storeTotal += storePrice * quantity;
                profitTotal += (storePrice - macPrice) * quantity;
            }
        });
        
        document.getElementById('macTotalAmount').textContent = macTotal.toFixed(2);
        document.getElementById('storeTotalAmount').textContent = storeTotal.toFixed(2);
        document.getElementById('profitTotalAmount').textContent = profitTotal.toFixed(2);
        document.getElementById('total_amount_input').value = macTotal.toFixed(2);
        document.getElementById('modalTotalAmount').textContent = macTotal.toFixed(2);
        
        const userBalance = parseFloat(<?= $user_balance ?>);
        const newBalance = userBalance - macTotal;
        document.getElementById('modalNewBalanceAmount').textContent = newBalance.toFixed(2);
        
        validateForm(macTotal, userBalance);
    }

    // Form validation
    function validateForm(total, balance) {
        const formError = document.getElementById('formError');
        const balanceError = document.getElementById('balanceError');
        const submitBtn = document.getElementById('submitBtn');
        
        if (total <= 0) {
            formError.style.display = 'block';
            balanceError.style.display = 'none';
            submitBtn.disabled = true;
            return;
        }
        
        formError.style.display = 'none';
        
        if (total > balance) {
            balanceError.style.display = 'block';
            submitBtn.disabled = true;
        } else {
            balanceError.style.display = 'none';
            submitBtn.disabled = false;
        }
    }

    // Form submission
    document.getElementById('submitBtn').addEventListener('click', function() {
        const total = parseFloat(document.getElementById('total_amount_input').value);
        const balance = parseFloat(<?= $user_balance ?>);
        
        if (total <= 0 || total > balance) {
            return;
        }
        
        document.getElementById('confirmationModal').style.display = 'flex';
    });
    
    // Modal buttons
    document.getElementById('cancelBtn').addEventListener('click', function() {
        document.getElementById('confirmationModal').style.display = 'none';
    });
    
    document.getElementById('confirmBtn').addEventListener('click', function() {
        document.getElementById('orderForm').submit();
    });

    // View order details
    function viewOrderDetails(orderId) {
        $.ajax({
            url: window.location.pathname,
            type: 'GET',
            data: {
                view_order: orderId,
                ajax: true
            },
            success: function(response) {
                document.getElementById('orderDetailsContainer').innerHTML = response;
                document.getElementById('orderDetailsContainer').scrollIntoView({ behavior: 'smooth' });
            },
            error: function(xhr, status, error) {
                console.error('Error loading order details:', error);
                alert('Error loading order details');
            }
        });
    }
    

    // Auto-refresh balance
    function refreshWelfareBalance() {
        $.ajax({
            url: '../../../system/get_balance.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if(data.success && data.balance !== undefined) {
                    const newBalance = parseFloat(data.balance);
                    const balanceElement = document.getElementById('currentBalance');
                    if (balanceElement) {
                        balanceElement.textContent = 'LKR ' + newBalance.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                    
                    const modalBalance = document.getElementById('modalBalanceAmount');
                    const modalNewBalance = document.getElementById('modalNewBalanceAmount');
                    if (modalBalance) modalBalance.textContent = newBalance.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                    
                    if (modalNewBalance) {
                        const totalAmount = parseFloat(document.getElementById('total_amount_input').value) || 0;
                        const newBalanceAfterOrder = newBalance - totalAmount;
                        modalNewBalance.textContent = newBalanceAfterOrder.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                    
                    const total = parseFloat(document.getElementById('total_amount_input').value) || 0;
                    validateForm(total, newBalance);
                }
            },
            error: function(xhr, status, error) {
                console.error('Balance refresh failed:', error);
            }
        });
    }

    // Check pending requests
    function checkPendingRequests() {
        $.ajax({
            url: '../../../system/check_pending_requests.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if(data.success) {
                    const hadPending = <?php echo $has_pending_request ? 'true' : 'false'; ?>;
                    const hasPendingNow = data.has_pending;
                    
                    if(hadPending && !hasPendingNow) {
                        console.log('Pending request resolved, refreshing page...');
                        location.reload();
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Pending request check failed:', error);
            }
        });
    }

    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        const desktopHeader = document.getElementById('sticky-header-container');
        const mobileHeader = document.getElementById('sticky-header-container-mobile');
        if (desktopHeader) desktopHeader.remove();
        if (mobileHeader) mobileHeader.remove();
    });

    // Responsive layout handling
    function handleResponsiveLayout() {
        const mobileNav = document.querySelector('.mobile-bottom-nav');
        const desktopSidebar = document.querySelector('.sidebar');
        const container = document.querySelector('.container');
        const mainContent = document.querySelector('.main-content');
        
        if (window.innerWidth <= 1024) {
            if (mobileNav) mobileNav.style.display = 'flex';
            if (desktopSidebar) desktopSidebar.style.display = 'none';
            if (container) container.style.paddingBottom = '70px';
            if (mainContent) {
                mainContent.style.paddingLeft = '10px';
                mainContent.style.paddingRight = '10px';
            }
        } else {
            if (mobileNav) mobileNav.style.display = 'none';
            if (desktopSidebar) desktopSidebar.style.display = 'block';
            if (container) container.style.paddingBottom = '0';
            if (mainContent) {
                mainContent.style.paddingLeft = '20px';
                mainContent.style.paddingRight = '20px';
            }
        }
    }
</script>
    <?php include '../../../includes/user_auto_refresh.php'; ?>
</body>
</html>