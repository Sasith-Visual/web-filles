<?php
require '../../includes/config.php';
require '../../includes/site_control.php';

$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();
header('Content-Type: text/html; charset=utf-8');

// Only logged in users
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

require '../../includes/config.php';

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle form submission - ONLY if no pending requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$has_pending_request) {
    $bill_type = $db->real_escape_string(trim($_POST['bill_type']));
    $account_number = $db->real_escape_string(trim($_POST['account_number']));
    $amount = floatval(trim($_POST['amount']));
    
    // Validate inputs
    if (empty($bill_type) || empty($account_number) || empty($_POST['amount'])) {
        $_SESSION['error'] = "කරුණාකර සියලුම ක්ෂේත්ර පුරවන්න";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $_SESSION['error'] = "කරුණාකර වලංගු මුදල් ප්‍රමාණයක් ඇතුළත් කරන්න";
    } elseif ($amount > $user['balance']) {
        $_SESSION['error'] = "ඔබගේ ගිණුමේ පවතින ඉතිරිය ප්‍රමාණවත් නොවේ";
    } else {
        // Create a pending bill payment
        $stmt = $db->prepare("INSERT INTO bill_payments (user_id, bill_type, account_number, amount, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issd", $user_id, $bill_type, $account_number, $amount);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "ඔබගේ බිල් ගෙවීමේ ඉල්ලීම සාර්ථකව යොමු කරන ලදී. පරිපාලක අනුමැතිය බලාපොරොත්තු වන්න.";
            // Redirect to clear POST data
            header("Location: electric_bill.php");
            exit();
        } else {
            $_SESSION['error'] = "ගනුදෙනුව සැකසීමේ දෝෂයක්: " . $db->error;
        }
    }
}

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
    <title>MACINTERNAL - බිල්පත් ගෙවීම</title>
    <link rel="icon" type="image/png" href="../../assets/images/tl.png">

    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --dark-color: #333;
            --light-color: #f5f5f5;
            --danger-color: #dc3545;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Iskoola Pota', Arial, sans-serif;
            background-color: var(--light-color);
            color: #333;
            line-height: 1.6;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header h1 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        
        .balance {
            font-size: 1rem;
            font-weight: bold;
        }
        
        .container {
            padding: 15px;
        }
        
        .bill-form {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .bill-form h2 {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            margin-top: 10px;
        }
        
        button:disabled {
            background-color: #ccc;
        }
        
        .error, .success {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .error {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .bill-history {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .bill-history h2 {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }
        
        .history-table th, 
        .history-table td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .history-table th {
            background-color: var(--primary-color);
            color: white;
        }
        
        .history-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-approved {
            color: var(--success-color);
        }
        
        .status-rejected {
            color: var(--danger-color);
        }
        
        .status-pending {
            color: var(--warning-color);
        }
        
        .menu-button {
            display: block;
            background-color: var(--primary-color);
            color: white;
            padding: 10px;
            text-align: center;
            margin-bottom: 10px;
            border-radius: 5px;
            text-decoration: none;
        }
        
        .menu-button.logout {
            background-color: #6b050e;
        }
        
        /* Desktop styles */
        @media (min-width: 768px) {
            .header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 20px;
            }
            
            .header h1 {
                margin-bottom: 0;
                font-size: 1.5rem;
            }
            
            .container {
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
            }
            
            .bill-form, .bill-history {
                padding: 20px;
            }
            
            .history-table {
                font-size: 0.9rem;
            }
            
            .menu-buttons {
                display: block;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/closed_site.php' ?>
    <div class="header">
        <h1>MACINTERNAL - බිල්පත් ගෙවීම</h1>
        <div class="balance">LKR <?php echo number_format($user['balance'], 2); ?></div>
    </div>
    
    <div class="container">
        <!-- Mobile menu buttons -->
        <div class="menu-buttons">
            <a href="../dashboard.php" class="menu-button">ප්‍රධාන පුවරුව</a>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="bill-form">
    <h2>බිල්පත් ගෙවීම</h2>
    
    <?php if ($has_pending_request): ?>
        <div class="error" style="margin-bottom: 15px;">
            🚫 ඔබගේ ගනුදෙනුව සිදුවෙමින් පවතී මොහොතක් රැදී සිටින්න 
        </div>
    <?php endif; ?>
    
    <form action="electric_bill.php" method="post" <?php echo $has_pending_request ? 'onsubmit="return false;"' : ''; ?>>
        <div class="form-group">
            <label for="bill_type">බිල්පත් වර්ගය</label>
            <select id="bill_type" name="bill_type" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
                <option value="">තෝරන්න</option>
                <option value="electricity">විදුලි බිල්පත</option>
                <option value="water">ජල බිල්පත</option>
                <option value="ez">Ez Cash</option>
                <option value="ez">Fintrex Mobile BIll</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="account_number">ගිණුම් අංකය</label>
            <input type="text" id="account_number" name="account_number" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
        </div>
        
        <div class="form-group">
            <label for="amount">ගෙවිය යුතු මුදල (LKR)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0" max="<?php echo $user['balance']; ?>" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
            <small>පවතින ඉතිරිය: LKR <?php echo number_format($user['balance'], 2); ?></small>
        </div>
        
        <button type="submit" <?php echo ($user['balance'] <= 0 || $has_pending_request) ? 'disabled' : ''; ?>>යොමු කරන්න</button>
        
        <?php if ($user['balance'] <= 0): ?>
            <div class="error">ගනුදෙනු කිරීමට ඔබගේ ගිණුමේ ඉතිරිය නොමැත</div>
        <?php endif; ?>
    </form>
</div>
        
        <div class="bill-history">
            <h2>ඔබගේ බිල් ගෙවීම් ඉතිහාසය</h2>
            <?php
            $history = $db->query("SELECT * FROM bill_payments WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
            if ($history->num_rows > 0): ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>දිනය</th>
                            <th>වර්ගය</th>
                            <th>මුදල</th>
                            <th>තත්වය</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($payment = $history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('Y-m-d', strtotime($payment['created_at'])); ?></td>
                                <td><?php echo $payment['bill_type'] == 'electricity' ? 'විදුලි' : 'ජල'; ?></td>
                                <td>LKR <?php echo number_format($payment['amount'], 2); ?></td>
                                <td class="status-<?php echo $payment['status']; ?>">
                                    <?php 
                                    echo $payment['status'] == 'approved' ? 'අනුමත' : 
                                         ($payment['status'] == 'rejected' ? 'ප්‍රතික්ෂේප' : 'පැමිණිලි'); 
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>ඔබගේ බිල් ගෙවීම් ඉතිහාසය හමු නොවීය.</p>
            <?php endif; ?>
        </div>
    </div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function checkBillNotifications() {
    $.ajax({
        url: '../../system/get_notifications.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success && data.notifications.length > 0) {
                let shouldRefresh = false;
                
                data.notifications.forEach(function(notification) {
                    if(notification.type === 'bill_payment_approved' || notification.type === 'bill_payment_rejected') {
                        showNotification(notification.message);
                        shouldRefresh = true;
                    }
                });
                
                // Refresh page if any bill payment was approved or rejected
                if (shouldRefresh) {
                    setTimeout(function() {
                        location.reload();
                    }, 3000); // Refresh after 3 seconds to show notification
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('Notification check failed:', error);
        }
    });
}

// Auto-refresh balance every 2 seconds (no animation)
function refreshBillBalance() {
    $.ajax({
        url: '../../system/get_balance.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success && data.balance !== undefined) {
                const newBalance = parseFloat(data.balance);
                
                // Update balance display without animation
                const balanceElement = document.querySelector('.balance');
                if (balanceElement) {
                    balanceElement.textContent = 'LKR ' + newBalance.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }
                
                // Update amount input max value
                const amountInput = document.getElementById('amount');
                if (amountInput) {
                    amountInput.max = newBalance;
                    
                    // Update the helper text
                    const helperText = amountInput.parentElement.querySelector('small');
                    if (helperText) {
                        helperText.textContent = 'පවතින ඉතිරිය: LKR ' + newBalance.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('Bill balance refresh failed:', error);
        }
    });
}

// Start auto-refresh when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Refresh balance every 2 seconds
    setInterval(refreshBillBalance, 2000);
    
    // Also refresh immediately on load
    setTimeout(refreshBillBalance, 1000);
});

// Check notifications every 3 seconds
setInterval(checkBillNotifications, 3000);
checkBillNotifications();

function showNotification(message) {
    const notificationSound = new Audio('../../assets/sounds/notification2.wav');
    notificationSound.play().catch(() => {
        document.body.addEventListener('click', () => {
            notificationSound.play();
        }, { once: true });
    });

    // Show custom in-page notification
    const notification = document.createElement('div');
    notification.style.position = 'fixed';
    notification.style.bottom = '20px';
    notification.style.left = '20px';
    notification.style.padding = '15px';
    notification.style.backgroundColor = message.includes('approved') ? '#4CAF50' : '#f44336';
    notification.style.color = 'white';
    notification.style.borderRadius = '5px';
    notification.style.boxShadow = '0 4px 8px rgba(0,0,0,0.2)';
    notification.style.zIndex = '1000';
    notification.style.maxWidth = '300px';
    notification.style.animation = 'fadeIn 0.5s ease';
    notification.innerHTML = message;
    
    const closeBtn = document.createElement('span');
    closeBtn.style.marginLeft = '15px';
    closeBtn.style.cursor = 'pointer';
    closeBtn.style.fontWeight = 'bold';
    closeBtn.innerHTML = '&times;';
    closeBtn.onclick = function() {
        notification.style.animation = 'fadeOut 0.5s ease';
        setTimeout(() => notification.remove(), 500);
    };
    notification.appendChild(closeBtn);
    
    document.body.appendChild(notification);
    
    // Add CSS animations
    if (!document.querySelector('#notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes fadeOut {
                from { opacity: 1; transform: translateY(0); }
                to { opacity: 0; transform: translateY(20px); }
            }
        `;
        document.head.appendChild(style);
    }

    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'fadeOut 0.5s ease';
            setTimeout(() => notification.remove(), 500);
        }
    }, 5000);
}

// Request browser notification permission on page load
if ("Notification" in window && Notification.permission !== "granted") {
    Notification.requestPermission();
}

// Redirect to dashboard when back button is pressed
history.pushState(null, null, location.href);
window.onpopstate = function() {
    window.location.href = '../dashboard.php';
};
</script>

<?php include '../../includes/user_auto_refresh.php'; ?>
</body>
</html>