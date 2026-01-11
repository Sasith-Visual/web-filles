<?php
session_start();
require_once '../includes/config.php';

// Language support
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'si'; // Default to Sinhala

// Language translations
$translations = [
    'si' => [
        'title' => 'පරිශීලක පැතිකඩ - MACiNTERNAL',
        'welcome' => 'ආයුබෝවන්',
        'back_to_dashboard' => '← පුවරුවට ආපසු',
        'total_balance' => 'මුළු ඉතිරිය',
        'share_value' => 'කොටස් වටිනාකම',
        'current_share_price' => 'වර්තමාන කොටස් මිල',
        'your_shares' => 'ඔබගේ කොටස්',
        'total_shares' => 'මුළු කොටස්',
        'account_info' => 'ගිණුම් තොරතුරු',
        'mobile_number' => 'දුරකථන අංකය',
        'id_number' => 'හැඳුනුම්පත් අංකය',
        'shares_owned' => 'හිමි කොටස්',
        'share_price' => 'කොටස් මිල',
        'referral_code' => 'යොමු අංකය',
        'member_since' => 'සාමාජිකයෙක් වූ දිනය',
        'withdraw_funds' => 'අරමුදල් ආපසු ගැනීම',
        'amount_to_withdraw' => 'ආපසු ගත යුතු මුදල (රුපියල්)',
        'enter_amount' => 'මුදල ඇතුලත් කරන්න',
        'withdraw_to_main_balance' => 'ප්‍රධාන ඉතිරියට ආපසු ගන්න',
        'available_for_withdrawal' => 'ආපසු ගැනීමට ලබා ගත හැකිය:',
        'change_password' => 'මුරපදය වෙනස් කරන්න',
        'new_password' => 'නව මුරපදය',
        'confirm_password' => 'මුරපදය තහවුරු කරන්න',
        'enter_new_password' => 'නව මුරපදය ඇතුලත් කරන්න',
        'update_password' => 'මුරපදය යාවත්කාලීන කරන්න',
        'share_price_history' => 'කොටස් මිල ඉතිහාසය',
        'current' => 'වර්තමාන:',
        'main_balance' => 'ප්‍රධාන ඉතිරිය',
        'personal_income' => 'පෞද්ගලික ආදායම',
        'team_income' => 'කණ්ඩායම් ආදායම',
        'family_income' => 'පවුල් ආදායම',
        'lifetime_personal' => 'ජීවිත කාල පෞද්ගලික',
        'lifetime_group' => 'ජීවිත කාල කණ්ඩායම්',
        'lifetime_family' => 'ජීවිත කාල පවුල්',
        'shares' => 'කොටස්',
        'shares_value' => 'කොටස් වටිනාකම',
        'success' => 'සාර්ථකයි!',
        'error' => 'දෝෂයකි!',
        'withdraw_success' => 'රුපියල් %s සාර්ථකව ආපසු ගන්නා ලදී. ඔබගේ ප්‍රධාන ඉතිරියට එක් කරන ලදී.',
        'password_updated' => 'මුරපදය සාර්ථකව යාවත්කාලීන කරන ලදී!',
        'security_error' => 'ආරක්ෂක දෝෂය: වලංගු නොවන ටෝකනයකි',
        'form_resubmitted' => 'මෙම පෝරමය දැනටමත් යොමු කර ඇත.',
        'invalid_amount' => 'කරුණාකර වලංගු මුදලක් ඇතුලත් කරන්න',
        'max_withdrawal' => 'උපරිම ආපසු ගැනීමේ මුදල රුපියල් 10,000,000 කි',
        'insufficient_funds' => 'ප්‍රමාණවත් අරමුදල් නොමැත. ලබා ගත හැකිය: රුපියල් %s',
        'password_length' => 'මුරපදය අවම වශයෙන් අකුරු 8 ක් විය යුතුය',
        'password_uppercase' => 'මුරපදයේ අවම වශයෙන් එක් විශාල අකුරක්වත් අඩංගු විය යුතුය',
        'password_lowercase' => 'මුරපදයේ අවම වශයෙන් එක් කුඩා අකුරක්වත් අඩංගු විය යුතුය',
        'password_number' => 'මුරපදයේ අවම වශයෙන් එක් අංකයක්වත් අඩංගු විය යුතුය',
        'password_mismatch' => 'මුරපද නොගැලපේ'
    ],
    'en' => [
        'title' => 'User Profile - MACiNTERNAL',
        'welcome' => 'Welcome',
        'back_to_dashboard' => '← BACK TO DASHBOARD',
        'total_balance' => 'Total Balance',
        'share_value' => 'Share Value',
        'current_share_price' => 'Current Share Price',
        'your_shares' => 'Your Shares',
        'total_shares' => 'Total Shares',
        'account_info' => 'Account Information',
        'mobile_number' => 'Mobile Number',
        'id_number' => 'ID Number',
        'shares_owned' => 'Shares Owned',
        'share_price' => 'Share Price',
        'referral_code' => 'Referral Code',
        'member_since' => 'Member Since',
        'withdraw_funds' => 'Withdraw Funds',
        'amount_to_withdraw' => 'Amount to Withdraw (LKR)',
        'enter_amount' => 'Enter amount',
        'withdraw_to_main_balance' => 'Withdraw to Main Balance',
        'available_for_withdrawal' => 'Available for withdrawal:',
        'change_password' => 'Change Password',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm Password',
        'enter_new_password' => 'Enter new password',
        'update_password' => 'Update Password',
        'share_price_history' => 'Share Price History',
        'current' => 'Current:',
        'main_balance' => 'Main Balance',
        'personal_income' => 'Personal Income',
        'team_income' => 'Team Income',
        'family_income' => 'Family Income',
        'lifetime_personal' => 'Lifetime Personal',
        'lifetime_group' => 'Lifetime Team',
        'lifetime_family' => 'Lifetime Family',
        'shares' => 'shares',
        'shares_value' => 'Shares Value',
        'success' => 'Success!',
        'error' => 'Error!',
        'withdraw_success' => 'Successfully withdrew LKR %s. Added to your main balance.',
        'password_updated' => 'Password updated successfully!',
        'security_error' => 'Security error: Invalid token',
        'form_resubmitted' => 'This form has already been submitted.',
        'invalid_amount' => 'Please enter a valid amount',
        'max_withdrawal' => 'Maximum withdrawal amount is LKR 10,000,000',
        'insufficient_funds' => 'Insufficient funds. Available: LKR %s',
        'password_length' => 'Password must be at least 8 characters long',
        'password_uppercase' => 'Password must contain at least one uppercase letter',
        'password_lowercase' => 'Password must contain at least one lowercase letter',
        'password_number' => 'Password must contain at least one number',
        'password_mismatch' => 'Passwords do not match'
    ]
];

$t = $translations[$lang];

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// API endpoints must be at the VERY TOP before any output
if (isset($_GET['get_current_price'])) {
    header('Content-Type: application/json');
    
    // Simple cache for price data
    $cache_file = '../cache/current_price.cache';
    $cache_time = 1; // 1 second cache
    
    // Create cache directory if it doesn't exist
    if (!is_dir('../cache')) {
        mkdir('../cache', 0755, true);
    }
    
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_time) {
        $price = file_get_contents($cache_file);
    } else {
        $price_stmt = $conn->query("SELECT price FROM shares_price ORDER BY updated_at DESC LIMIT 1");
        $row = $price_stmt->fetch_assoc();
        $price = $row['price'] ?? 0;
        file_put_contents($cache_file, $price);
    }
    
    echo json_encode(['price' => $price]);
    exit();
}

if (isset($_GET['get_price_updates'])) {
    header('Content-Type: application/json');
    
    $updates_stmt = $conn->query("
        SELECT price, change_amount, reason, created_at 
        FROM share_price_history 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    
    $price_updates = [];
    while ($row = $updates_stmt->fetch_assoc()) {
        $price_updates[] = $row;
    }
    
    echo json_encode(['updates' => $price_updates]);
    exit();
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found");
}

$user = $result->fetch_assoc();

// Fetch latest share price
$share_result = $conn->query("SELECT price, total_shares FROM shares_price ORDER BY updated_at DESC LIMIT 1");
$share_row = $share_result->fetch_assoc();
$share_price = $share_row['price'] ?? 0;
$total_shares = $share_row['total_shares'] ?? 700;

// Handle form submissions
$message = '';
$message_type = '';

// CSRF protection - generate token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = $t['security_error'];
        $message_type = "error";
    } else {
        // Prevent form resubmission
        if (isset($_SESSION['last_post']) && $_SESSION['last_post'] == serialize($_POST)) {
            $message = $t['form_resubmitted'];
            $message_type = "error";
        } else {
            $_SESSION['last_post'] = serialize($_POST);
            
            if (isset($_POST['withdraw_amount'])) {
                $amount = floatval($_POST['withdraw_amount']);
                
                if ($amount <= 0) {
                    $message = $t['invalid_amount'];
                    $message_type = "error";
                } elseif ($amount > 10000000) { // Add reasonable limit
                    $message = $t['max_withdrawal'];
                    $message_type = "error";
                } else {
                    // Calculate available balance
                    $family_available = $user['family_income'] * $user['shares'];
                    $group_available = $user['group_income'];
                    $personal_available = $user['personal_income'];
                    $total_available = $family_available + $group_available + $personal_available;
                    
                    if ($amount > $total_available) {
                        $message = sprintf($t['insufficient_funds'], number_format($total_available, 2));
                        $message_type = "error";
                    } else {
                        // Start transaction
                        $conn->begin_transaction();
                        
                        try {
                            // Store original values
                            $original_personal = (float)$user['personal_income'];
                            $original_group = (float)$user['group_income'];
                            $original_family = (float)$user['family_income'];
                            $original_balance = (float)$user['balance'];
                            
                            // Get current lifetime values
                            $current_lifetime_personal = (float)($user['lifetime_personal_income'] ?? 0);
                            $current_lifetime_group = (float)($user['lifetime_group_income'] ?? 0);
                            $current_lifetime_family = (float)($user['lifetime_family_income'] ?? 0);
                            
                            // Initialize variables to track withdrawals
                            $withdrawn_personal = 0;
                            $withdrawn_group = 0;
                            $withdrawn_family = 0;
                            $remaining = $amount;
                            
                            // 1. Deduct from personal income first and track withdrawal
                            if ($remaining > 0 && $original_personal > 0) {
                                $withdrawn_personal = min($remaining, $original_personal);
                                $user['personal_income'] = $original_personal - $withdrawn_personal;
                                $remaining -= $withdrawn_personal;
                            }
                            
                            // 2. Deduct from group income and track withdrawal
                            if ($remaining > 0 && $original_group > 0) {
                                $withdrawn_group = min($remaining, $original_group);
                                $user['group_income'] = $original_group - $withdrawn_group;
                                $remaining -= $withdrawn_group;
                            }
                            
                            // 3. Deduct from family income (per share deduction) and track withdrawal
                            if ($remaining > 0 && $original_family > 0 && $user['shares'] > 0) {
                                // Calculate how much family income needs to be withdrawn
                                $withdrawn_family = $remaining;
                                
                                // Calculate deduction per share
                                $deduct_per_share = $withdrawn_family / $user['shares'];
                                $user['family_income'] = $original_family - $deduct_per_share;
                                
                                // Ensure we don't go negative
                                if ($user['family_income'] < 0) {
                                    $user['family_income'] = 0;
                                    // Adjust withdrawn amount if we hit zero
                                    $withdrawn_family = $original_family * $user['shares'];
                                }
                                $remaining = 0;
                            }
                            
                            // Calculate actual withdrawn amount
                            $actual_withdrawn = $amount - $remaining;
                            
                            // Update lifetime income totals
                            $new_lifetime_personal = $current_lifetime_personal + $withdrawn_personal;
                            $new_lifetime_group = $current_lifetime_group + $withdrawn_group;
                            $new_lifetime_family = $current_lifetime_family + $withdrawn_family;
                            
                            // Update user balance (add to main balance)
                            $new_balance = $original_balance + $actual_withdrawn;
                            
                            // Update database with all values including lifetime totals
                            $update_stmt = $conn->prepare("UPDATE users SET 
                                personal_income = ?, 
                                group_income = ?, 
                                family_income = ?, 
                                balance = ?,
                                lifetime_personal_income = ?,
                                lifetime_group_income = ?,
                                lifetime_family_income = ?
                                WHERE id = ?");
                            
                            $update_stmt->bind_param('dddddddi', 
                                $user['personal_income'], 
                                $user['group_income'], 
                                $user['family_income'], 
                                $new_balance,
                                $new_lifetime_personal,
                                $new_lifetime_group,
                                $new_lifetime_family,
                                $user_id
                            );
                            
                            if (!$update_stmt->execute()) {
                                throw new Exception("Error updating user data: " . $conn->error);
                            }
                            
                            // Commit transaction
                            $conn->commit();
                            
                            $message = sprintf($t['withdraw_success'], number_format($actual_withdrawn, 2));
                            $message_type = "success";
                            
                            // Refresh user data
                            $stmt->execute();
                            $user = $stmt->get_result()->fetch_assoc();
                            
                            // Clear the last POST to allow new submissions
                            unset($_SESSION['last_post']);
                            
                        } catch (Exception $e) {
                            // Rollback on error
                            $conn->rollback();
                            $message = "Error processing withdrawal: " . $e->getMessage();
                            $message_type = "error";
                        }
                    }
                }
            }
            
            if (isset($_POST['change_password']) && !empty($_POST['new_password'])) {
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (strlen($new_password) < 8) {
                    $message = $t['password_length'];
                    $message_type = "error";
                } elseif (!preg_match('/[A-Z]/', $new_password)) {
                    $message = $t['password_uppercase'];
                    $message_type = "error";
                } elseif (!preg_match('/[a-z]/', $new_password)) {
                    $message = $t['password_lowercase'];
                    $message_type = "error";
                } elseif (!preg_match('/[0-9]/', $new_password)) {
                    $message = $t['password_number'];
                    $message_type = "error";
                } elseif ($new_password !== $confirm_password) {
                    $message = $t['password_mismatch'];
                    $message_type = "error";
                } else {
                    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                    $pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $pass_stmt->bind_param('si', $new_hash, $user_id);
                    
                    if ($pass_stmt->execute()) {
                        $message = $t['password_updated'];
                        $message_type = "success";
                        // Clear the last POST to allow new submissions
                        unset($_SESSION['last_post']);
                    } else {
                        $message = "Error updating password";
                        $message_type = "error";
                    }
                }
            }
        }
    }
}

// Calculate current totals
$family_total = $user['family_income'] * $user['shares'];
$group_total = (float)$user['group_income'];
$personal_total = (float)$user['personal_income'];
$total_income = $family_total + $group_total + $personal_total;
$total_balance = $user['balance'] + $total_income;

// Get lifetime totals from database
$lifetime_personal = isset($user['lifetime_personal_income']) ? (float)$user['lifetime_personal_income'] : 0;
$lifetime_group = isset($user['lifetime_group_income']) ? (float)$user['lifetime_group_income'] : 0;
$lifetime_family = isset($user['lifetime_family_income']) ? (float)$user['lifetime_family_income'] : 0;
$lifetime_total = $lifetime_personal + $lifetime_group + $lifetime_family;

// Fetch share price history for chart (last 30 days)
$history_stmt = $conn->query("
    SELECT DISTINCT DATE(created_at) as date, 
           (SELECT price FROM share_price_history h2 
            WHERE DATE(h2.created_at) = DATE(sph.created_at) 
            ORDER BY h2.created_at DESC LIMIT 1) as latest_price
    FROM share_price_history sph 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER BY date ASC
");

$chart_data = [];
$chart_labels = [];

while ($row = $history_stmt->fetch_assoc()) {
    if ($row['latest_price'] !== null) {
        $chart_data[] = floatval($row['latest_price']);
        $chart_labels[] = date('M d', strtotime($row['date']));
    }
}

// If no history, use current price for last 7 days
if (empty($chart_data)) {
    $current_price = floatval($share_price);
    $chart_data = array_fill(0, 7, $current_price);
    
    // Generate labels for last 7 days
    $chart_labels = [];
    for ($i = 6; $i >= 0; $i--) {
        $chart_labels[] = date('M d', strtotime("-$i days"));
    }
} else {
    // Ensure we have at least 7 data points
    $data_count = count($chart_data);
    if ($data_count < 7) {
        $current_price = floatval($share_price);
        $needed = 7 - $data_count;
        for ($i = 0; $i < $needed; $i++) {
            array_unshift($chart_data, $current_price);
            array_unshift($chart_labels, date('M d', strtotime("-" . ($needed - $i + $data_count) . " days")));
        }
    }
}

// Fetch last 10 share price updates for table
$updates_stmt = $conn->query("
    SELECT price, change_amount, reason, created_at 
    FROM share_price_history 
    ORDER BY created_at DESC 
    LIMIT 10
");
$price_updates = [];
while ($row = $updates_stmt->fetch_assoc()) {
    $price_updates[] = $row;
}

// Calculate share value
$share_value = $user['shares'] * $share_price;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['title']; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #035e33ff;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .profile-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            text-align: center;
            position: relative;
            border: 1px solid #e0e0e0;
        }
        
        .profile-header h1 {
            color: #187661;
            margin-bottom: 10px;
            font-size: 28px;
            font-weight: 600;
        }
        
        .profile-header .email {
            color: #666;
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        .back-btn {
            position: absolute;
            left: 30px;
            top: 30px;
            background: #187661;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .back-btn:hover {
            background: #0d5c4a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(24, 118, 97, 0.3);
        }
        
        .language-switcher {
            position: absolute;
            right: 30px;
            top: 30px;
        }
        
        .lang-btn {
            background: #f0f0f0;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            color: #187661;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .lang-btn:hover {
            background: #e0e0e0;
        }
        
        .lang-btn.active {
            background: #187661;
            color: white;
        }
        
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e0e0e0;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }
        
        .card h3 {
            color: #187661;
            margin-bottom: 20px;
            font-size: 18px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }
        
        .card h3 .small {
            font-size: 14px;
            color: #888;
            font-weight: normal;
        }
        
        .balance-section {
            background: linear-gradient(135deg, #000000ff 0%, #363535ff 100%);
            color: white;
        }
        
        .balance-section h3 {
            color: white;
            border-bottom-color: rgba(255,255,255,0.3);
        }
        
        .balance-amount {
            font-size: 36px;
            font-weight: 700;
            margin: 20px 0;
            text-align: center;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .share-value {
            font-size: 20px;
            text-align: center;
            margin-bottom: 20px;
            opacity: 0.95;
            font-weight: 500;
        }
        
        .income-breakdown {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .income-item {
            text-align: center;
            padding: 15px;
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            transition: background 0.3s ease;
            backdrop-filter: blur(10px);
            position: relative;
        }
        
        .income-item:hover {
            background: rgba(255,255,255,0.25);
        }
        
        .income-label {
            font-size: 14px;
            color: rgba(255,255,255,0.9);
            margin-bottom: 8px;
            display: block;
            font-weight: 500;
        }
        
        .income-value {
            font-size: 18px;
            font-weight: 600;
            display: block;
        }
        
        .lifetime-value {
            font-size: 11px;
            color: rgba(255,255,255,0.7);
            margin-top: 5px;
            font-style: italic;
            display: block;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f9f9f9;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #187661;
            background: white;
            box-shadow: 0 0 0 3px rgba(24, 118, 97, 0.1);
        }
        
        .btn {
            background: linear-gradient(135deg, #187661 0%, #0d5c4a 100%);
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn:hover {
            background: linear-gradient(135deg, #0d5c4a 0%, #187661 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(24, 118, 97, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #666 0%, #444 100%);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #444 0%, #666 100%);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }
        
        .updates-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .updates-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }
        
        .updates-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            color: #333;
        }
        
        .updates-table tr:hover {
            background: #f8f9fa;
        }
        
        .price-change {
            font-weight: bold;
        }
        
        .price-change.positive {
            color: #187661;
            background: rgba(24, 118, 97, 0.1);
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .price-change.negative {
            color: #0d5c4a;
            background: rgba(13, 92, 74, 0.1);
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .share-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.2);
        }
        
        .share-item {
            text-align: center;
        }
        
        .share-label {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .share-amount {
            font-size: 16px;
            font-weight: 600;
        }
        
        .note {
            margin-top: 10px;
            font-size: 13px;
            color: #666;
            line-height: 1.4;
        }
        
        .lifetime-info {
            display: block;
            font-size: 11px;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }
        
        @media (max-width: 768px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .income-breakdown {
                grid-template-columns: 1fr;
            }
            
            .back-btn {
                position: relative;
                left: 0;
                top: 0;
                margin-bottom: 15px;
                display: inline-flex;
                width: auto;
            }
            
            .language-switcher {
                position: relative;
                right: 0;
                top: 0;
                margin-bottom: 15px;
                text-align: center;
            }
            
            .profile-header {
                text-align: center;
                padding: 20px;
            }
            
            .balance-amount {
                font-size: 28px;
            }
            
            .share-info {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <div class="profile-header">
            <a href="dashboard.php" class="back-btn">
                <span>←</span>
                <span class="lang-si"><?php echo $t['back_to_dashboard']; ?></span>
                <span class="lang-en" style="display: none;"><?php echo $translations['en']['back_to_dashboard']; ?></span>
            </a>
            
            <div class="language-switcher">
                <button class="lang-btn <?php echo $lang == 'si' ? 'active' : ''; ?>" onclick="switchLanguage('si')">සිං</button>
                <button class="lang-btn <?php echo $lang == 'en' ? 'active' : ''; ?>" onclick="switchLanguage('en')">EN</button>
            </div>
            
            <h1>
                <span class="lang-si"><?php echo $t['welcome']; ?>, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <span class="lang-en" style="display: none;"><?php echo $translations['en']['welcome']; ?>, <?php echo htmlspecialchars($user['full_name']); ?></span>
            </h1>
            <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php if ($message_type == 'success'): ?>
                    <span>✅</span>
                <?php else: ?>
                    <span>❌</span>
                <?php endif; ?>
                <span><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        
        <div class="dashboard">
            <div class="card balance-section">
                <h3>
                    <span class="lang-si"><?php echo $t['total_balance']; ?></span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['total_balance']; ?></span>
                </h3>
                <div class="balance-amount">
                    LKR <?php echo number_format($total_balance, 2); ?>
                </div>
                
                <div class="share-value" id="shareValueDisplay">
                    <span class="lang-si"><?php echo $t['shares_value']; ?>:</span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['shares_value']; ?>:</span>
                    LKR <?php echo number_format($share_value, 2); ?>
                </div>
                
                <div class="share-info">
                    <div class="share-item">
                        <div class="share-label">
                            <span class="lang-si"><?php echo $t['current_share_price']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['current_share_price']; ?></span>
                        </div>
                        <div class="share-amount" id="currentPriceDisplay">LKR <?php echo number_format($share_price, 2); ?></div>
                    </div>
                    <div class="share-item">
                        <div class="share-label">
                            <span class="lang-si"><?php echo $t['your_shares']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['your_shares']; ?></span>
                        </div>
                        <div class="share-amount"><?php echo $user['shares']; ?></div>
                    </div>
                    <div class="share-item">
                        <div class="share-label">
                            <span class="lang-si"><?php echo $t['total_shares']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['total_shares']; ?></span>
                        </div>
                        <div class="share-amount"><?php echo $total_shares; ?></div>
                    </div>
                </div>
                
                <div class="income-breakdown">
                    <div class="income-item">
                        <span class="income-label">
                            <span class="lang-si"><?php echo $t['main_balance']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['main_balance']; ?></span>
                        </span>
                        <span class="income-value">LKR <?php echo number_format($user['balance'], 2); ?></span>
                    </div>
                    <div class="income-item">
                        <span class="income-label">
                            <span class="lang-si"><?php echo $t['personal_income']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['personal_income']; ?></span>
                        </span>
                        <span class="income-value">LKR <?php echo number_format($personal_total, 2); ?></span>
                        <span class="lifetime-value">
                            <?php echo $t['lifetime_personal']; ?>: LKR <?php echo number_format($lifetime_personal, 2); ?>
                        </span>
                    </div>
                    <div class="income-item">
                        <span class="income-label">
                            <span class="lang-si"><?php echo $t['team_income']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['team_income']; ?></span>
                        </span>
                        <span class="income-value">LKR <?php echo number_format($group_total, 2); ?></span>
                        <span class="lifetime-value">
                            <?php echo $t['lifetime_group']; ?>: LKR <?php echo number_format($lifetime_group, 2); ?>
                        </span>
                    </div>
                    <div class="income-item">
                        <span class="income-label">
                            <span class="lang-si"><?php echo $t['family_income']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['family_income']; ?></span>
                        </span>
                        <span class="income-value">LKR <?php echo number_format($family_total, 2); ?></span>
                        <span class="lifetime-value">
                            <?php echo $t['lifetime_family']; ?>: LKR <?php echo number_format($lifetime_family, 2); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h3>
                    <span class="lang-si"><?php echo $t['account_info']; ?></span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['account_info']; ?></span>
                </h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['mobile_number']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['mobile_number']; ?></span>
                        </span>
                        <span class="info-value"><?php echo htmlspecialchars($user['phone_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['id_number']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['id_number']; ?></span>
                        </span>
                        <span class="info-value"><?php echo htmlspecialchars($user['id_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['shares_owned']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['shares_owned']; ?></span>
                        </span>
                        <span class="info-value"><?php echo $user['shares']; ?> 
                            <span class="lang-si"><?php echo $t['shares']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['shares']; ?></span>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['share_price']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['share_price']; ?></span>
                        </span>
                        <span class="info-value">LKR <?php echo number_format($share_price, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['referral_code']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['referral_code']; ?></span>
                        </span>
                        <span class="info-value" style="color: #187661; font-weight: bold;"><?php echo htmlspecialchars($user['referral_code']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">
                            <span class="lang-si"><?php echo $t['member_since']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['member_since']; ?></span>
                        </span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="dashboard">
            <div class="card">
                <h3>
                    <span class="lang-si"><?php echo $t['withdraw_funds']; ?></span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['withdraw_funds']; ?></span>
                </h3>
                <form method="POST" id="withdrawForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="form-group">
                        <label>
                            <span class="lang-si"><?php echo $t['amount_to_withdraw']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['amount_to_withdraw']; ?></span>
                        </label>
                        <input type="number" name="withdraw_amount" step="0.01" min="0.01" max="10000000" 
                               placeholder="<?php echo $t['enter_amount']; ?>" required
                               value="0.00">
                    </div>
                    <button type="submit" class="btn" id="withdrawBtn">
                        <span>💳</span>
                        <span class="lang-si"><?php echo $t['withdraw_to_main_balance']; ?></span>
                        <span class="lang-en" style="display: none;"><?php echo $translations['en']['withdraw_to_main_balance']; ?></span>
                    </button>
                    <p class="note">
                        <span class="lang-si"><?php echo $t['available_for_withdrawal']; ?> LKR <?php echo number_format($total_income, 2); ?></span>
                        <span class="lang-en" style="display: none;"><?php echo $translations['en']['available_for_withdrawal']; ?> LKR <?php echo number_format($total_income, 2); ?></span>
                        <br>
                        <small>
                            <span class="lang-si">ආපසු ගත් අරමුදල් ඔබගේ ප්‍රධාන ඉතිරියට එක් කරනු ලැබේ</span>
                            <span class="lang-en" style="display: none;">Withdrawn funds will be added to your main balance</span>
                        </small>
                    </p>
                </form>
            </div>
            
            <div class="card">
                <h3>
                    <span class="lang-si"><?php echo $t['change_password']; ?></span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['change_password']; ?></span>
                </h3>
                <form method="POST" id="passwordForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="form-group">
                        <label>
                            <span class="lang-si"><?php echo $t['new_password']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['new_password']; ?></span>
                        </label>
                        <input type="password" name="new_password" 
                               placeholder="<?php echo $t['enter_new_password']; ?>" required 
                               pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$"
                               title="<?php echo $t['password_length'] . '. ' . $t['password_uppercase'] . '. ' . $t['password_lowercase'] . '. ' . $t['password_number']; ?>">
                    </div>
                    <div class="form-group">
                        <label>
                            <span class="lang-si"><?php echo $t['confirm_password']; ?></span>
                            <span class="lang-en" style="display: none;"><?php echo $translations['en']['confirm_password']; ?></span>
                        </label>
                        <input type="password" name="confirm_password" 
                               placeholder="<?php echo $translations['en']['enter_new_password']; ?>" required>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-secondary">
                        <span>🔒</span>
                        <span class="lang-si"><?php echo $t['update_password']; ?></span>
                        <span class="lang-en" style="display: none;"><?php echo $translations['en']['update_password']; ?></span>
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <h3>
                <span class="lang-si"><?php echo $t['share_price_history']; ?></span>
                <span class="lang-en" style="display: none;"><?php echo $translations['en']['share_price_history']; ?></span>
                <span class="small" id="currentPriceLabel">
                    <span class="lang-si"><?php echo $t['current']; ?></span>
                    <span class="lang-en" style="display: none;"><?php echo $translations['en']['current']; ?></span>
                    LKR <?php echo number_format($share_price, 2); ?>
                </span>
            </h3>
            <div class="chart-container">
                <canvas id="stockChart"></canvas>
            </div>
        </div>
    </div>
    
    <script>
    // Language switching
    function switchLanguage(lang) {
        // Update active buttons
        document.querySelectorAll('.lang-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`.lang-btn[onclick="switchLanguage('${lang}')"]`).classList.add('active');
        
        // Show/hide language elements
        document.querySelectorAll('.lang-si').forEach(el => {
            el.style.display = lang === 'si' ? 'inline' : 'none';
        });
        document.querySelectorAll('.lang-en').forEach(el => {
            el.style.display = lang === 'en' ? 'inline' : 'none';
        });
        
        // Update page title
        document.title = lang === 'si' ? 'පරිශීලක පැතිකඩ - MACiNTERNAL' : 'User Profile - MACiNTERNAL';
        
        // Send language preference to server
        fetch('set_language.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `lang=${lang}`
        });
    }
    
    // Set initial language display
    document.addEventListener('DOMContentLoaded', function() {
        const currentLang = '<?php echo $lang; ?>';
        document.querySelectorAll('.lang-si').forEach(el => {
            el.style.display = currentLang === 'si' ? 'inline' : 'none';
        });
        document.querySelectorAll('.lang-en').forEach(el => {
            el.style.display = currentLang === 'en' ? 'inline' : 'none';
        });
    });

    // Real-time price update function
    let currentPrice = <?php echo $share_price; ?>;
    let priceUpdateInterval = 1000; // 1 second
    let errorCount = 0;
    let maxErrors = 5;
    let stockChart = null;

    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        initializeChart();
        setupFormHandlers();
        startRealTimeUpdates();
        setupTableUpdates();
    });

    function initializeChart() {
        const ctx = document.getElementById('stockChart').getContext('2d');
        
        const chartData = {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Share Price (LKR)',
                data: <?php echo json_encode($chart_data); ?>,
                borderColor: '#187661',
                backgroundColor: 'rgba(24, 118, 97, 0.1)',
                borderWidth: 3,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#0d5c4a',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        };

        const config = {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return 'Price: LKR ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return 'LKR ' + value.toFixed(2);
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'nearest'
                }
            }
        };
        
        stockChart = new Chart(ctx, config);
    }

    function setupFormHandlers() {
        const withdrawForm = document.getElementById('withdrawForm');
        const passwordForm = document.getElementById('passwordForm');
        const withdrawBtn = document.getElementById('withdrawBtn');
        
        if (withdrawForm) {
            withdrawForm.addEventListener('submit', function(e) {
                const amountInput = this.querySelector('[name="withdraw_amount"]');
                const amount = parseFloat(amountInput.value);
                const available = <?php echo $total_income; ?>;
                
                if (amount <= 0 || isNaN(amount)) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'කරුණාකර වලංගු මුදලක් ඇතුලත් කරන්න' : 'Please enter a valid amount');
                    return;
                }
                
                if (amount > available) {
                    e.preventDefault();
                    alert((document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'ප්‍රමාණවත් අරමුදල් නොමැත. ලබා ගත හැකිය: LKR ' : 'Insufficient funds. Available: LKR ') + 
                        available.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    return;
                }
                
                withdrawBtn.disabled = true;
                withdrawBtn.innerHTML = '⌛ ' + (document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                    'සැකසෙමින්...' : 'Processing...');
            });
        }
        
        if (passwordForm) {
            passwordForm.addEventListener('submit', function(e) {
                const newPass = this.querySelector('[name="new_password"]').value;
                const confirmPass = this.querySelector('[name="confirm_password"]').value;
                
                if (newPass !== confirmPass) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'මුරපද නොගැලපේ!' : 'Passwords do not match!');
                    return;
                }
                
                // Additional password validation
                if (newPass.length < 8) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'මුරපදය අවම වශයෙන් අකුරු 8 ක් විය යුතුය' : 'Password must be at least 8 characters long');
                    return;
                }
                
                if (!/[A-Z]/.test(newPass)) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'මුරපදයේ අවම වශයෙන් එක් විශාල අකුරක්වත් අඩංගු විය යුතුය' : 'Password must contain at least one uppercase letter');
                    return;
                }
                
                if (!/[a-z]/.test(newPass)) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'මුරපදයේ අවම වශයෙන් එක් කුඩා අකුරක්වත් අඩංගු විය යුතුය' : 'Password must contain at least one lowercase letter');
                    return;
                }
                
                if (!/[0-9]/.test(newPass)) {
                    e.preventDefault();
                    alert(document.querySelector('.lang-btn.active').textContent === 'සිං' ? 
                        'මුරපදයේ අවම වශයෙන් එක් අංකයක්වත් අඩංගු විය යුතුය' : 'Password must contain at least one number');
                    return;
                }
            });
        }
        
        // Clear form resubmission flag on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    }

    async function updateCurrentPrice() {
        try {
            const response = await fetch(`?get_current_price=1&t=${Date.now()}`);
            
            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();
            errorCount = 0; // Reset error count on success
            
            if (data.price && data.price !== currentPrice) {
                currentPrice = parseFloat(data.price);
                updatePriceDisplay(currentPrice);
            }
            
            // Update chart data with new price
            updateChartPrice(data.price);
            
        } catch (error) {
            console.error('Price update failed:', error);
            errorCount++;
            
            if (errorCount >= maxErrors) {
                // Increase interval on repeated errors
                priceUpdateInterval = Math.min(priceUpdateInterval * 2, 30000);
                console.log(`Reduced update frequency to ${priceUpdateInterval}ms`);
            }
        }
        
        // Schedule next update
        setTimeout(updateCurrentPrice, priceUpdateInterval);
    }

    function updatePriceDisplay(newPrice) {
        // Update current price display
        const priceElement = document.getElementById('currentPriceDisplay');
        if (priceElement) {
            const oldPrice = parseFloat(priceElement.textContent.replace('LKR ', '').replace(/,/g, ''));
            priceElement.textContent = 'LKR ' + newPrice.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            
            // Add animation for price change
            if (oldPrice && oldPrice !== newPrice) {
                priceElement.style.color = newPrice > oldPrice ? '#28a745' : '#dc3545';
                setTimeout(() => {
                    priceElement.style.color = '';
                }, 1000);
            }
        }
        
        // Update share value
        const userShares = <?php echo $user['shares']; ?>;
        const shareValue = userShares * newPrice;
        const shareValueElement = document.getElementById('shareValueDisplay');
        if (shareValueElement) {
            const isSinhala = document.querySelector('.lang-btn.active').textContent === 'සිං';
            const label = isSinhala ? 'කොටස් වටිනාකම:' : 'Share Value:';
            shareValueElement.innerHTML = label + ' LKR ' + shareValue.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
        
        // Update "Current" label in chart section
        const chartCurrentPrice = document.getElementById('currentPriceLabel');
        if (chartCurrentPrice) {
            const isSinhala = document.querySelector('.lang-btn.active').textContent === 'සිං';
            const label = isSinhala ? 'වර්තමාන:' : 'Current:';
            chartCurrentPrice.innerHTML = label + ' LKR ' + newPrice.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }

    function updateChartPrice(newPrice) {
        if (!stockChart) return;
        
        const chart = stockChart;
        const currentTime = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        
        // Add new data point
        chart.data.labels.push(currentTime);
        chart.data.datasets[0].data.push(parseFloat(newPrice));
        
        // Keep only last 20 data points for real-time view
        if (chart.data.labels.length > 20) {
            chart.data.labels.shift();
            chart.data.datasets[0].data.shift();
        }
        
        chart.update('quiet'); // Update without animation for performance
    }

    async function updatePriceTable() {
        try {
            const response = await fetch(`?get_price_updates=1&t=${Date.now()}`);
            if (response.ok) {
                const data = await response.json();
                if (data.updates && data.updates.length > 0) {
                    updateTableRows(data.updates);
                }
            }
        } catch (error) {
            console.error('Failed to update price table:', error);
        }
    }

    function updateTableRows(updates) {
        const tbody = document.getElementById('priceUpdatesTable');
        if (!tbody) return;
        
        // Clear existing rows
        tbody.innerHTML = '';
        
        // Add new rows
        updates.forEach(update => {
            const row = document.createElement('tr');
            const changeClass = update.change_amount >= 0 ? 'positive' : 'negative';
            const changeSign = update.change_amount >= 0 ? '+' : '';
            const date = new Date(update.created_at);
            const formattedDate = date.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            row.innerHTML = `
                <td>${formattedDate}</td>
                <td>LKR ${parseFloat(update.price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                <td>
                    <span class="price-change ${changeClass}">
                        ${changeSign}${parseFloat(update.change_amount).toFixed(8)}
                    </span>
                </td>
                <td>${update.reason}</td>
            `;
            
            tbody.appendChild(row);
        });
    }

    function startRealTimeUpdates() {
        setTimeout(updateCurrentPrice, 1000); // Start after 1 second
    }

    function setupTableUpdates() {
        // Update table every 30 seconds
        setInterval(updatePriceTable, 30000);
    }

    // Disable page auto-refresh since we have real-time updates
    </script>
</body>
</html>