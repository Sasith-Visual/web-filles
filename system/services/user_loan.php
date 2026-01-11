<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

// Enhanced security - require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../../includes/config.php';

$user_id = (int)$_SESSION['user_id'];

// Get user data with loan information
$user_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    header("Location: login.php");
    exit();
}

// Handle flash messages
$message = '';
$message_type = '';
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_type'];
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
}

// Handle loan actions
// FIXED LOAN FEE - Rs 20 for ANY loan amount
$LOAN_FEE = 20.00;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['take_loan'])) {
        $amount = (float)$_POST['loan_amount'];
        
        // Validation with proper Sinhala messages
        if ($amount <= 0) {
            $_SESSION['flash_message'] = "වලංගු ණය ප්‍රමාණයක් ඇතුළත් කරන්න!";
            $_SESSION['flash_type'] = 'error';
        } elseif ($amount > $user['loan_available']) {
            $_SESSION['flash_message'] = "ඉල්ලූ ණය ප්‍රමාණය ඔබට ලබා ගත හැකි ණය සීමාව ඉක්මවයි!";
            $_SESSION['flash_type'] = 'error';
        } elseif ($amount <= $LOAN_FEE) {
            $_SESSION['flash_message'] = "ණය ප්‍රමාණය ණය ගාස්තුව (LKR " . number_format($LOAN_FEE, 2) . ") වලට වඩා වැඩි විය යුතුය!";
            $_SESSION['flash_type'] = 'error';
        } else {
            // Start transaction
            $db->begin_transaction();
            
            try {
                // Calculate actual amount user receives (after Rs 20 fee)
                $user_receives = $amount - $LOAN_FEE;
                
                // Calculate new loan amounts
                $new_loan_taken = $user['loan_taken'] + $amount; // Full amount added to loan taken
                $new_loan_available = $user['loan_limit'] - $new_loan_taken;
                
                // Update user's loan and balance (user receives amount - fee)
                $update_stmt = $db->prepare("UPDATE users SET 
                    loan_taken = ?, 
                    loan_available = ?,
                    balance = balance + ? 
                    WHERE id = ?");
                $update_stmt->bind_param("dddi", $new_loan_taken, $new_loan_available, $user_receives, $user_id);
                $update_stmt->execute();
                
                // Log the loan transaction
                $description = "ණය ලබාගැනීම: LKR " . number_format($amount, 2) . 
                             " (ගාස්තුව: LKR " . number_format($LOAN_FEE, 2) . 
                             ", ලැබුණු මුදල: LKR " . number_format($user_receives, 2) . 
                             ") | පොරොත්තුව: LKR " . number_format($user['loan_taken'], 2) . 
                             " → LKR " . number_format($new_loan_taken, 2);
                
                $log_stmt = $db->prepare("INSERT INTO loan_transactions 
                    (user_id, transaction_type, amount, fee, net_amount, description) 
                    VALUES (?, 'take_loan', ?, ?, ?, ?)");
                
                $log_stmt->bind_param("iddds", $user_id, $amount, $LOAN_FEE, $user_receives, $description);
                $log_stmt->execute();
                
                $loan_transaction_id = $db->insert_id;
                
                // DISTRIBUTE LOAN FEE AS PROFIT (Rs 20 distributed 30/15/20/30/5)
                // Get user details including referrer
                $user_details_stmt = $db->prepare("
                    SELECT u.*, r.id as referrer_id 
                    FROM users u 
                    LEFT JOIN users r ON u.reference_number = r.referral_code 
                    WHERE u.id = ?
                ");
                $user_details_stmt->bind_param("i", $user_id);
                $user_details_stmt->execute();
                $user_details_result = $user_details_stmt->get_result();
                $user_details = $user_details_result->fetch_assoc();
                
                if ($user_details) {
                    // Rs 20 distribution calculation
                    $fee_total = 20.00;
                    $customer_amount = $fee_total * 0.30;    // Rs 6
                    $referrer_amount = $fee_total * 0.15;    // Rs 3
                    $family_amount = $fee_total * 0.20;      // Rs 4
                    $company_amount = $fee_total * 0.30;     // Rs 6
                    $csr_amount = $fee_total * 0.05;         // Rs 1
                    
                    // Get today's expenses
                    $expense_stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM daily_expenses WHERE expense_date = CURDATE()");
                    $expense_stmt->execute();
                    $expense_result = $expense_stmt->get_result();
                    $expense_data = $expense_result->fetch_assoc();
                    $daily_expenses = $expense_data['total_expenses'];
                    
                    // Apply 30% expense reduction to company profit
                    $expense_reduction = $daily_expenses * 0.30;
                    $company_after_expenses = max(0, $company_amount - $expense_reduction);
                    
                    // Calculate share price increase (divide by 700 shares)
                    $share_price_increase = $company_after_expenses / 700;
                    
                    // Calculate family income per share (divided by 700 shares)
                    $family_per_share = $family_amount / 700;
                    
                    // 1. Update CUSTOMER's personal income (Rs 6)
                    $update_customer_stmt = $db->prepare("UPDATE users SET personal_income = personal_income + ? WHERE id = ?");
                    $update_customer_stmt->bind_param("di", $customer_amount, $user_id);
                    $update_customer_stmt->execute();
                    
                    // 2. Update REFERRER's group income (Rs 3) if exists
                    if ($user_details['referrer_id']) {
                        $update_referrer_stmt = $db->prepare("UPDATE users SET group_income = group_income + ? WHERE id = ?");
                        $update_referrer_stmt->bind_param("di", $referrer_amount, $user_details['referrer_id']);
                        $update_referrer_stmt->execute();
                    } else {
                        // If no referrer, add to company profit
                        $company_after_expenses += $referrer_amount;
                    }
                    
                    // 3. Update family income for ALL users with shares > 0
                    $update_family_stmt = $db->prepare("UPDATE users SET family_income = family_income + (shares * ?) WHERE shares > 0");
                    $update_family_stmt->bind_param("d", $family_per_share);
                    $update_family_stmt->execute();
                    
                    // 4. Update share price
                    $update_share_stmt = $db->prepare("UPDATE shares_price SET price = price + ?, updated_at = NOW() WHERE id = 1");
                    $update_share_stmt->bind_param("d", $share_price_increase);
                    $update_share_stmt->execute();
                    
                    // 5. Add to CSR fund (Rs 1)
                    $csr_stmt = $db->prepare("SELECT COALESCE(balance, 0) as current_balance FROM csr_fund ORDER BY id DESC LIMIT 1");
                    $csr_stmt->execute();
                    $csr_result = $csr_stmt->get_result();
                    $csr_data = $csr_result->fetch_assoc();
                    $current_csr_balance = $csr_data ? $csr_data['current_balance'] : 0;
                    
                    $new_csr_balance = $current_csr_balance + $csr_amount;
                    
                    $csr_desc = "Loan Fee Distribution - Transaction #$loan_transaction_id";
                    $insert_csr_stmt = $db->prepare("
                        INSERT INTO csr_fund (transaction_id, amount, description, balance) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $insert_csr_stmt->bind_param("idsd", $loan_transaction_id, $csr_amount, $csr_desc, $new_csr_balance);
                    $insert_csr_stmt->execute();
                    
                    // 6. Record company profit
                    $company_desc = "Loan Fee - Transaction #$loan_transaction_id";
                    $company_profit_stmt = $db->prepare("
                        INSERT INTO company_profit (transaction_id, amount, expenses_deducted, net_profit, share_price_increase, description) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $company_profit_stmt->bind_param("idddds", 
                        $loan_transaction_id, 
                        $company_amount, 
                        $expense_reduction,
                        $company_after_expenses,
                        $share_price_increase,
                        $company_desc
                    );
                    $company_profit_stmt->execute();
                    
                    // 7. Log profit distribution
                    $profit_dist_stmt = $db->prepare("
                        INSERT INTO profit_distribution (
                            transaction_id, user_id, amount, provider_type, profit_percentage, profit_amount,
                            customer_personal_income, referrer_user_id, referrer_group_income,
                            family_income_per_share, family_income_total, company_profit_before_expenses,
                            company_profit_after_expenses, csr_contribution, daily_expenses_deducted, share_price_increase
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    // Create variables for binding
                    $provider_type = 'loan_fee';
                    $profit_percentage = 100.00;
                    $profit_amount = $fee_total;
                    $referrer_id = $user_details['referrer_id'] ?: null;
                    $referrer_income = $user_details['referrer_id'] ? $referrer_amount : 0;
                    
                    $profit_dist_stmt->bind_param("iidsdddidddddddd", 
                        $loan_transaction_id,    
                        $user_id,                
                        $fee_total,              
                        $provider_type,          
                        $profit_percentage,      
                        $profit_amount,          
                        $customer_amount,        
                        $referrer_id,            
                        $referrer_income,        
                        $family_per_share,       
                        $family_amount,          
                        $company_amount,         
                        $company_after_expenses, 
                        $csr_amount,             
                        $expense_reduction,      
                        $share_price_increase    
                    );
                    $profit_dist_stmt->execute();
                }
                
                $db->commit();
                
                $_SESSION['flash_message'] = "ණය LKR " . number_format($amount, 2) . " සාර්ථකව ලබාගන්නා ලදී! (ගාස්තුව: LKR " . number_format($LOAN_FEE, 2) . ", ඔබට ලැබුණු මුදල: LKR " . number_format($user_receives, 2) . ")";
                $_SESSION['flash_type'] = 'success';
                
            } catch (Exception $e) {
                $db->rollback();
                $_SESSION['flash_message'] = "ණය ලබාගැනීම අසාර්ථක විය: " . $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
        }
        header("Location: user_loan.php");
        exit();
    }
    
    if (isset($_POST['repay_loan'])) {
        $amount = (float)$_POST['repay_amount'];
        
        if ($amount <= 0) {
            $_SESSION['flash_message'] = "වලංගු ගෙවීම් ප්‍රමාණයක් ඇතුළත් කරන්න!";
            $_SESSION['flash_type'] = 'error';
        } elseif ($amount > $user['balance']) {
            $_SESSION['flash_message'] = "ඔබේ ශේෂය ප්‍රමාණවත් නොවේ!";
            $_SESSION['flash_type'] = 'error';
        } elseif ($amount > $user['loan_taken']) {
            $_SESSION['flash_message'] = "ගෙවීම් ප්‍රමාණය ඔබේ ණය ගෙවීමට වඩා වැඩිය!";
            $_SESSION['flash_type'] = 'error';
        } else {
            // Start transaction
            $db->begin_transaction();
            
            try {
                // Calculate new loan amounts
                $new_loan_taken = $user['loan_taken'] - $amount;
                $new_loan_available = $user['loan_limit'] - $new_loan_taken;
                
                // Update user's loan and balance
                $update_stmt = $db->prepare("UPDATE users SET 
                    loan_taken = ?, 
                    loan_available = ?,
                    balance = balance - ? 
                    WHERE id = ?");
                $update_stmt->bind_param("dddi", $new_loan_taken, $new_loan_available, $amount, $user_id);
                $update_stmt->execute();
                
                $description = "ණය ගෙවීම: LKR " . number_format($amount, 2) . 
                             " (පොරොත්තුව: LKR " . number_format($user['loan_taken'], 2) . 
                             " → LKR " . number_format($new_loan_taken, 2) . ")";
                
                // Log the repayment transaction with fee as 0
                $log_stmt = $db->prepare("INSERT INTO loan_transactions 
                    (user_id, transaction_type, amount, fee, description) 
                    VALUES (?, 'repay_loan', ?, 0, ?)");
                $log_stmt->bind_param("ids", $user_id, $amount, $description);
                $log_stmt->execute();
                
                $db->commit();
                
                $_SESSION['flash_message'] = "ණය ගෙවීම LKR " . number_format($amount, 2) . " සාර්ථකයි!";
                $_SESSION['flash_type'] = 'success';
                
            } catch (Exception $e) {
                $db->rollback();
                $_SESSION['flash_message'] = "ණය ගෙවීම අසාර්ථක විය: " . $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
        }
        header("Location: user_loan.php");
        exit();
    }
}

// Refresh user data after potential redirect
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get loan transaction history for user
$history_stmt = $db->prepare("
    SELECT * FROM loan_transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$history_stmt->bind_param("i", $user_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
$loan_history = [];
while ($row = $history_result->fetch_assoc()) {
    $loan_history[] = $row;
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACINTERNAL - ණය කළමනාකරණය</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #17a2b8;
            --light: #ecf0f1;
            --dark: #1a252f;
            --white: #ffffff;
            --gray: #95a5a6;
            --border: #dfe6e9;
            --shadow: 0 4px 12px rgba(0,0,0,0.08);
            --radius: 10px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Iskoola Pota', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e7eb 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            padding-bottom: 50px;
        }
        
        /* Header */
        .navbar {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .brand-logo {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-image: url('https://raw.githubusercontent.com/Sasiya123/macinternal-assets/main/main_logo.jpg');
            background-size: cover;
            background-position: center;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        
        .brand-text {
            display: flex;
            flex-direction: column;
        }
        
        .brand-text h1 {
            font-size: 20px;
            font-weight: 700;
            color: white;
        }
        
        .brand-text span {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .user-balance {
            background: rgba(255,255,255,0.15);
            padding: 10px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .user-balance i {
            font-size: 18px;
            color: #f1c40f;
        }
        
        .balance-amount {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }
        
        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        /* Back Button */
        .back-nav {
            margin-bottom: 25px;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: var(--dark);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            box-shadow: var(--shadow);
        }
        
        .back-btn:hover {
            background: #2c3e50;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        }
        
        .back-btn i {
            font-size: 16px;
        }
        
        /* Alert Messages */
        .alert {
            padding: 18px 20px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideDown 0.5s ease;
            box-shadow: var(--shadow);
        }
        
        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-left: 5px solid var(--success);
            color: #155724;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border-left: 5px solid var(--danger);
            color: #721c24;
        }
        
        .alert i {
            font-size: 20px;
        }
        
        /* Loan Summary Cards */
        .loan-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .summary-card {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-top: 5px solid transparent;
        }
        
        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }
        
        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
        }
        
        .card-limit { border-top-color: var(--info); }
        .card-taken { border-top-color: var(--warning); }
        .card-available { border-top-color: var(--success); }
        .card-balance { border-top-color: var(--secondary); }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }
        
        .card-limit .card-icon { background: linear-gradient(135deg, var(--info) 0%, #2980b9 100%); }
        .card-taken .card-icon { background: linear-gradient(135deg, var(--warning) 0%, #e67e22 100%); }
        .card-available .card-icon { background: linear-gradient(135deg, var(--success) 0%, #27ae60 100%); }
        .card-balance .card-icon { background: linear-gradient(135deg, var(--secondary) 0%, #3498db 100%); }
        
        .card-title h3 {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .card-title p {
            font-size: 13px;
            color: var(--gray);
        }
        
        .card-amount {
            font-size: 32px;
            font-weight: 700;
            margin: 15px 0;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .card-limit .card-amount { color: var(--info); }
        .card-taken .card-amount { color: var(--warning); }
        .card-available .card-amount { color: var(--success); }
        .card-balance .card-amount { color: var(--secondary); }
        
        /* Fee Info Box */
        .fee-info-box {
            background: linear-gradient(135deg, #fff9e6 0%, #ffeaa7 100%);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 35px;
            border: 1px solid #ffeaa7;
            box-shadow: var(--shadow);
        }
        
        .fee-info-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .fee-info-header i {
            font-size: 28px;
            color: #e67e22;
        }
        
        .fee-info-header h3 {
            color: #d35400;
            font-size: 20px;
            font-weight: 700;
        }
        
        .fee-info-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .fee-info-content {
                grid-template-columns: 1fr;
            }
        }
        
        .fee-example {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #f39c12;
        }
        
        .fee-example h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .fee-example p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Action Cards */
        .action-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .action-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .action-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .action-header {
            background: linear-gradient(135deg, var(--success) 0%, #27ae60 100%);
            color: white;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .action-repay .action-header {
            background: linear-gradient(135deg, var(--warning) 0%, #f39c12 100%);
        }
        
        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .action-title h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .action-title p {
            font-size: 15px;
            opacity: 0.9;
        }
        
        .action-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
            font-size: 15px;
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            background: white;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .form-control:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
            outline: none;
        }
        
        .form-help {
            display: block;
            margin-top: 8px;
            font-size: 13px;
            color: var(--gray);
        }
        
        .calculation-box {
            background: var(--light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
        }
        
        .calculation-box p {
            margin-bottom: 8px;
            font-size: 14px;
            color: #555;
        }
        
        .calculation-box strong {
            color: var(--dark);
        }
        
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 18px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-take {
            background: linear-gradient(135deg, var(--success) 0%, #27ae60 100%);
            color: white;
        }
        
        .btn-take:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(39,174,96,0.3);
        }
        
        .btn-repay {
            background: linear-gradient(135deg, var(--warning) 0%, #f39c12 100%);
            color: white;
        }
        
        .btn-repay:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(243,156,18,0.3);
        }
        
        .btn[disabled] {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .action-note {
            margin-top: 25px;
            padding: 20px;
            background: var(--light);
            border-radius: 8px;
            border-left: 4px solid var(--secondary);
        }
        
        .action-note h4 {
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .action-note p {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }
        
        /* History Section */
        .history-section {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .section-header {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .section-header i {
            font-size: 24px;
        }
        
        .section-header h2 {
            font-size: 20px;
            font-weight: 700;
        }
        
        .history-table-container {
            overflow-x: auto;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .history-table th {
            background: var(--light);
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--border);
            font-size: 14px;
        }
        
        .history-table td {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            color: #555;
        }
        
        .transaction-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .badge-take {
            background: rgba(39,174,96,0.1);
            color: var(--success);
        }
        
        .badge-repay {
            background: rgba(243,156,18,0.1);
            color: var(--warning);
        }
        
        .amount-positive {
            color: var(--success);
            font-weight: 600;
        }
        
        .amount-negative {
            color: var(--danger);
            font-weight: 600;
        }
        
        /* Language Specific */
        .lang-english {
            display: none;
        }
        
        .lang-sinhala.active,
        .lang-english.active {
            display: block;
        }
        
        /* Fade In Animation */
        .fade-in {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .notification-success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }
        
        .notification-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }
        
        .notification-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 5px solid #17a2b8;
        }
        
        .notification-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 5px solid #ffc107;
        }
        
        .notification-close {
            margin-left: auto;
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            opacity: 0.6;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">
            <div class="brand-logo"></div>
            <div class="brand-text">
                <h1>MAC INTERNAL</h1>
                <span>ඔබේ මූල්‍ය සහකරු</span>
            </div>
        </div>
        <div class="user-balance">
            <i class="fas fa-wallet"></i>
            <span class="balance-amount">LKR <?php echo number_format($user['balance'], 2); ?></span>
        </div>
    </nav>
    
    <div class="container">
        <div class="back-nav">
            <a href="../dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                <span class="lang-sinhala active">ආපසු</span>
                <span class="lang-english">Back</span>
            </a>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <div><?php echo htmlspecialchars($message); ?></div>
        </div>
        <?php endif; ?>
        
        <!-- Loan Fee Information -->
        <div class="fee-info-box fade-in">
            <div class="fee-info-header">
                <i class="fas fa-info-circle"></i>
                <h3 class="lang-sinhala active">⚠️ ණය ගාස්තුව: LKR 20.00</h3>
                <h3 class="lang-english">⚠️ Loan Fee: LKR 20.00</h3>
            </div>
            <div class="fee-info-content">
                <div>
                    <p class="lang-sinhala active" style="color: #666; line-height: 1.6; margin-bottom: 15px;">
                        ඔබ ඉල්ලූ ඕනෑම ණය ප්‍රමාණයක් සඳහා <strong>LKR 20.00</strong> නියත ණය ගාස්තුවක් අය කරනු ලැබේ. 
                        මෙම ගාස්තුව 30/15/20/30/5 අනුපාතයෙන් ලාභ බෙදාහරිනු ලැබේ.
                    </p>
                    <p class="lang-english" style="color: #666; line-height: 1.6; margin-bottom: 15px;">
                        A fixed loan fee of <strong>LKR 20.00</strong> is charged for ANY loan amount you request. 
                        This fee is distributed as profit in the 30/15/20/30/5 ratio.
                    </p>
                </div>
                <div class="fee-example">
                    <h4 class="lang-sinhala active">උදාහරණ:</h4>
                    <h4 class="lang-english">Example:</h4>
                    <p class="lang-sinhala active">ඔබ LKR 1,000 ඉල්ලුවහොත් → ඔබට ලැබෙන්නේ LKR 980 (LKR 1,000 - LKR 20 ගාස්තුව)</p>
                    <p class="lang-english">If you request LKR 1,000 → You receive LKR 980 (LKR 1,000 - LKR 20 fee)</p>
                    <p class="lang-sinhala active" style="margin-top: 10px;">ඔබ LKR 100 ඉල්ලුවහොත් → ඔබට ලැබෙන්නේ LKR 80 (LKR 100 - LKR 20 ගාස්තුව)</p>
                    <p class="lang-english" style="margin-top: 10px;">If you request LKR 100 → You receive LKR 80 (LKR 100 - LKR 20 fee)</p>
                </div>
            </div>
        </div>
        
        <!-- Loan Summary -->
        <div class="loan-summary-grid fade-in">
            <div class="summary-card card-limit">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="card-title">
                        <h3 class="lang-sinhala active">ණය සීමාව</h3>
                        <h3 class="lang-english">Loan Limit</h3>
                        <p class="lang-sinhala active">උපරිම ණය ප්‍රමාණය</p>
                        <p class="lang-english">Maximum loan amount</p>
                    </div>
                </div>
                <div class="card-amount">LKR <?php echo number_format($user['loan_limit'], 2); ?></div>
            </div>
            
            <div class="summary-card card-taken">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="card-title">
                        <h3 class="lang-sinhala active">ගත් ණය</h3>
                        <h3 class="lang-english">Loan Taken</h3>
                        <p class="lang-sinhala active">දැනට ගත් මුළු ණය</p>
                        <p class="lang-english">Total loan taken</p>
                    </div>
                </div>
                <div class="card-amount">LKR <?php echo number_format($user['loan_taken'], 2); ?></div>
            </div>
            
            <div class="summary-card card-available">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-unlock-alt"></i>
                    </div>
                    <div class="card-title">
                        <h3 class="lang-sinhala active">ලබා ගත හැකි ණය</h3>
                        <h3 class="lang-english">Available Loan</h3>
                        <p class="lang-sinhala active">තවමත් ලබාගත හැකි මුදල</p>
                        <p class="lang-english">Amount still available</p>
                    </div>
                </div>
                <div class="card-amount">LKR <?php echo number_format($user['loan_available'], 2); ?></div>
            </div>
            
            <div class="summary-card card-balance">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="card-title">
                        <h3 class="lang-sinhala active">වත්මන් ශේෂය</h3>
                        <h3 class="lang-english">Current Balance</h3>
                        <p class="lang-sinhala active">ගනුදෙනු සඳහා ලබා ගත හැකි</p>
                        <p class="lang-english">Available for transactions</p>
                    </div>
                </div>
                <div class="card-amount">LKR <?php echo number_format($user['balance'], 2); ?></div>
            </div>
        </div>
        
        <!-- Action Cards -->
        <div class="action-grid">
            <!-- Take Loan Card -->
            <div class="action-card fade-in">
                <div class="action-header">
                    <div class="action-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <div class="action-title">
                        <h2 class="lang-sinhala active">ණය ලබාගන්න</h2>
                        <h2 class="lang-english">Take Loan</h2>
                        <p class="lang-sinhala active">නව ණයක් ලබාගන්න</p>
                        <p class="lang-english">Get a new loan</p>
                    </div>
                </div>
                <div class="action-body">
                    <form method="post" id="takeLoanForm" autocomplete="off">
                        <div class="form-group">
                            <label class="form-label lang-sinhala active">ණය ප්‍රමාණය (LKR)</label>
                            <label class="form-label lang-english">Loan Amount (LKR)</label>
                            <input type="number" name="loan_amount" class="form-control" 
                                   step="0.01" min="20.01" max="<?php echo $user['loan_available']; ?>"
                                   placeholder="0.00" required id="loan_amount" autocomplete="off" value="" 
                                   oninput="updateLoanCalculation()">
                            <span class="form-help lang-sinhala active">අවම: LKR 20.01 (ගාස්තුවට වඩා වැඩි විය යුතුය)</span>
                            <span class="form-help lang-english">Minimum: LKR 20.01 (must be greater than fee)</span>
                        </div>
                        
                        <div class="calculation-box" id="loan_calculation" style="display: none;">
                            <p class="lang-sinhala active"><strong>ගණනය කිරීම:</strong></p>
                            <p class="lang-sinhala active">මුළු ඉල්ලුම: LKR <span id="requested_amount">0.00</span></p>
                            <p class="lang-sinhala active">ණය ගාස්තුව: LKR 20.00</p>
                            <p class="lang-sinhala active">ඔබට ලැබෙනු ඇත: LKR <span id="net_amount">0.00</span></p>
                            
                            <p class="lang-english"><strong>Calculation:</strong></p>
                            <p class="lang-english">Total Requested: LKR <span id="requested_amount_en">0.00</span></p>
                            <p class="lang-english">Loan Fee: LKR 20.00</p>
                            <p class="lang-english">You will receive: LKR <span id="net_amount_en">0.00</span></p>
                        </div>
                        
                        <button type="submit" name="take_loan" class="btn btn-take"
                                <?php echo $user['loan_available'] <= 20 ? 'disabled' : ''; ?>>
                            <i class="fas fa-check-circle"></i>
                            <span class="lang-sinhala active">ණය ලබාගන්න</span>
                            <span class="lang-english">Take Loan</span>
                        </button>
                    </form>
                    
                    <div class="action-note">
                        <h4 class="lang-sinhala active">✅ කිසිදු අනුමැතියක් අවශ්‍ය නොවේ!</h4>
                        <h4 class="lang-english">✅ No approval required!</h4>
                        <p class="lang-sinhala active">ණය මුදල සෘජුව ඔබේ ශේෂයට එකතු වනු ඇත.</p>
                        <p class="lang-english">Loan amount will be added directly to your balance.</p>
                        <p class="lang-sinhala active" style="margin-top: 10px; font-size: 13px;">
                            <strong>LKR 20 ගාස්තුව බෙදාහරිනු ලැබේ:</strong><br>
                            • පුද්ගලික ආදායමට: LKR 6.00 (30%)<br>
                            • යොමුකරුගේ කණ්ඩායම් ආදායමට: LKR 3.00 (15%)<br>
                            • පවුල් ආදායමට: LKR 4.00 (20%)<br>
                            • සමාගම් ලාභයට: LKR 6.00 (30%)<br>
                            • CSR අරමුදලට: LKR 1.00 (5%)
                        </p>
                        <p class="lang-english" style="margin-top: 10px; font-size: 13px;">
                            <strong>LKR 20 fee is distributed as:</strong><br>
                            • Personal income: LKR 6.00 (30%)<br>
                            • Referrer group income: LKR 3.00 (15%)<br>
                            • Family income: LKR 4.00 (20%)<br>
                            • Company profit: LKR 6.00 (30%)<br>
                            • CSR fund: LKR 1.00 (5%)
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Repay Loan Card -->
            <div class="action-card action-repay fade-in">
                <div class="action-header">
                    <div class="action-icon">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="action-title">
                        <h2 class="lang-sinhala active">ණය ගෙවන්න</h2>
                        <h2 class="lang-english">Repay Loan</h2>
                        <p class="lang-sinhala active">පවතින ණය ගෙවන්න</p>
                        <p class="lang-english">Repay existing loan</p>
                    </div>
                </div>
                <div class="action-body">
                    <form method="post" id="repayLoanForm" autocomplete="off">
                        <div class="form-group">
                            <label class="form-label lang-sinhala active">ගෙවීම් ප්‍රමාණය (LKR)</label>
                            <label class="form-label lang-english">Repayment Amount (LKR)</label>
                            <input type="number" name="repay_amount" class="form-control" 
                                   step="0.01" min="0.01" max="<?php echo min($user['balance'], $user['loan_taken']); ?>"
                                   placeholder="0.00" required id="repay_amount" autocomplete="off" value="">
                            <span class="form-help lang-sinhala active">උපරිම: LKR <?php echo number_format(min($user['balance'], $user['loan_taken']), 2); ?></span>
                            <span class="form-help lang-english">Maximum: LKR <?php echo number_format(min($user['balance'], $user['loan_taken']), 2); ?></span>
                        </div>
                        
                        <button type="submit" name="repay_loan" class="btn btn-repay"
                                <?php echo $user['loan_taken'] <= 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-check-circle"></i>
                            <span class="lang-sinhala active">ණය ගෙවන්න</span>
                            <span class="lang-english">Repay Loan</span>
                        </button>
                    </form>
                    
                    <div class="action-note">
                        <h4 class="lang-sinhala active">📌 ණය ගෙවීම්</h4>
                        <h4 class="lang-english">📌 Loan Repayment</h4>
                        <p class="lang-sinhala active">ණය ගෙවීම් ඔබේ ශේෂයෙන් සෘජුව අඩු කරනු ලැබේ.</p>
                        <p class="lang-english">Loan repayments will be deducted directly from your balance.</p>
                        <p class="lang-sinhala active" style="margin-top: 10px; font-size: 13px;">
                            <strong>දැනට ඔබට ගෙවිය හැකි මුළු ණය:</strong> LKR <?php echo number_format($user['loan_taken'], 2); ?>
                        </p>
                        <p class="lang-english" style="margin-top: 10px; font-size: 13px;">
                            <strong>Total loan you can repay:</strong> LKR <?php echo number_format($user['loan_taken'], 2); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Transaction History -->
        <?php if (!empty($loan_history)): ?>
        <div class="history-section fade-in">
            <div class="section-header">
                <i class="fas fa-history"></i>
                <h2 class="lang-sinhala active">ගනුදෙනු ඉතිහාසය</h2>
                <h2 class="lang-english">Transaction History</h2>
            </div>
            <div class="history-table-container">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th class="lang-sinhala active">දිනය & වේලාව</th>
                            <th class="lang-english">Date & Time</th>
                            <th class="lang-sinhala active">වර්ගය</th>
                            <th class="lang-english">Type</th>
                            <th class="lang-sinhala active">මුළු ප්‍රමාණය</th>
                            <th class="lang-english">Total Amount</th>
                            <th class="lang-sinhala active">ගාස්තුව</th>
                            <th class="lang-english">Fee</th>
                            <th class="lang-sinhala active">ශුද්ධ මුදල</th>
                            <th class="lang-english">Net Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loan_history as $transaction): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>
                            <td>
                                <?php if ($transaction['transaction_type'] == 'take_loan'): ?>
                                    <span class="transaction-badge badge-take">
                                        <span class="lang-sinhala active">ණය ලබාගැනීම</span>
                                        <span class="lang-english">Loan Taken</span>
                                    </span>
                                <?php else: ?>
                                    <span class="transaction-badge badge-repay">
                                        <span class="lang-sinhala active">ණය ගෙවීම</span>
                                        <span class="lang-english">Loan Repayment</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="amount-positive">LKR <?php echo number_format($transaction['amount'], 2); ?></td>
                            <td>
                                <?php if (isset($transaction['fee']) && $transaction['fee'] > 0): ?>
                                    <span class="amount-negative">LKR <?php echo number_format($transaction['fee'], 2); ?></span>
                                <?php else: ?>
                                    <span style="color: var(--gray);">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="amount-positive">
                                <?php if (isset($transaction['net_amount']) && $transaction['net_amount'] > 0): ?>
                                    LKR <?php echo number_format($transaction['net_amount'], 2); ?>
                                <?php else: ?>
                                    LKR <?php echo number_format($transaction['amount'], 2); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Language toggle - Sinhala is default
        let currentLanguage = 'sinhala';
        
        function toggleLanguage() {
            if (currentLanguage === 'sinhala') {
                currentLanguage = 'english';
                document.querySelector('.lang-btn').textContent = 'සිං/EN';
            } else {
                currentLanguage = 'sinhala';
                document.querySelector('.lang-btn').textContent = 'සිං/EN';
            }
            
            // Toggle visibility
            document.querySelectorAll('.lang-sinhala').forEach(el => {
                el.classList.toggle('active', currentLanguage === 'sinhala');
            });
            
            document.querySelectorAll('.lang-english').forEach(el => {
                el.classList.toggle('active', currentLanguage === 'english');
            });
        }
        
        // Function to update loan calculation
        function updateLoanCalculation() {
            const loanAmountInput = document.getElementById('loan_amount');
            const value = parseFloat(loanAmountInput.value) || 0;
            const loanCalculationDiv = document.getElementById('loan_calculation');
            
            if (value > 0) {
                // Show calculation
                loanCalculationDiv.style.display = 'block';
                
                // Calculate net amount (amount - Rs 20 fee)
                const netAmount = Math.max(0, value - 20);
                
                // Update display
                document.getElementById('requested_amount').textContent = value.toFixed(2);
                document.getElementById('requested_amount_en').textContent = value.toFixed(2);
                document.getElementById('net_amount').textContent = netAmount.toFixed(2);
                document.getElementById('net_amount_en').textContent = netAmount.toFixed(2);
            } else {
                loanCalculationDiv.style.display = 'none';
            }
        }
        
        // Initialize with Sinhala
        document.addEventListener('DOMContentLoaded', function() {
            // Clear any auto-filled values
            document.querySelectorAll('input[type="number"]').forEach(input => {
                input.value = '';
            });
            
            // Set up event listeners for input fields to prevent auto-focus issues
            const loanAmountInput = document.getElementById('loan_amount');
            const repayAmountInput = document.getElementById('repay_amount');
            
            if (loanAmountInput) {
                loanAmountInput.addEventListener('focus', function() {
                    if (this.value === '' || this.value === '0' || this.value === '0.00') {
                        this.value = '';
                    }
                });
                
                loanAmountInput.addEventListener('blur', function() {
                    if (this.value === '' || this.value === '0' || this.value === '0.00') {
                        this.value = '';
                        document.getElementById('loan_calculation').style.display = 'none';
                    } else {
                        updateLoanCalculation();
                    }
                });
            }
            
            if (repayAmountInput) {
                repayAmountInput.addEventListener('focus', function() {
                    if (this.value === '' || this.value === '0' || this.value === '0.00') {
                        this.value = '';
                    }
                });
            }
            
            // Auto-update balance every 30 seconds
            setInterval(function() {
                $.ajax({
                    url: '../system/get_balance.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if(data.success && data.balance !== undefined) {
                            const balanceElement = document.querySelector('.balance-amount');
                            if (balanceElement) {
                                balanceElement.textContent = 'LKR ' + parseFloat(data.balance).toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                        }
                    }
                });
            }, 30000);
            
            // Auto-hide alert after 5 seconds
            const alertElement = document.querySelector('.alert');
            if (alertElement) {
                setTimeout(() => {
                    alertElement.style.opacity = '0';
                    alertElement.style.transition = 'opacity 0.5s';
                    setTimeout(() => {
                        alertElement.style.display = 'none';
                    }, 500);
                }, 5000);
            }
        });
        
        // Form validation
        document.getElementById('takeLoanForm')?.addEventListener('submit', function(e) {
            const loanAmountInput = document.getElementById('loan_amount');
            const value = parseFloat(loanAmountInput.value) || 0;
            const maxAmount = parseFloat(loanAmountInput.getAttribute('max'));
            const minAmount = 20.01;
            
            if (value < minAmount) {
                e.preventDefault();
                showNotification('අවම ණය ප්‍රමාණය LKR 20.01 විය යුතුය!', 'error');
                loanAmountInput.focus();
                return false;
            }
            
            if (value > maxAmount) {
                e.preventDefault();
                showNotification('ඉල්ලූ ණය ප්‍රමාණය ඔබට ලබා ගත හැකි ණය සීමාව ඉක්මවයි!', 'error');
                loanAmountInput.focus();
                return false;
            }
            
            // Show processing message
            showNotification('ණය ලබාගැනීම සැකසෙමින්... කරුණාකර රැඳී සිටින්න.', 'info');
        });
        
        document.getElementById('repayLoanForm')?.addEventListener('submit', function(e) {
            const repayAmountInput = document.getElementById('repay_amount');
            const value = parseFloat(repayAmountInput.value) || 0;
            const maxAmount = parseFloat(repayAmountInput.getAttribute('max'));
            
            if (value <= 0) {
                e.preventDefault();
                showNotification('වලංගු ගෙවීම් ප්‍රමාණයක් ඇතුළත් කරන්න!', 'error');
                repayAmountInput.focus();
                return false;
            }
            
            if (value > maxAmount) {
                e.preventDefault();
                showNotification('ගෙවීම් ප්‍රමාණය ඔබේ ශේෂය හෝ ණය ගෙවීමට වඩා වැඩිය!', 'error');
                repayAmountInput.focus();
                return false;
            }
            
            // Show processing message
            showNotification('ණය ගෙවීම සැකසෙමින්... කරුණාකර රැඳී සිටින්න.', 'info');
        });
        
        // Custom notification function
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(notif => notif.remove());
            
            // Icons for different notification types
            const icons = {
                'success': 'fa-check-circle',
                'error': 'fa-exclamation-circle',
                'info': 'fa-info-circle',
                'warning': 'fa-exclamation-triangle'
            };
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas ${icons[type]}"></i>
                <div>${message}</div>
                <button class="notification-close" onclick="this.parentElement.remove()">×</button>
            `;

            (function() {
    // Add two dummy states (more reliable in some browsers)
    history.pushState({ preventBack: true }, "", "");
    history.pushState({ preventBack: true }, "", "");

    window.addEventListener("popstate", function(event) {
        // Any back navigation → force redirect
        if (event.state && event.state.preventBack) {
            window.location.href = "../dashboard.php"; // or window.location.replace()
        }
    });

    // Also catch bfcache restore (very important on mobile!)
    window.addEventListener("pageshow", function(e) {
        if (e.persisted) {
            window.location.href = "../dashboard.php";
        }
    });

    // Optional: Warn if trying to leave page (extra protection)
    window.addEventListener("beforeunload", function(e) {
        // Uncomment only if really needed - can be annoying
        // e.preventDefault();
        // e.returnValue = "Are you sure you want to leave?";
    });
})();
            
            // Add to body
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.style.opacity = '0';
                    notification.style.transition = 'opacity 0.5s';
                    setTimeout(() => {
                        if (notification.parentElement) {
                            notification.remove();
                        }
                    }, 500);
                }
            }, 5000);
        }
    </script>
</body>
</html>