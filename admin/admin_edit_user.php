<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../includes/config.php';

// Get user details
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$result = $db->query("SELECT * FROM users WHERE id = $user_id");
$user = $result->fetch_assoc();

if (!$user) {
    echo "පරිශීලකයා හමු නොවුණි.";
    exit();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = $_SESSION['admin_id'] ?? null;
    
    // Start transaction for data consistency
    $db->begin_transaction();
    
    try {
        // Get current loan values for comparison
        $current_loan_limit = (float)$user['loan_limit'];
        $current_loan_taken = (float)$user['loan_taken'];
        
        // Get new values from form
        $new_loan_limit = (float)$_POST['loan_limit'];
        $new_loan_taken = (float)$_POST['loan_taken'];
        
        // Calculate available loan
        $loan_available = max(0, $new_loan_limit - $new_loan_taken);
        
        // Regular field updates
        $fields = [
            'username', 'full_name', 'email', 'home_address', 'id_number',
            'phone_number', 'phone_number2', 'reference_number',
            'shares', 'balance', 'family_income', 'group_income', 'personal_income'
        ];
        
        $updates = [];
        foreach ($fields as $field) {
            $value = $db->real_escape_string(trim($_POST[$field]));
            $updates[] = "$field = '$value'";
        }
        
        // Add loan updates
        $updates[] = "loan_limit = '$new_loan_limit'";
        $updates[] = "loan_taken = '$new_loan_taken'";
        $updates[] = "loan_available = '$loan_available'";
        
        // Password update if provided
        if (!empty($_POST['new_password'])) {
            if ($_POST['new_password'] !== $_POST['confirm_password']) {
                throw new Exception("මුරපද ගැලපෙන්නේ නැත!");
            }
            $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $updates[] = "password = '$hashed_password'";
        }
        
        // Update user
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = $user_id";
        if (!$db->query($sql)) {
            throw new Exception("පරිශීලක යාවත්කාලීන කිරීම අසාර්ථක විය: " . $db->error);
        }
        
        // Log loan changes if they occurred
        if ($current_loan_limit != $new_loan_limit) {
            // Log loan limit change
            $stmt = $db->prepare("INSERT INTO loan_transactions 
                (user_id, transaction_type, amount, description, admin_id,
                 previous_loan_limit, new_loan_limit, previous_loan_taken, new_loan_taken)
                VALUES (?, 'limit_set', ?, ?, ?, ?, ?, ?, ?)");
            
            $amount_diff = $new_loan_limit - $current_loan_limit;
            $desc = "ක්‍රමලේඛනය වෙනස් කිරීම: LKR " . 
                    number_format($current_loan_limit, 2) . " → LKR " . 
                    number_format($new_loan_limit, 2);
            
            $stmt->bind_param("idsiiiii", 
                $user_id,
                $amount_diff,
                $desc,
                $admin_id,
                $current_loan_limit,
                $new_loan_limit,
                $current_loan_taken,
                $new_loan_taken
            );
            $stmt->execute();
            $stmt->close();
        }
        
        if ($current_loan_taken != $new_loan_taken) {
            // Log loan amount adjustment
            $stmt = $db->prepare("INSERT INTO loan_transactions 
                (user_id, transaction_type, amount, description, admin_id,
                 previous_loan_taken, new_loan_taken, previous_loan_limit, new_loan_limit)
                VALUES (?, 'admin_adjust', ?, ?, ?, ?, ?, ?, ?)");
            
            $amount_diff = $new_loan_taken - $current_loan_taken;
            $desc = "පරිපාලක සම්බන්ධීකරණය: LKR " . 
                    number_format($current_loan_taken, 2) . " → LKR " . 
                    number_format($new_loan_taken, 2);
            
            $stmt->bind_param("idsiiiii", 
                $user_id,
                $amount_diff,
                $desc,
                $admin_id,
                $current_loan_taken,
                $new_loan_taken,
                $current_loan_limit,
                $new_loan_limit
            );
            $stmt->execute();
            $stmt->close();
        }
        
        // Commit transaction
        $db->commit();
        
        $_SESSION['admin_message'] = "පරිශීලක තොරතුරු සහ ණය විස්තර සාර්ථකව යාවත්කාලීන කරන ලදී.";
        header("Location: admin.php");
        exit();
        
    } catch (Exception $e) {
        // Rollback on error
        $db->rollback();
        $error = $e->getMessage();
    }
}

// Get loan transaction history
$loan_history = [];
$history_query = $db->query("
    SELECT lt.*, a.username as admin_name 
    FROM loan_transactions lt 
    LEFT JOIN admin a ON lt.admin_id = a.id 
    WHERE lt.user_id = $user_id 
    ORDER BY lt.created_at DESC 
    LIMIT 20
");

if ($history_query) {
    $loan_history = $history_query->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>පරිශීලක සංස්කරණය - ණය කළමනාකරණය</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    
    <style>
        :root {
            --primary-color: #4e54c8;
            --secondary-color: #8f94fb;
            --dark-bg: #181818;
            --card-bg: #222;
            --success-color: #4CAF50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --text-color: #e0e0e0;
        }

        body {
            font-family: 'Iskoola Pota', 'Segoe UI', Arial, sans-serif;
            background: var(--dark-bg);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
            direction: ltr;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        h1 {
            color: var(--secondary-color);
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
        }

        .form-section {
            background: var(--card-bg);
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            border-left: 4px solid var(--primary-color);
        }

        .form-section h2 {
            margin-top: 0;
            color: var(--secondary-color);
            font-size: 1.3em;
            margin-bottom: 20px;
        }

        .loan-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .loan-stat-box {
            background: linear-gradient(135deg, #2a2a2a 0%, #333 100%);
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #444;
        }

        .loan-stat-box h3 {
            margin: 0 0 10px 0;
            font-size: 1.1em;
            color: #aaa;
        }

        .loan-stat-box .amount {
            font-size: 1.8em;
            font-weight: bold;
            color: var(--secondary-color);
        }

        .loan-stat-box .available {
            color: var(--success-color);
        }

        .loan-stat-box .taken {
            color: var(--warning-color);
        }

        .loan-stat-box .limit {
            color: var(--primary-color);
        }

        label {
            display: block;
            margin: 15px 0 5px;
            color: var(--secondary-color);
            font-weight: 500;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 6px;
            color: var(--text-color);
            font-size: 16px;
            box-sizing: border-box;
        }

        input:focus, textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(78, 84, 200, 0.2);
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
            margin-right: 10px;
            margin-top: 10px;
        }

        .btn-primary {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-secondary {
            background: #444;
            color: var(--text-color);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        .history-section {
            margin-top: 30px;
        }

        .history-table {
            width: 100%;
            background: var(--card-bg);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .history-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            background: #2a2a2a;
            color: var(--secondary-color);
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .history-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #333;
        }

        .history-table tr:hover {
            background: #2a2a2a;
        }

        .transaction-type {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .type-take_loan {
            background: rgba(255, 152, 0, 0.1);
            color: var(--warning-color);
        }

        .type-repay_loan {
            background: rgba(76, 175, 80, 0.1);
            color: var(--success-color);
        }

        .type-admin_adjust {
            background: rgba(78, 84, 200, 0.1);
            color: var(--primary-color);
        }

        .type-limit_set {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }

        .error {
            background: rgba(244, 67, 54, 0.1);
            color: var(--danger-color);
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid var(--danger-color);
        }

        @media (max-width: 768px) {
            .two-columns {
                grid-template-columns: 1fr;
            }
            
            .loan-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📝 පරිශීලක සංස්කරණය - ණය කළමනාකරණය</h1>
        
        <?php if (isset($error)): ?>
            <div class="error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Loan Statistics -->
        <div class="form-section">
            <h2>💰 ණය සංඛ්‍යා ලේඛන</h2>
            <div class="loan-stats">
                <div class="loan-stat-box">
                    <h3>ණය සීමාව</h3>
                    <div class="amount limit">LKR <?php echo number_format($user['loan_limit'] ?? 0, 2); ?></div>
                </div>
                <div class="loan-stat-box">
                    <h3>ගත් ණය</h3>
                    <div class="amount taken">LKR <?php echo number_format($user['loan_taken'] ?? 0, 2); ?></div>
                </div>
                <div class="loan-stat-box">
                    <h3>ලබා ගත හැකි ණය</h3>
                    <div class="amount available">LKR <?php echo number_format($user['loan_available'] ?? 0, 2); ?></div>
                </div>
            </div>
        </div>
        
        <form method="post">
            <div class="form-section">
                <h2>📋 පරිශීලක තොරතුරු</h2>
                <div class="two-columns">
                    <div>
                        <label>පරිශීලක නාමය</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        
                        <label>සම්පූර්ණ නම</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        
                        <label>ඊමේල්</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div>
                        <label>නිවසේ ලිපිනය</label>
                        <textarea name="home_address" rows="4"><?php echo htmlspecialchars($user['home_address']); ?></textarea>
                        
                        <label>හැඳුනුම්පත් අංකය</label>
                        <input type="text" name="id_number" value="<?php echo htmlspecialchars($user['id_number']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>📞 සම්බන්ධතා</h2>
                <div class="two-columns">
                    <div>
                        <label>දුරකථන අංකය</label>
                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>">
                        
                        <label>යොමුකරු අංකය</label>
                        <input type="text" name="reference_number" value="<?php echo htmlspecialchars($user['reference_number']); ?>">
                    </div>
                    <div>
                        <label>දුරකථන අංකය 2</label>
                        <input type="text" name="phone_number2" value="<?php echo htmlspecialchars($user['phone_number2']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>🔒 මුරපද වෙනස් කිරීම</h2>
                <div class="two-columns">
                    <div>
                        <label>නව මුරපදය</label>
                        <input type="password" name="new_password" placeholder="නව මුරපදය ඇතුළත් කරන්න">
                    </div>
                    <div>
                        <label>මුරපදය තහවුරු කරන්න</label>
                        <input type="password" name="confirm_password" placeholder="නව මුරපදය නැවත ඇතුළත් කරන්න">
                    </div>
                </div>
                <small style="color: #aaa; display: block; margin-top: -10px;">
                    * මුරපදය වෙනස් නොකිරීමට මෙම ක්ෂේත්‍ර හිස් තබන්න
                </small>
            </div>
            
            <div class="form-section">
                <h2>💵 ණය කළමනාකරණය</h2>
                <div class="two-columns">
                    <div>
                        <label>ණය සීමාව (LKR)</label>
                        <input type="number" name="loan_limit" value="<?php echo $user['loan_limit'] ?? 0; ?>" 
                               step="0.01" min="0" required placeholder="උපරිම ණය ප්‍රමාණය">
                        
                        <label>ගත් ණය (LKR)</label>
                        <input type="number" name="loan_taken" value="<?php echo $user['loan_taken'] ?? 0; ?>" 
                               step="0.01" min="0" required placeholder="දැනට ගත් ණය">
                    </div>
                    <div>
                        <label>කොටස්</label>
                        <input type="number" name="shares" value="<?php echo $user['shares'] ?? 0; ?>" step="0.00000001">
                        
                        <label>ශේෂය</label>
                        <input type="number" name="balance" value="<?php echo $user['balance'] ?? 0; ?>" step="0.00000001">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>📊 ආදායම් තොරතුරු</h2>
                <div class="two-columns">
                    <div>
                        <label>පවුලේ ආදායම</label>
                        <input type="number" name="family_income" value="<?php echo $user['family_income'] ?? 0; ?>" step="0.00000001">
                        
                        <label>සමූහ ආදායම</label>
                        <input type="number" name="group_income" value="<?php echo $user['group_income'] ?? 0; ?>" step="0.00000001">
                    </div>
                    <div>
                        <label>පුද්ගලික ආදායම</label>
                        <input type="number" name="personal_income" value="<?php echo $user['personal_income'] ?? 0; ?>" step="0.00000001">
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">💾 සියලුම වෙනස්කම් සුරකින්න</button>
            <a href="admin.php">
                <button type="button" class="btn btn-secondary">← ආපසු පරිපාලක පුවරුවට</button>
            </a>
        </form>
        
        <!-- Loan Transaction History -->
        <?php if (!empty($loan_history)): ?>
        <div class="history-section">
            <div class="form-section">
                <h2>📋 ණය ගනුදෙනු ඉතිහාසය</h2>
                <div class="history-table">
                    <table>
                        <thead>
                            <tr>
                                <th>දිනය & වේලාව</th>
                                <th>ගනුදෙනු වර්ගය</th>
                                <th>ප්‍රමාණය</th>
                                <th>විස්තර</th>
                                <th>පරිපාලක</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loan_history as $transaction): ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>
                                <td>
                                    <span class="transaction-type type-<?php echo $transaction['transaction_type']; ?>">
                                        <?php 
                                        $type_names = [
                                            'take_loan' => 'ණය ලබාගැනීම',
                                            'repay_loan' => 'ණය ගෙවීම',
                                            'admin_adjust' => 'පරිපාලක සංස්කරණය',
                                            'limit_set' => 'සීමාව සකස් කිරීම'
                                        ];
                                        echo $type_names[$transaction['transaction_type']] ?? $transaction['transaction_type'];
                                        ?>
                                    </span>
                                </td>
                                <td style="font-weight: bold; color: <?php echo $transaction['amount'] >= 0 ? '#4CAF50' : '#ff9800'; ?>">
                                    <?php echo ($transaction['amount'] >= 0 ? '+' : '') . number_format($transaction['amount'], 2); ?> LKR
                                </td>
                                <td><?php echo htmlspecialchars($transaction['description'] ?? 'N/A'); ?></td>
                                <td><?php echo $transaction['admin_name'] ? htmlspecialchars($transaction['admin_name']) : 'පද්ධතිය'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>