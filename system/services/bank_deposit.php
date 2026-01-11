
<?php
require '../../includes/config.php';
require '../../includes/site_control.php';

$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();
header('Content-Type: text/html; charset=utf-8');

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
$user = $result->fetch_assoc();

// Handle form submission - ONLY if no pending requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$has_pending_request) {
    $bank_name = $db->real_escape_string(trim($_POST['bank_name']));
    $recipient_name = $db->real_escape_string(trim($_POST['recipient_name']));
    $account_number = $db->real_escape_string(trim($_POST['account_number']));
    $amount = floatval(trim($_POST['amount']));
    
    // Validate inputs
    if (empty($bank_name) || empty($recipient_name) || empty($account_number) || empty($_POST['amount'])) {
        $_SESSION['error'] = "කරුණාකර සියලුම ක්ෂේත්‍ර පුරවන්න";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $_SESSION['error'] = "කරුණාකර වලංගු මුදල් ප්‍රමාණයක් ඇතුළත් කරන්න";
    } elseif ($amount > $user['balance']) {
        $_SESSION['error'] = "ඔබගේ ගිණුමේ පවතින ඉතිරිය ප්‍රමාණවත් නොවේ";
    } else {
        // Create a pending bank deposit
        $stmt = $db->prepare("INSERT INTO bank_deposits (user_id, bank_name, recipient_name, account_number, amount, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isssd", $user_id, $bank_name, $recipient_name, $account_number, $amount);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "ඔබගේ බැංකු තැන්පතු ඉල්ලීම සාර්ථකව යොමු කරන ලදී. ඔබට දැනටමත් ඉල්ලීමක් කර ඇත එම නිසා නව ඉල්ලීමකට පරිපාලක අනුමැතිය ලැබෙන තෙක් රදීසිටින්න  ";
            // Redirect to clear POST data
            header("Location: bank_deposit.php");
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
    <title>MACINTERNAL - බැංකු තැන්පතු</title>
    <link rel="icon" type="image/png" href="../../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <style>
       /* Use dashboard.php background and style */
:root {
    --primary-color: #187661;
    --secondary-color: #4CAF50;
    --dark-color: #333;
    --danger-color: #dc3545;
    --success-color: #01ff4dff;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
}

body {
    font-family: 'Iskoola Pota', Arial, sans-serif;
    background-color: #929aad; /* same as dashboard.php */
    color: #333;
    margin: 0;
    padding: 0;
    line-height: 1.6;
}

.header {
    background-color: var(--primary-color);
    color: white;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: relative;
    z-index: 100;
}

.header h1 {
    font-size: 1.3rem;
    margin-bottom: 0;
}

.balance {
    font-size: 1rem;
    font-weight: bold;
    animation: pulse 2s infinite;
}



.container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.menu-buttons {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
}

.menu-button {
    background-color: var(--primary-color);
    color: white;
    padding: 10px 18px;
    text-align: center;
    border-radius: 5px;
    text-decoration: none;
    font-weight: bold;
    margin-right: 10px;
    transition: background 0.3s, box-shadow 0.3s;
    box-shadow: 0 2px 5px rgba(0,0,0,0.08);
}

.menu-button:hover {
    background-color: var(--secondary-color);
    box-shadow: 0 5px 15px rgba(76,175,80,0.15);
}

.menu-button.logout {
    background-color: #6b050e;
}

.deposit-form {
    background-color: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    animation: fadeIn 0.8s;
}

.deposit-form h2 {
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
    transition: border 0.2s;
}

input:focus, select:focus {
    border-color: var(--primary-color);
    outline: none;
}

button[type="submit"] {
    width: 100%;
    padding: 12px;
    background-color: var(--primary-color);
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 1rem;
    font-weight: bold;
    margin-top: 10px;
    transition: background 0.3s, box-shadow 0.3s, transform 0.2s;
    box-shadow: 0 2px 5px rgba(0,0,0,0.08);
}

button[type="submit"]:hover {
    background-color: var(--secondary-color);
    transform: translateY(-2px) scale(1.04);
    box-shadow: 0 5px 15px rgba(76,175,80,0.15);
}

button:disabled {
    background-color: #cccccc !important;
    color: #888 !important;
    cursor: not-allowed;
    box-shadow: none;
    transform: none;
    opacity: 0.7;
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
    border-left: 4px solid var(--danger-color);
    animation: shake 0.5s ease;
}

.success {
    background-color: rgba(40, 167, 69, 0.1);
    color: var(--success-color);
    border-left: 4px solid var(--success-color);
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-5px); }
    40%, 80% { transform: translateX(5px); }
}

.deposit-history {
    background-color: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    animation: fadeIn 0.8s;
}

.deposit-history h2 {
    color: var(--primary-color);
    margin-bottom: 15px;
    font-size: 1.2rem;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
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

small {
    color: #666;
    font-size: 0.95em;
    display: block;
    margin-top: 5px;
}

.error {
    background-color: #f8d7da !important;
    color: #721c24 !important;
    border: 1px solid #f5c6cb !important;
    border-left: 4px solid #dc3545 !important;
    padding: 12px 15px !important;
    border-radius: 5px !important;
    margin-bottom: 15px !important;
    font-size: 0.9rem !important;
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: relative !important;
    z-index: 1 !important;
}

/* Responsive */
@media (max-width: 768px) {
    .header {
        flex-direction: column;
        text-align: center;
        padding: 12px 15px;
    }
    .container {
        padding: 10px;
    }
    .deposit-form, .deposit-history {
        padding: 12px;
    }
    .menu-buttons {
        flex-direction: column;
        align-items: stretch;
    }
    .menu-button {
        margin-bottom: 10px;
        margin-right: 0;
    }
}
    </style>
</head>
<body>
    <?php include '../../includes/closed_site.php' ?>
    <div class="header">
        <h1>MACINTERNAL - බැංකු තැන්පතු</h1>
        <div class="balance">LKR <?php echo number_format($user['balance'], 2); ?></div>
    </div>
    
<div class="container">
    <div class="menu-buttons">
        <a href="../dashboard.php" class="menu-button">ප්‍රධාන පුවරුව</a>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
        
    <div class="deposit-form">
        <h2>බැංකු තැන්පතු</h2>
        
        
        <form action="bank_deposit.php" method="post" <?php echo $has_pending_request ? 'onsubmit="return false;"' : ''; ?>>
            <div class="form-group">
                <label for="bank_name">බැංකුව</label>
                <select id="bank_name" name="bank_name" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
                    <option value="">බැංකුව තෝරන්න</option>
                    <option value="BOC">Bank of Ceylon (BOC)</option>
                    <option value="Commercial">Commercial Bank</option>
                    <option value="Peoples">People's Bank</option>
                    <option value="HNB">Hatton National Bank (HNB)</option>
                    <option value="Sampath">Sampath Bank</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="recipient_name">ලබන්නාගේ නම</label>
                <input type="text" id="recipient_name" name="recipient_name" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
            </div>
            
            <div class="form-group">
                <label for="account_number">ගිණුම් අංකය</label>
                <input type="text" id="account_number" name="account_number" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
            </div>
            
            <div class="form-group">
                <label for="amount">තැන්පත් කළ යුතු මුදල (LKR)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0" max="<?php echo $user['balance']; ?>" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
                <small>පවතින ඉතිරිය: LKR <?php echo number_format($user['balance'], 2); ?></small>
            </div>
            
            <button type="submit" <?php echo ($user['balance'] <= 0 || $has_pending_request) ? 'disabled' : ''; ?>>යොමු කරන්න</button>
            
            <?php if ($user['balance'] <= 0): ?>
                <div class="error">ගනුදෙනු කිරීමට ඔබගේ ගිණුමේ ඉතිරිය නොමැත</div>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="deposit-history">
        <h2>ඔබගේ බැංකු තැන්පතු ඉතිහාසය</h2>
        <?php
        $history = $db->query("SELECT * FROM bank_deposits WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
        if ($history->num_rows > 0): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>දිනය</th>
                        <th>බැංකුව</th>
                        <th>ලබන්නා</th>
                        <th>මුදල</th>
                        <th>තත්වය</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($deposit = $history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($deposit['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($deposit['bank_name']); ?></td>
                            <td><?php echo htmlspecialchars($deposit['recipient_name']); ?></td>
                            <td>LKR <?php echo number_format($deposit['amount'], 2); ?></td>
                            <td class="status-<?php echo $deposit['status']; ?>">
                                <?php 
                                echo $deposit['status'] == 'approved' ? 'අනුමත' : 
                                     ($deposit['status'] == 'rejected' ? 'ප්‍රතික්ෂේප' : 'පැමිණිලි'); 
                                ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>ඔබගේ බැංකු තැන්පතු ඉතිහාසය හමු නොවීය.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>

// Update deposit history every 5 seconds
setInterval(updateDepositHistory, 5000);

function updateDepositHistory() {
    $.ajax({
        url: '../../system/get_deposit_history.php',
        type: 'GET',
        success: function(data) {
            $('.deposit-history').html(data);
        }
    });
}
updateDepositHistory();

function updateBalance() {
    $.ajax({
        url: '../../system/get_balance.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success) {
                const formattedBalance = parseFloat(data.balance).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
                $('.balance').addClass('balance-update');
                $('.balance').text('LKR ' + formattedBalance);
                $('input[name="amount"]').attr('max', data.balance);
                $('small').text('පවතින ඉතිරිය: LKR ' + formattedBalance);
                setTimeout(() => $('.balance').removeClass('balance-update'), 500);
                if(data.balance <= 0) {
                    $('button[type="submit"]').prop('disabled', true);
                    if(!$('.error').length) {
                        $('.deposit-form').append('<div class="error">ගනුදෙනු කිරීමට ඔබගේ ගිණුමේ ඉතිරිය නොමැත</div>');
                    }
                } else {
                    $('button[type="submit"]').prop('disabled', false);
                    $('.error').remove();
                }
            }
        }
    });
}

// Initial call and set interval
updateBalance();
setInterval(updateBalance, 1000);

// Check for pending requests status - AUTO REFRESH WHEN PENDING REQUESTS ARE RESOLVED
function checkPendingRequests() {
    $.ajax({
        url: '../../system/check_pending_requests.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success) {
                // If user had pending request but now it's cleared, refresh the page
                if(!data.has_pending && <?php echo $has_pending_request ? 'true' : 'false'; ?>) {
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

// Check pending requests every 3 seconds
setInterval(checkPendingRequests, 3000);
checkPendingRequests();

// Notification for admin approval
function checkDepositNotifications() {
    $.ajax({
        url: '../../system/get_notifications.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success && data.notifications.length > 0) {
                let shouldRefresh = false;
                
                data.notifications.forEach(function(notification) {
                    if(notification.type === 'bank_deposit_approved' || notification.type === 'bank_deposit_rejected') {
                        showNotification(notification.message);
                        shouldRefresh = true;
                    }
                });
                
                // Refresh page if any bank deposit was approved or rejected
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
setInterval(checkDepositNotifications, 3000);
checkDepositNotifications();

// Request browser notification permission on page load
if ("Notification" in window && Notification.permission !== "granted") {
    Notification.requestPermission();
}

// Redirect to dashboard when back button is pressed
history.pushState(null, null, location.href);
window.onpopstate = function() {
    window.location.href = '../dashboard.php';
};

function showNotification(message) {
    // Play sound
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

    // Show browser notification
    if ("Notification" in window && Notification.permission === "granted") {
        new Notification("Bank Deposit Update", {
            body: message,
            icon: "../../assets/images/tl.png"
        });
    }
}

</script>

<?php include '../../includes/user_auto_refresh.php'; ?>
</body>
</html>
