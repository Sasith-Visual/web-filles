
<?php
require_once __DIR__ . '../../../includes/config.php';
require '../../includes/site_control.php';


$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
session_start();
header('Content-Type: text/html; charset=utf-8');
 // adjust path if needed

// CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    // redirect to login
    header("Location: /login.php");
    exit;
}

// helper to respond JSON
function jsonResp($arr) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

// --- AJAX endpoints ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // lookup referral -> return full name and id
    if ($action === 'lookup_referral') {
        $ref = $db->real_escape_string(trim($_POST['ref'] ?? ''));
        if ($ref === '') jsonResp(['ok'=>false,'msg'=>'Referral code හිස්යි']);
        $stmt = $db->prepare("SELECT id, full_name, referral_code FROM users WHERE referral_code = ? LIMIT 1");
        $stmt->bind_param('s', $ref);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            jsonResp(['ok'=>true,'user'=>$row]);
        } else {
            jsonResp(['ok'=>false,'msg'=>'Referral code සොයාගත නොහැක.']);
        }
    }

    // NEW: Search user by name or username
    if ($action === 'search_user') {
        $search = $db->real_escape_string(trim($_POST['search'] ?? ''));
        if (strlen($search) < 2) jsonResp(['ok'=>false,'msg'=>'කරුණාකර අවම වශයෙන් අකුරු 2ක් ඇතුළත් කරන්න / Please enter at least 2 characters']);
        
        $searchTerm = "%" . $search . "%";
        $stmt = $db->prepare("SELECT id, full_name, username, referral_code FROM users 
                             WHERE (full_name LIKE ? OR username LIKE ? OR referral_code LIKE ?) 
                             AND id != ? 
                             LIMIT 10");
        $stmt->bind_param('sssi', $searchTerm, $searchTerm, $searchTerm, $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $users = [];
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
        if (!empty($users)) {
            jsonResp(['ok'=>true,'users'=>$users]);
        } else {
            jsonResp(['ok'=>false,'msg'=>'පරිශීලකයන් හමු නොවීය / No users found']);
        }
    }

    // send p2p request (MODIFIED: Auto-approve)
    if ($action === 'send_p2p') {
        // basic checks
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            jsonResp(['ok'=>false,'msg'=>'CSRF token invalid.']);
        }
        $referral = trim($_POST['referral'] ?? '');
        $amount = (float)$_POST['amount'];
        if ($amount <= 0) jsonResp(['ok'=>false,'msg'=>'වලංගු මුදලක් ඇතුළත් කරන්න।']);
        if ($referral === '') jsonResp(['ok'=>false,'msg'=>'Referral code අවශ්‍ය වේ।']);

        // fetch sender balance
        $db->begin_transaction();
        try {
            $stmt = $db->prepare("SELECT balance, full_name FROM users WHERE id = ? FOR UPDATE");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            if (!$sender = $res->fetch_assoc()) throw new Exception('Sender not found.');

            if ((float)$sender['balance'] < $amount) throw new Exception('Your balance is not enough.');

            // try find recipient
            $stmt2 = $db->prepare("SELECT id, full_name FROM users WHERE referral_code = ? LIMIT 1 FOR UPDATE");
            $stmt2->bind_param('s', $referral);
            $stmt2->execute();
            $res2 = $stmt2->get_result();
            if (!$recipient = $res2->fetch_assoc()) throw new Exception('Recipient not found.');

            // Check if sending to self
            $recipient_id = (int)$recipient['id'];
            if ($recipient_id === $userId) throw new Exception('You cannot send money to yourself.');

            // Auto-approve: Set status to 'approved' instead of 'pending'
            $status = 'approved'; // Changed from 'pending'
            
            // insert p2p request
            $stmt3 = $db->prepare("INSERT INTO p2p_requests (sender_id, recipient_id, recipient_referral, amount, status, created_at, processed_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt3->bind_param('iisds', $userId, $recipient_id, $referral, $amount, $status);
            if (!$stmt3->execute()) throw new Exception('Failed to create request.');
            
            $request_id = $db->insert_id;

            // deduct sender balance
            $stmt4 = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
            $stmt4->bind_param('di', $amount, $userId);
            if (!$stmt4->execute()) throw new Exception('Failed to deduct balance.');

            // Auto-approve: Credit recipient balance immediately
            $stmt5 = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt5->bind_param('di', $amount, $recipient_id);
            if (!$stmt5->execute()) throw new Exception('Failed to credit recipient.');

            // Add notification for recipient
            $message = "ඔබට LKR " . number_format($amount, 2) . " ලැබී ඇත / You received LKR " . number_format($amount, 2) . " from " . $sender['full_name'];
            $stmt6 = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read, created_at) VALUES (?, 'p2p_received', ?, 0, NOW())");
            $stmt6->bind_param('is', $recipient_id, $message);
            $stmt6->execute();

            // Add notification for sender
            $message2 = "LKR " . number_format($amount, 2) . " " . $recipient['full_name'] . " සඳහා යවන ලදී / You sent LKR " . number_format($amount, 2) . " to " . $recipient['full_name'];
            $stmt7 = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read, created_at) VALUES (?, 'p2p_sent', ?, 0, NOW())");
            $stmt7->bind_param('is', $userId, $message2);
            $stmt7->execute();

            $db->commit();

            jsonResp(['ok'=>true,'msg'=>'මුදල් සාර්ථකව යවන ලදී / Money sent successfully!','recipient_full_name'=>$recipient['full_name']]);
        } catch (Exception $e) {
            $db->rollback();
            jsonResp(['ok'=>false,'msg'=>$e->getMessage()]);
        }
    }

    // else unknown action
    jsonResp(['ok'=>false,'msg'=>'Unknown action']);
}

// --- page render for normal GET ---
// FIX: Properly get user balance
$balance = 0.00;
$full_name = "";
$stmt = $db->prepare("SELECT balance, full_name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($user = $result->fetch_assoc()) {
    $balance = number_format((float)$user['balance'], 2, '.', '');
    $full_name = $user['full_name'];
}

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
$stmt->bind_param("iiii", $userId, $userId, $userId, $userId);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

$has_pending_request = $res['total_pending'] > 0;

?>
<!doctype html>
<html lang="si">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>P2P මුදල් යැවීම / P2P Money Transfer</title>
<link rel="stylesheet" href="/assets/css/site.css">
<style>
/* Dark gray background */
body {
    background: #2d3748;
    color: #e2e8f0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
    min-height: 100vh;
}

/* Enhanced UI styles */
.container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px 0;
    border-bottom: 1px solid #4a5568;
}

.header h2 {
    color: #fff;
    margin: 0;
    font-size: 28px;
}

.card {
    padding: 25px;
    border-radius: 12px;
    background: #4a5568;
    box-shadow: 0 4px 15px rgba(0,0,0,.2);
    margin-bottom: 25px;
    border: 1px solid #718096;
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
}

.label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
    color: #e2e8f0;
    font-size: 14px;
}

input[type=text], input[type=number] {
    width: 100%;
    padding: 14px;
    margin-bottom: 20px;
    border: 1px solid #718096;
    border-radius: 8px;
    font-size: 16px;
    background: #2d3748;
    color: #e2e8f0;
    transition: all 0.3s;
    box-sizing: border-box;
}

input[type=text]:focus, input[type=number]:focus {
    outline: none;
    border-color: #4299e1;
    box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.2);
}

.btn {
    padding: 14px 28px;
    border-radius: 8px;
    border: 0;
    background: #4299e1;
    color: #fff;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}

.btn:hover {
    background: #3182ce;
    transform: translateY(-1px);
}

.btn:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.btn:disabled:hover {
    background: #4299e1;
}

.small {
    font-size: 14px;
    color: #a0aec0;
    margin-top: 8px;
}

.balance-display {
    font-size: 32px;
    font-weight: 700;
    color: #68d391;
    margin: 15px 0;
    text-align: center;
}

.user-info {
    background: #38a169;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}

.history-links {
    display: flex;
    gap: 15px;
    margin-top: 25px;
    justify-content: center;
}

.history-links a {
    color: #90cdf4;
    text-decoration: none;
    padding: 10px 20px;
    border-radius: 6px;
    transition: all 0.3s;
    border: 1px solid #4a5568;
    background: #4a5568;
}

.history-links a:hover {
    background: #4299e1;
    color: white;
    transform: translateY(-1px);
}

/* Alert system */
.alert {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: #fff;
    z-index: 1000;
    max-width: 400px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    justify-content: space-between;
    animation: slideIn 0.3s ease-out;
}

.alert-success {
    background: #38a169;
}

.alert-error {
    background: #e53e3e;
}

.alert-warning {
    background: #dd6b20;
}

.alert-info {
    background: #3182ce;
}

.alert-close {
    cursor: pointer;
    margin-left: 15px;
    font-weight: bold;
    opacity: 0.8;
}

.alert-close:hover {
    opacity: 1;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes fadeOut {
    from { opacity: 1; }
    to { opacity: 0; }
}

/* Modal improvements */
.modal-overlay {
    display: none;
    position: fixed;
    left: 0;
    top: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,.7);
    z-index: 999;
}

.modal-content {
    background: #4a5568;
    max-width: 520px;
    margin: 80px auto;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    color: #e2e8f0;
}

.modal-header {
    border-bottom: 1px solid #718096;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.modal-header h3 {
    color: #fff;
    margin: 0;
}

.modal-footer {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.btn-secondary {
    background: #718096;
}

.btn-secondary:hover {
    background: #4a5568;
}

.loading-spinner {
    display: none;
    width: 20px;
    height: 20px;
    border: 2px solid transparent;
    border-top: 2px solid #fff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-right: 8px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.user-form {
    background: #4a5568;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
}

.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}

/* Search user section */
.search-section {
    margin-bottom: 25px;
    background: #4a5568;
    padding: 20px;
    border-radius: 12px;
}

.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.search-box input {
    flex: 1;
    padding: 14px;
    background: #2d3748;
    border: 1px solid #718096;
    border-radius: 8px;
    color: #e2e8f0;
    font-size: 16px;
}

.search-box input:focus {
    outline: none;
    border-color: #4299e1;
    box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.2);
}

.search-results {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #718096;
    border-radius: 8px;
    background: #2d3748;
    display: none;
}

.user-result-item {
    padding: 15px;
    border-bottom: 1px solid #4a5568;
    cursor: pointer;
    transition: background 0.2s;
}

.user-result-item:hover {
    background: #4a5568;
}

.user-result-item:last-child {
    border-bottom: none;
}

.user-result-name {
    font-weight: 600;
    color: #e2e8f0;
    margin-bottom: 5px;
}

.user-result-details {
    font-size: 12px;
    color: #a0aec0;
    display: flex;
    gap: 15px;
}

.user-result-details span {
    display: inline-block;
}

/* Selected user display */
.selected-user {
    background: #38a169;
    padding: 15px;
    border-radius: 8px;
    margin-top: 15px;
    display: none;
}

.selected-user h4 {
    margin: 0 0 10px 0;
    color: white;
}

.selected-user-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.remove-selection {
    background: #e53e3e;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
}

.remove-selection:hover {
    background: #c53030;
}

/* Notification Styles */
.notification {
    position: fixed;
    bottom: 20px;
    left: 20px;
    padding: 15px;
    background-color: #4CAF50;
    color: white;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    z-index: 1000;
    max-width: 300px;
    animation: fadeIn 0.5s ease;
}

.notification.error {
    background-color: #f44336;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeOut {
    from { opacity: 1; transform: translateY(0); }
    to { opacity: 0; transform: translateY(20px); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .container {
        padding: 10px;
    }
    
    .card {
        padding: 15px;
    }
    
    .header h2 {
        font-size: 24px;
    }
    
    .balance-display {
        font-size: 24px;
    }
}
</style>
</head>
<body>
    <?php include '../../includes/closed_site.php' ?>
<div class="container">
    <!-- Simple Back Link -->
    <div style="margin-bottom: 15px;">
        <a href="../dashboard.php" style="color: #90cdf4; text-decoration: none; font-size: 14px; display: inline-flex; align-items: center; gap: 5px;">
            ← පසුපස දුරකථනයට / Back to Dashboard
        </a>
    </div>

    <div class="header">
        <h2>P2P මුදල් යැවීම / P2P Money Transfer</h2>
    </div>

    <!-- User Information -->
    <div class="user-info">
        <div class="label">ඔබේ නම / Your Name</div>
        <div style="font-size: 18px; font-weight: 600;"><?php echo htmlspecialchars($full_name); ?></div>
    </div>

    <!-- Balance Card -->
    <div class="card">
        <div class="label">ඔබේ ශේෂය / Your Balance</div>
        <div class="balance-display">LKR <?php echo htmlspecialchars($balance); ?></div>
        <div class="small">මෙම මුදලෙන් යවන්න. / Send from this amount.</div>
    </div>

    <!-- NEW: Search User Section -->
    <div class="search-section">
        <div class="label">පරිශීලකයා සොයන්න / Find User</div>
        <div class="search-box">
            <input type="text" id="userSearch" placeholder="නම හෝ පරිශීලක නාමය ඇතුළත් කරන්න / Enter name or username...">
            <button class="btn" id="searchBtn" style="width: auto; padding: 14px 20px;">
                සොයන්න / Search
            </button>
        </div>
        <div id="searchResults" class="search-results"></div>
        <div id="selectedUser" class="selected-user">
            <h4>තෝරාගත් පරිශීලකයා / Selected User</h4>
            <div class="selected-user-details">
                <div>
                    <div id="selectedUserName"></div>
                    <small id="selectedUserReferral"></small>
                </div>
                <button class="remove-selection" onclick="clearSelection()">ඉවත් කරන්න / Remove</button>
            </div>
        </div>
    </div>

    <!-- P2P Transfer Form -->
    <form id="p2pForm" class="user-form" <?php echo $has_pending_request ? 'onsubmit="return false;"' : ''; ?>>
        <div class="form-group">
            <label class="label" for="referral">යවන්නාගේ යොමුංකය (Referral Code)</label>
            <div style="display: flex; align-items: center; position: relative;">
                <div style="padding: 12px 12px 12px 14px; background: #2d3748; border: 1px solid #718096; border-right: none; border-radius: 8px 0 0 8px; color: #e2e8f0; font-weight: 600; font-size: 14px;">
                    ISN-
                </div>
                <input type="text" id="referral" name="referral" style="border-radius: 0 8px 8px 0; margin-bottom: 0; flex: 1; padding-left: 12px; letter-spacing: 1px; font-size: 16px;" placeholder="8 Digits" maxlength="8" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
            </div>
            <div class="small" style="margin-top: 5px;">ඉලක්කම් 8ක් පමණක් ඇතුළත් කරන්න (Numbers only, 8 digits)</div>
            <input type="hidden" id="full_referral" name="full_referral">
        </div>

        <div class="form-group">
            <label class="label" for="amount">මුදල (LKR)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" placeholder="0.00" required <?php echo $has_pending_request ? 'disabled' : ''; ?>>
        </div>

        <input type="hidden" id="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <button class="btn" id="sendBtn" type="button" <?php echo ($user['balance'] <= 0 || $has_pending_request) ? 'disabled' : ''; ?>>
            <span class="loading-spinner" id="sendSpinner"></span>
            <span id="sendText">යවන්න (Send)</span>
        </button>
        
        <?php if ($user['balance'] <= 0): ?>
            <div style="color: #e53e3e; margin-top: 10px; text-align: center; font-weight: bold;">
                ගනුදෙනු කිරීමට ඔබගේ ගිණුමේ ඉතිරිය නොමැත / No balance in your account for transaction
            </div>
        <?php endif; ?>
    </form>

    <!-- History Links -->
    <div class="history-links">
        <a href="../p2p_history_sent.php">යැවූ ඉතිහාසය / Sent History</a>
        <a href="../p2p_history_received.php">ලබාගත් ඉතිහාසය / Received History</a>
    </div>
</div>

<!-- Alert Container -->
<div id="alertContainer"></div>

<!-- Confirm Modal -->
<div id="confirmModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>තහවුරු කරන්න / Confirm</h3>
        </div>
        <div id="confirmBody"></div>
        <div class="modal-footer">
            <button class="btn" id="confirmSend">
                <span class="loading-spinner" id="confirmSpinner"></span>
                <span id="confirmText">තහවුරු (Confirm)</span>
            </button>
            <button class="btn btn-secondary" id="cancelSend">ඉවත්වෙන්න (Cancel)</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Alert system
function showAlert(message, type = 'info', duration = 3000) {
    const alertContainer = document.getElementById('alertContainer');
    const alertId = 'alert-' + Date.now();
    
    const alertEl = document.createElement('div');
    alertEl.id = alertId;
    alertEl.className = `alert alert-${type}`;
    alertEl.innerHTML = `
        <span>${message}</span>
        <span class="alert-close" onclick="closeAlert('${alertId}')">×</span>
    `;
    
    alertContainer.appendChild(alertEl);
    
    // Auto remove after duration
    if (duration > 0) {
        setTimeout(() => {
            closeAlert(alertId);
        }, duration);
    }
    
    return alertId;
}

function closeAlert(alertId) {
    const alertEl = document.getElementById(alertId);
    if (alertEl) {
        alertEl.style.animation = 'fadeOut 0.3s ease-out';
        setTimeout(() => {
            if (alertEl.parentNode) {
                alertEl.parentNode.removeChild(alertEl);
            }
        }, 300);
    }
}

// Form submission control
let isSubmitting = false;

async function postForm(data) {
    const resp = await fetch('', {method:'POST', body: data});
    return resp.json();
}

// ==================== USER SEARCH FUNCTIONALITY ====================
let searchTimeout = null;

// Search users by name or username
function searchUsers() {
    const searchTerm = document.getElementById('userSearch').value.trim();
    const resultsDiv = document.getElementById('searchResults');
    
    if (searchTerm.length < 2) {
        resultsDiv.style.display = 'none';
        showAlert('කරුණාකර අවම වශයෙන් අකුරු 2ක් ඇතුළත් කරන්න / Please enter at least 2 characters', 'warning', 2000);
        return;
    }
    
    // Show loading
    resultsDiv.innerHTML = '<div class="user-result-item" style="text-align: center; color: #a0aec0;">සෙවීම... / Searching...</div>';
    resultsDiv.style.display = 'block';
    
    // Clear previous timeout
    if (searchTimeout) clearTimeout(searchTimeout);
    
    // Set new timeout for debouncing
    searchTimeout = setTimeout(async () => {
        try {
            const fd = new FormData();
            fd.append('action', 'search_user');
            fd.append('search', searchTerm);
            
            const response = await postForm(fd);
            
            if (response.ok && response.users && response.users.length > 0) {
                let html = '';
                response.users.forEach(user => {
                    html += `
                        <div class="user-result-item" onclick="selectUser('${user.referral_code}', '${user.full_name.replace(/'/g, "\\'")}', '${user.username}')">
                            <div class="user-result-name">${user.full_name}</div>
                            <div class="user-result-details">
                                <span>පරිශීලක: @${user.username}</span>
                                <span>යොමුංකය: ${user.referral_code}</span>
                            </div>
                        </div>
                    `;
                });
                resultsDiv.innerHTML = html;
            } else {
                resultsDiv.innerHTML = `<div class="user-result-item" style="text-align: center; color: #a0aec0;">${response.msg || 'පරිශීලකයන් හමු නොවීය / No users found'}</div>`;
            }
        } catch (error) {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div class="user-result-item" style="text-align: center; color: #e53e3e;">සෙවීමේ දෝෂයකි / Search error</div>';
        }
    }, 500);
}

// Select user from search results
function selectUser(referralCode, fullName, username) {
    // Extract only numbers from referral code (remove ISN- prefix)
    const numbersOnly = referralCode.replace('ISN-', '');
    
    // Set referral field
    document.getElementById('referral').value = numbersOnly;
    
    // Update selected user display
    document.getElementById('selectedUserName').textContent = fullName;
    document.getElementById('selectedUserReferral').textContent = `@${username} | ${referralCode}`;
    document.getElementById('selectedUser').style.display = 'block';
    
    // Hide search results
    document.getElementById('searchResults').style.display = 'none';
    
    // Focus on amount field
    document.getElementById('amount').focus();
    
    showAlert(`තෝරාගත්: ${fullName} / Selected: ${fullName}`, 'success', 2000);
}

// Clear selection
function clearSelection() {
    document.getElementById('referral').value = '';
    document.getElementById('selectedUser').style.display = 'none';
    document.getElementById('userSearch').value = '';
    document.getElementById('searchResults').style.display = 'none';
}

// ==================== BALANCE REFRESH FUNCTION ====================
function updateBalance() {
    $.ajax({
        url: '../../system/get_balance.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if(data.success) {
                const formattedBalance = parseFloat(data.balance).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
                
                // Update balance display
                $('.balance-display').text('LKR ' + formattedBalance);
                
                // Update amount input max attribute
                $('input[name="amount"]').attr('max', data.balance);
                
                // Enable/disable send button based on balance
                if(data.balance <= 0) {
                    $('#sendBtn').prop('disabled', true);
                    // Show error message if not already shown
                    if(!$('.balance-error').length) {
                        $('.user-form').append('<div style="color: #e53e3e; margin-top: 10px; text-align: center; font-weight: bold;" class="balance-error">ගනුදෙනු කිරීමට ඔබගේ ගිණුමේ ඉතිරිය නොමැත / No balance for transaction</div>');
                    }
                } else {
                    $('#sendBtn').prop('disabled', false);
                    $('.balance-error').remove();
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('Balance update failed:', error);
        }
    });
}

function setButtonLoading(button, spinner, text, isLoading) {
    if (isLoading) {
        button.disabled = true;
        spinner.style.display = 'inline-block';
        text.style.opacity = '0.7';
    } else {
        button.disabled = false;
        spinner.style.display = 'none';
        text.style.opacity = '1';
    }
}

// Referral input handling - Only numbers and max 8 digits
document.getElementById('referral').addEventListener('input', function(e) {
    // Remove any non-digit characters
    this.value = this.value.replace(/\D/g, '');
    
    // Limit to 8 digits
    if (this.value.length > 8) {
        this.value = this.value.slice(0, 8);
    }
});

// Prevent paste of non-numeric characters
document.getElementById('referral').addEventListener('paste', function(e) {
    e.preventDefault();
    const pastedData = e.clipboardData.getData('text');
    
    // Extract only numbers and limit to 8 digits
    const numbersOnly = pastedData.replace(/\D/g, '').slice(0, 8);
    this.value = numbersOnly;
});

// Prevent entering non-numeric characters
document.getElementById('referral').addEventListener('keypress', function(e) {
    // Allow only numbers (0-9)
    if (!/\d/.test(e.key)) {
        e.preventDefault();
    }
});

// Combine ISN- prefix with the numbers
function getFullReferral() {
    const numbers = document.getElementById('referral').value;
    return 'ISN-' + numbers;
}

// Send button click handler
document.getElementById('sendBtn').addEventListener('click', async function(){
    if (isSubmitting) return;
    
    const ref = getFullReferral(); // This will be "ISN-50896139"
    const amount = parseFloat(document.getElementById('amount').value);
    
    // Validation
    if(!ref || isNaN(amount) || amount <= 0) {
        showAlert('Referral සහ මුදල  ලෙස ඇතුළත් කරන්න / Enter valid referral and amount', 'error', 4000);
        return;
    }

    // Check if referral has exactly 8 digits after ISN-
    const numbersPart = document.getElementById('referral').value;
    if (numbersPart.length !== 8) {
        showAlert('Referral code ඉලක්කම් 8ක් විය යුතුය / Must be 8 digits', 'error', 4000);
        return;
    }

    // Set loading state
    isSubmitting = true;
    setButtonLoading(
        document.getElementById('sendBtn'),
        document.getElementById('sendSpinner'),
        document.getElementById('sendText'),
        true
    );

    try {
        // lookup referral to show full name
        const fd = new FormData();
        fd.append('action','lookup_referral');
        fd.append('ref', ref); 
        
        let lookup = await postForm(fd);
        
        if (!lookup.ok) {
            showAlert(lookup.msg || 'Referral සොයාගත නොහැක / Referral not found', 'error', 4000);
            return;
        }

        const recipientName = lookup.user.full_name || '---';
        document.getElementById('confirmBody').innerHTML = `
            <p>ලබන්නා / Recipient: <strong>${recipientName}</strong></p>
            <p>යොමුංකය / Referral: <strong>${ref}</strong></p>
            <p>මුදල / Amount: <strong>LKR ${amount.toFixed(2)}</strong></p>
            <p class="small" style="color: #38a169; font-weight: bold;">
                ⚡ මෙම ගනුදෙනුව ස්වයංක්‍රීයව අනුමත කරනු ඇත / This transaction will be auto-approved!
            </p>
            <p class="small">තහවුරු කිරීමෙන් පසු, මෙම ක්‍රියාව අවලංගු කළ නොහැක. / Once confirmed, this action cannot be undone.</p>
        `;
        document.getElementById('confirmModal').style.display = 'block';

        // Reset loading state
        setButtonLoading(
            document.getElementById('sendBtn'),
            document.getElementById('sendSpinner'),
            document.getElementById('sendText'),
            false
        );
        
        // Reset submission flag
        isSubmitting = false;
    } catch (error) {
        showAlert('දෝෂයක් ඇතිවිය / Error occurred: ' + error.message, 'error', 4000);
        
        // Reset loading state
        setButtonLoading(
            document.getElementById('sendBtn'),
            document.getElementById('sendSpinner'),
            document.getElementById('sendText'),
            false
        );
        
        // Reset submission flag
        isSubmitting = false;
    }
});

// Confirm send handler
document.getElementById('confirmSend').addEventListener('click', async function(){
    if (isSubmitting) return;
    
    const ref = getFullReferral(); // Use the combined referral
    const amount = parseFloat(document.getElementById('amount').value);
    
    // Set loading state for confirm button
    setButtonLoading(
        document.getElementById('confirmSend'),
        document.getElementById('confirmSpinner'),
        document.getElementById('confirmText'),
        true
    );
    
    isSubmitting = true;

    try {
        const fd2 = new FormData();
        fd2.append('action','send_p2p');
        fd2.append('referral', ref); 
        fd2.append('amount', amount);
        fd2.append('csrf_token', document.getElementById('csrf_token').value);
        
        const res = await postForm(fd2);
        
        if (res.ok) {
            showAlert(res.msg || 'මුදල් සාර්ථකව යවන ලදී / Money sent successfully!', 'success', 3000);
            
            // Close modal
            document.getElementById('confirmModal').style.display = 'none';
            
            // Clear form
            document.getElementById('amount').value = '';
            document.getElementById('referral').value = '';
            document.getElementById('selectedUser').style.display = 'none';
            document.getElementById('userSearch').value = '';
            
            // Refresh page after 1.5 seconds to show updated balance
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert(res.msg || 'දෝෂයක් ඇතිවිය / Error occurred', 'error', 4000);
            document.getElementById('confirmModal').style.display = 'none';
        }
    } catch (error) {
        showAlert('දෝෂයක් ඇතිවිය / Error occurred: ' + error.message, 'error', 4000);
        document.getElementById('confirmModal').style.display = 'none';
    } finally {
        // Reset loading state
        setButtonLoading(
            document.getElementById('confirmSend'),
            document.getElementById('confirmSpinner'),
            document.getElementById('confirmText'),
            false
        );
        
        // Reset submission flag
        isSubmitting = false;
    }
});

// Cancel button handler
document.getElementById('cancelSend').addEventListener('click', function(){
    document.getElementById('confirmModal').style.display = 'none';
});

// Close modal when clicking outside
document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target.id === 'confirmModal') {
        document.getElementById('confirmModal').style.display = 'none';
    }
});

// Form validation for amount
document.getElementById('amount').addEventListener('input', function() {
    const value = parseFloat(this.value);
    if (value <= 0) {
        this.setCustomValidity('මුදල 0 ට වඩා වැඩි විය යුතුය / Amount must be greater than 0');
    } else {
        this.setCustomValidity('');
    }
});

// Event listeners for search functionality
document.getElementById('searchBtn').addEventListener('click', searchUsers);
document.getElementById('userSearch').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        searchUsers();
    }
});

// Close search results when clicking outside
document.addEventListener('click', function(e) {
    const searchResults = document.getElementById('searchResults');
    const userSearch = document.getElementById('userSearch');
    const searchBtn = document.getElementById('searchBtn');
    
    if (!searchResults.contains(e.target) && e.target !== userSearch && e.target !== searchBtn) {
        searchResults.style.display = 'none';
    }
});

// Initialize form on page load
document.addEventListener('DOMContentLoaded', function() {
    // Clear any existing values in referral field (keep only numbers)
    const referralInput = document.getElementById('referral');
    referralInput.value = referralInput.value.replace(/\D/g, '').slice(0, 8);
    
    // Initialize balance update
    updateBalance();
    setInterval(updateBalance, 3000); // Update every 3 seconds
});

// Redirect to dashboard when back button is pressed
history.pushState(null, null, location.href);
window.onpopstate = function() {
    window.location.href = '../dashboard.php';
};

// Auto-format amount display
document.getElementById('amount').addEventListener('blur', function() {
    const value = parseFloat(this.value);
    if (!isNaN(value) && value > 0) {
        this.value = value.toFixed(2);
    }
});
</script>

<?php include '../../includes/user_auto_refresh.php'; ?>
</body>
</html>
