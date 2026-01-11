<?php

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; media-src 'self'");



session_start([

    'cookie_secure' => true,

    'cookie_httponly' => true,

    'cookie_samesite' => 'Strict',

    'use_strict_mode' => true

]);



// Force UTF-8

header('Content-Type: text/html; charset=utf-8');



// Environment configuration

require_once 'aconfig.php';
// Add profit functions
require_once '../includes/profit_functions.php';



// Session timeout (30 minutes)

if (!isset($_SESSION['admin_logged_in'])) {

    header("Location: admin_login.php");

    exit();

}

$_SESSION['LAST_ACTIVITY'] = time();



// Database connection with PDO

try {

    $db = new PDO(

        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",

        DB_USER,

        DB_PASS,

        [

            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false,

        ]

    );

} catch (PDOException $e) {

    error_log("Database connection failed: " . $e->getMessage());

    die("System error. Please try again later.");

}



// Handle AJAX requests

if (isset($_GET['action'])) {

    header('Content-Type: application/json');

    

    if ($_GET['action'] === 'get_pending_users') {

        try {

            $stmt = $db->query("SELECT * FROM users WHERE is_approved = 0 ORDER BY created_at DESC");

            $users = $stmt->fetchAll();

            echo json_encode(['success' => true, 'users' => $users]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error fetching users']);

        }

        exit();

    }

    

    if ($_GET['action'] === 'get_pending_transactions') {

        try {

            $stmt = $db->query("SELECT t.*, u.username, u.balance FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.status = 'pending' ORDER BY t.created_at DESC");

            $transactions = $stmt->fetchAll();

            echo json_encode(['success' => true, 'transactions' => $transactions]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error fetching transactions']);

        }

        exit();

    }

    

    if ($_GET['action'] === 'get_pending_bills') {

        try {

            $stmt = $db->query("SELECT b.*, u.username, u.balance FROM bill_payments b JOIN users u ON b.user_id = u.id WHERE b.status = 'pending' ORDER BY b.created_at DESC");

            $bill_payments = $stmt->fetchAll();

            echo json_encode(['success' => true, 'bill_payments' => $bill_payments]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error fetching bill payments']);

        }

        exit();

    }

    

    if ($_GET['action'] === 'get_pending_bank_deposits') {

        try {

            $stmt = $db->query("SELECT b.*, u.username, u.balance FROM bank_deposits b JOIN users u ON b.user_id = u.id WHERE b.status = 'pending' ORDER BY b.created_at DESC");

            $bank_deposits = $stmt->fetchAll();

            echo json_encode(['success' => true, 'bank_deposits' => $bank_deposits]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error fetching bank deposits']);

        }

        exit();

    }

    if ($_GET['action'] === 'get_pending_p2p_requests') {

        try {

            $stmt = $db->query("SELECT p.*, s.username AS sender_name, r.username AS recipient_name FROM p2p_requests p JOIN users s ON p.sender_id = s.id JOIN users r ON p.recipient_id = r.id WHERE p.status = 'pending' ORDER BY p.created_at DESC");

            $p2p_requests = $stmt->fetchAll();

            echo json_encode(['success' => true, 'p2p_requests' => $p2p_requests]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error fetching P2P requests']);

        }

        exit();

    }

    

    if ($_GET['action'] === 'get_pending_count') {

        try {

            $pending_users = $db->query("SELECT COUNT(*) FROM users WHERE is_approved = 0")->fetchColumn();

            $pending_transactions = $db->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();

            $pending_bills = $db->query("SELECT COUNT(*) FROM bill_payments WHERE status = 'pending'")->fetchColumn();

            $pending_bank_deposits = $db->query("SELECT COUNT(*) FROM bank_deposits WHERE status = 'pending'")->fetchColumn();
            
            $pending_p2p_requests = $db->query("SELECT COUNT(*) FROM p2p_requests WHERE status = 'pending'")->fetchColumn();

            $total_pending = $pending_users + $pending_transactions + $pending_bills + $pending_bank_deposits + $pending_p2p_requests;

            echo json_encode(['success' => true, 'total_pending' => $total_pending]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error counting pending requests']);

        }

        exit();

    }

    

    if ($_GET['action'] === 'update_pending_count' && isset($_GET['count'])) {

        $_SESSION['last_pending_count'] = (int)$_GET['count'];

        echo json_encode(['success' => true]);

        exit();

    }

    

    if ($_GET['action'] === 'get_csrf_token') {

        echo json_encode(['success' => true, 'csrf_token' => $_SESSION['csrf_token']]);

        exit();

    }

    

    // Add new action for live requests

    if ($_GET['action'] === 'check_live_requests') {

        try {

            // Get latest pending requests from all categories

            $pending_users = $db->query("SELECT * FROM users WHERE is_approved = 0 ORDER BY created_at DESC LIMIT 3")->fetchAll();

            $pending_transactions = $db->query("SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.status = 'pending' ORDER BY t.created_at DESC LIMIT 3")->fetchAll();

            $pending_bills = $db->query("SELECT b.*, u.username FROM bill_payments b JOIN users u ON b.user_id = u.id WHERE b.status = 'pending' ORDER BY b.created_at DESC LIMIT 3")->fetchAll();

            $pending_deposits = $db->query("SELECT d.*, u.username FROM bank_deposits d JOIN users u ON d.user_id = u.id WHERE d.status = 'pending' ORDER BY d.created_at DESC LIMIT 3")->fetchAll();

            $pending_p2p_requests = $db->query("SELECT p.*, s.username AS sender_name, r.username AS recipient_name FROM p2p_requests p JOIN users s ON p.sender_id = s.id JOIN users r ON p.recipient_id = r.id WHERE p.status = 'pending' ORDER BY p.created_at DESC LIMIT 3")->fetchAll();

            // Find the latest ID among all pending requests

            $latestId = 0;

            foreach ([$pending_users, $pending_transactions, $pending_bills, $pending_deposits,$pending_p2p_requests] as $requests) {

                foreach ($requests as $request) {

                    if (isset($request['id']) && $request['id'] > $latestId) {

                        $latestId = $request['id'];

                    }

                }

            }

            

            // Generate HTML for the notification box

            $html = '';

            

            if (empty($pending_users) && empty($pending_transactions) && empty($pending_bills) && empty($pending_deposits) && empty($pending_p2p_requests)) {

                $html .= '<div class="box">No pending requests at this time.</div>';

            } else {

                if (!empty($pending_users)) {

                    $html .= '<div class="box"><strong>New User Registrations:</strong><br>';

                    foreach ($pending_users as $user) {

                        $html .= '- ' . htmlspecialchars($user['username']) . ' (' . htmlspecialchars($user['email']) . ')<br>';

                    }

                    $html .= '</div>';

                }

                

                if (!empty($pending_transactions)) {

                    $html .= '<div class="box"><strong>Pending Transactions:</strong><br>';

                    foreach ($pending_transactions as $txn) {

                        $html .= '- ' . htmlspecialchars($txn['username']) . ': LKR ' . number_format($txn['amount'], 2) . '<br>';

                    }

                    $html .= '</div>';

                }

                

                if (!empty($pending_bills)) {

                    $html .= '<div class="box"><strong>Pending Bill Payments:</strong><br>';

                    foreach ($pending_bills as $bill) {

                        $html .= '- ' . htmlspecialchars($bill['username']) . ': ' . htmlspecialchars($bill['bill_type']) . ' (LKR ' . number_format($bill['amount'], 2) . ')<br>';

                    }

                    $html .= '</div>';

                }

                

                if (!empty($pending_deposits)) {

                    $html .= '<div class="box"><strong>Pending Bank Deposits:</strong><br>';

                    foreach ($pending_deposits as $deposit) {

                        $html .= '- ' . htmlspecialchars($deposit['username']) . ': ' . htmlspecialchars($deposit['bank_name']) . ' (LKR ' . number_format($deposit['amount'], 2) . ')<br>';

                    }

                    $html .= '</div>';

                }

            }

            if (!empty($pending_p2p_requests)) {

                $html .= '<div class="box"><strong>Pending P2P Requests:</strong><br>';

                foreach ($pending_p2p_requests as $p2p) {

                    $html .= '- From ' . htmlspecialchars($p2p['sender_name']) . ' to ' . htmlspecialchars($p2p['recipient_name']) . ': LKR ' . number_format($p2p['amount'], 2) . '<br>';

                }

                $html .= '</div>';

            }

            echo json_encode(['success' => true, 'html' => $html, 'latestId' => $latestId]);

        } catch (PDOException $e) {

            echo json_encode(['success' => false, 'error' => 'Error checking live requests: ' . $e->getMessage()]);

        }

        exit();

    }

}



// Get count of pending requests

try {

    $pending_users = $db->query("SELECT COUNT(*) FROM users WHERE is_approved = 0")->fetchColumn();

    $pending_transactions = $db->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();

    $pending_bills = $db->query("SELECT COUNT(*) FROM bill_payments WHERE status = 'pending'")->fetchColumn();

    $pending_bank_deposits = $db->query("SELECT COUNT(*) FROM bank_deposits WHERE status = 'pending'")->fetchColumn();
    
    $pending_p2p_requests = $db->query("SELECT COUNT(*) FROM p2p_requests WHERE status = 'pending'")->fetchColumn();

    $total_pending = $pending_users + $pending_transactions + $pending_bills + $pending_bank_deposits + $pending_p2p_requests;

    

    // Store in session to compare later

    if (!isset($_SESSION['last_pending_count'])) {

        $_SESSION['last_pending_count'] = $total_pending;

    }

} catch (PDOException $e) {

    error_log("Error counting pending requests: " . $e->getMessage());

    $total_pending = 0;

}


// Generate CSRF token if not exists

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submissions with PRG pattern

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['admin_message'] = "Security token mismatch. Please try again.";
        header("Location: admin.php");
        exit();
    }



if (isset($_POST['approve_user'])) {
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    if ($user_id === false || $user_id < 1) {
        $_SESSION['admin_message'] = "Invalid user ID";
    } else {
        try {
            // Approve the user and set balance to 0
            $stmt = $db->prepare("UPDATE users SET is_approved = 1, balance = 0.00 WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['admin_message'] = "User approved successfully with LKR 0.00 balance";
            logAction($db, $_SESSION['admin_id'], "Approved user ID: $user_id with 0 balance");
        } catch (PDOException $e) {
            error_log("Approve user error: " . $e->getMessage());
            $_SESSION['admin_message'] = "Error approving user";
        }
    }
}

    

    if (isset($_POST['update_user'])) {

        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        $username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING));

        $full_name = trim(filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING));

        $email = trim(filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL));

        $shares = filter_input(INPUT_POST, 'shares', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        $balance = filter_input(INPUT_POST, 'balance', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);

        

        if (!$user_id || !$username || !$full_name || !$email || $shares === false || $balance === false) {

            $_SESSION['admin_message'] = "Invalid input data";

        } else {

            try {

                $stmt = $db->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, shares = ?, balance = ? WHERE id = ?");

                $stmt->execute([$username, $full_name, $email, $shares, $balance, $user_id]);

                $_SESSION['admin_message'] = "User updated successfully";

                logAction($db, $_SESSION['admin_id'], "Updated user ID: $user_id");

            } catch (PDOException $e) {

                error_log("Update user error: " . $e->getMessage());

                $_SESSION['admin_message'] = "Error updating user";

            }

        }

    }

    

    

    

if (isset($_POST['process_transaction'])) {
    $transaction_id = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);
    $status = in_array($_POST['status'], ['approved', 'rejected']) ? $_POST['status'] : null;
    
    if (!$transaction_id || !$status) {
        $_SESSION['admin_message'] = "Invalid transaction data";
    } else {
        $transactionStarted = false;
        try {
            $db->beginTransaction();
            $transactionStarted = true;
            
            $stmt = $db->prepare("SELECT user_id, amount, mobile_number, telecom_provider, profit_percentage FROM transactions WHERE id = ? FOR UPDATE");
            $stmt->execute([$transaction_id]);
            $transaction = $stmt->fetch();
            
            if ($transaction) {
                if ($status == 'approved') {
                    // Deduct from user's balance
                    $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                    $stmt->execute([$transaction['amount'], $transaction['user_id'], $transaction['amount']]);
                    
                    if ($stmt->rowCount() === 0) {
                        throw new Exception("Insufficient balance");
                    }
                    
                    // Generate receipt
                    $receipt_number = 'REC-' . strtoupper(bin2hex(random_bytes(4)));
                    $receipt_date = date('Y-m-d H:i:s');
                    
                    // Update transaction
                    $stmt = $db->prepare("UPDATE transactions SET 
                                          status = ?, 
                                          receipt_number = ?,
                                          receipt_date = ?,
                                          processed_at = NOW()
                                          WHERE id = ?");
                    $stmt->execute([$status, $receipt_number, $receipt_date, $transaction_id]);
                    
                    // Distribute profit if there's a profit percentage
                    // Distribute profit if there's a profit percentage
if ($transaction['profit_percentage'] > 0 && $transaction['telecom_provider']) {
    // First commit the main transaction
    $db->commit();
    $transactionStarted = false;
    
    // Then run profit distribution without transaction
    $distribution_result = distributeProfit(
        $db, 
        $transaction_id, 
        $transaction['user_id'], 
        $transaction['amount'],
        $transaction['profit_percentage'],
        $transaction['telecom_provider']
    );
    
    if (!$distribution_result['success']) {
        // If profit distribution fails, we can't rollback the main transaction
        // but we can log it and show an error
        error_log("Profit distribution failed after transaction commit: " . $distribution_result['error']);
        $_SESSION['admin_message'] = "Transaction approved but profit distribution failed: " . $distribution_result['error'];
    } else {
        // Log successful distribution
        $distribution = $distribution_result['distribution'];
        $log_message = "Processed transaction ID: $transaction_id as $status. ";
        $log_message .= "Profit: LKR " . number_format($distribution['total_profit'], 2) . " distributed. ";
        $log_message .= "Customer ID: " . $distribution_result['customer_id'] . " received LKR " . 
                     number_format($distribution['customer_personal'], 2) . " personal income. ";
        
        if ($distribution_result['referrer_id']) {
            $log_message .= "Referrer ID: " . $distribution_result['referrer_id'] . 
                          " received LKR " . number_format($distribution['referrer_group'], 2) . " group income.";
        }
        
        $log_message .= " Share price increased by LKR " . 
                     number_format($distribution_result['share_price_increase'], 8);
        
        logAction($db, $_SESSION['admin_id'], $log_message);
        $_SESSION['admin_message'] = "Transaction processed successfully";
        $_SESSION['admin_message'] .= " Profit distribution completed.";
        
        // ADD THIS NOTIFICATION CODE:
        // Send notification to user
        try {
            $stmt = $db->prepare("INSERT INTO notifications 
                                  (user_id, transaction_id, type, message, is_read) 
                                  VALUES (?, ?, 'transaction', ?, 0)");
            $message = "Your transaction of LKR " . number_format($transaction['amount'], 2) . 
                       " to " . $transaction['mobile_number'] . " has been approved.";
            $stmt->execute([$transaction['user_id'], $transaction_id, $message]);
        } catch (Exception $e) {
            error_log("Failed to send notification for transaction $transaction_id: " . $e->getMessage());
        }
    }
} else {
    // No profit distribution needed, commit and send notification
    $db->commit();
    $transactionStarted = false;
    
    // Send notification to user
    $stmt = $db->prepare("INSERT INTO notifications 
                          (user_id, transaction_id, type, message, is_read) 
                          VALUES (?, ?, 'transaction', ?, 0)");
    $message = "Your transaction of LKR " . number_format($transaction['amount'], 2) . 
               " to " . $transaction['mobile_number'] . " has been approved.";
    $stmt->execute([$transaction['user_id'], $transaction_id, $message]);
    
    $_SESSION['admin_message'] = "Transaction processed successfully";
}
                } else {
                    // For rejected transactions
                    $stmt = $db->prepare("UPDATE transactions SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $transaction_id]);
                    
                    $db->commit();
                    $transactionStarted = false;
                    $_SESSION['admin_message'] = "Transaction rejected successfully";
                }
            } else {
                $_SESSION['admin_message'] = "Transaction not found";
            }
        } catch (Exception $e) {
            if ($transactionStarted && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Transaction processing error: " . $e->getMessage());
            $_SESSION['admin_message'] = "Error processing transaction: " . $e->getMessage();
        }
    }
}


    

    
if (isset($_POST['process_bill_payment'])) {

    $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
    $status = in_array($_POST['status'], ['approved', 'rejected']) ? $_POST['status'] : null;

    if (!$payment_id || !$status) {
        $_SESSION['admin_message'] = "Invalid payment data";
    } else {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("SELECT user_id, amount, bill_type, account_number FROM bill_payments WHERE id = ? FOR UPDATE");
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch();

            if ($payment) {
                if ($status == 'approved') {
                    $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                    $stmt->execute([$payment['amount'], $payment['user_id'], $payment['amount']]);

                    if ($stmt->rowCount() === 0) {
                        throw new Exception("Insufficient balance");
                    }
                }

                $stmt = $db->prepare("UPDATE bill_payments SET status = ? WHERE id = ?");
                $stmt->execute([$status, $payment_id]);

                // Add notification for approved bill payment
                if ($status == 'approved') {
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) VALUES (?, 'bill_payment_approved', ?, 0)");
                    $message = "Your bill payment (" . htmlspecialchars($payment['bill_type']) . " - " . htmlspecialchars($payment['account_number']) . ") of LKR " . number_format($payment['amount'], 2) . " has been approved.";
                    $stmt->execute([$payment['user_id'], $message]);
                }

                $db->commit();
                $_SESSION['admin_message'] = "Bill payment processed successfully";
                logAction($db, $_SESSION['admin_id'], "Processed bill payment ID: $payment_id as $status");
            } else {
                $db->rollBack();
                $_SESSION['admin_message'] = "Payment not found";
            }
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Bill payment processing error: " . $e->getMessage());
            $_SESSION['admin_message'] = "Error processing payment: " . $e->getMessage();
        }
    }
}

    


if (isset($_POST['process_bank_deposit'])) {

    $deposit_id = filter_input(INPUT_POST, 'deposit_id', FILTER_VALIDATE_INT);
    $status = in_array($_POST['status'], ['approved', 'rejected']) ? $_POST['status'] : null;

    if (!$deposit_id || !$status) {
        $_SESSION['admin_message'] = "Invalid deposit data";
    } else {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("SELECT user_id, amount, bank_name FROM bank_deposits WHERE id = ? FOR UPDATE");
            $stmt->execute([$deposit_id]);
            $deposit = $stmt->fetch();

            if ($deposit) {
                if ($status == 'approved') {
                    $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                    $stmt->execute([$deposit['amount'], $deposit['user_id'], $deposit['amount']]);

                    if ($stmt->rowCount() === 0) {
                        throw new Exception("Insufficient balance");
                    }
                }

                $stmt = $db->prepare("UPDATE bank_deposits SET status = ? WHERE id = ?");
                $stmt->execute([$status, $deposit_id]);

                // Add notification for approved bank deposit
                if ($status == 'approved') {
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, message, is_read) VALUES (?, 'bank_deposit_approved', ?, 0)");
                    $message = "Your bank deposit of LKR " . number_format($deposit['amount'], 2) . " to " . htmlspecialchars($deposit['bank_name']) . " has been approved.";
                    $stmt->execute([$deposit['user_id'], $message]);
                }

                $db->commit();
                $_SESSION['admin_message'] = "Bank deposit processed successfully";
                logAction($db, $_SESSION['admin_id'], "Processed bank deposit ID: $deposit_id as $status");
            } else {
                $db->rollBack();
                $_SESSION['admin_message'] = "Deposit not found";
            }
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Bank deposit processing error: " . $e->getMessage());
            $_SESSION['admin_message'] = "Error processing deposit: " . $e->getMessage();
        }
    }
}

    

    if (isset($_POST['update_share_price'])) {

    $new_price = filter_input(INPUT_POST, 'new_share_price', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0.00000001]]);

    

    if ($new_price === false) {

        $_SESSION['admin_message'] = "Invalid share price value";

    } else {

        try {

            $stmt = $db->prepare("UPDATE shares_price SET price = ?, updated_at = NOW() WHERE id = 1");

            $stmt->execute([$new_price]);

            $_SESSION['admin_message'] = "Share price updated successfully to " . number_format($new_price, 8);

            logAction($db, $_SESSION['admin_id'], "Updated share price to " . number_format($new_price, 8));

            $_SESSION['play_notification'] = true;

        } catch (PDOException $e) {

            error_log("Share price update error: " . $e->getMessage());

            $_SESSION['admin_message'] = "Error updating share price";

        }

    }

}

// Handle expense addition with share price decrease
if (isset($_POST['add_expense'])) {
    $expense_date = $_POST['expense_date'];
    $expense_amount = filter_input(INPUT_POST, 'expense_amount', FILTER_VALIDATE_FLOAT);
    $expense_description = trim($_POST['expense_description'] ?? '');
    $expense_description = htmlspecialchars($expense_description, ENT_QUOTES, 'UTF-8');
    
    if (!$expense_date || !$expense_amount || $expense_amount <= 0 || empty($expense_description)) {
        $_SESSION['admin_message'] = "Invalid expense data. Please check all fields.";
        error_log("Expense validation failed: Date=$expense_date, Amount=$expense_amount, Desc=$expense_description");
    } else {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // 1. Add expense to database
            $stmt = $db->prepare("INSERT INTO daily_expenses (expense_date, amount, description, admin_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$expense_date, $expense_amount, $expense_description, $_SESSION['admin_id']]);
            
            $affectedRows = $stmt->rowCount();
            error_log("Expense insert affected rows: $affectedRows");
            
            if ($affectedRows > 0) {
                // 2. Calculate 30% of expense
                $expense_deduction = $expense_amount * 0.30;
                
                // 3. Calculate share price decrease (divided by 700 shares)
                $share_price_decrease = $expense_deduction / 700;
                
                // 4. Get current share price
                $stmt = $db->query("SELECT price FROM shares_price ORDER BY id DESC LIMIT 1");
                $current_price = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($current_price) {
                    // 5. Decrease share price
                    $new_price = $current_price['price'] - $share_price_decrease;
                    
                    // Ensure share price doesn't go below 0
                    if ($new_price < 0.00000001) {
                        $new_price = 0.00000001;
                    }
                    
                    $stmt = $db->prepare("UPDATE shares_price SET price = ?, updated_at = NOW() WHERE id = 1");
                    $stmt->execute([$new_price]);
                    
                    // 6. Log the share price change due to expense
                    $stmt = $db->prepare("
                        INSERT INTO share_price_history (price, change_amount, reason, admin_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $new_price,
                        -$share_price_decrease,
                        "Daily expense deduction: " . $expense_description . " (LKR " . number_format($expense_amount, 2) . ")",
                        $_SESSION['admin_id']
                    ]);
                }
                
                $db->commit();
                
                $_SESSION['admin_message'] = "Expense added successfully. Share price decreased by " . number_format($share_price_decrease, 8);
                logAction($db, $_SESSION['admin_id'], "Added daily expense: LKR " . number_format($expense_amount, 2) . " - " . $expense_description . ". Share price decreased by " . number_format($share_price_decrease, 8));
                
            } else {
                $db->rollBack();
                $_SESSION['admin_message'] = "Expense not added. Please try again.";
            }
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $_SESSION['admin_message'] = "Error adding expense: " . $e->getMessage();
            error_log("Expense insert error: " . $e->getMessage());
        }
    }
}

// Handle expense deletion
if (isset($_POST['delete_expense'])) {
    $expense_id = filter_input(INPUT_POST, 'expense_id', FILTER_VALIDATE_INT);
    
    if ($expense_id) {
        try {
            $stmt = $db->prepare("SELECT amount, description FROM daily_expenses WHERE id = ?");
            $stmt->execute([$expense_id]);
            $expense = $stmt->fetch();
            
            if ($expense) {
                $stmt = $db->prepare("DELETE FROM daily_expenses WHERE id = ?");
                $stmt->execute([$expense_id]);
                $_SESSION['admin_message'] = "Expense deleted successfully";
                logAction($db, $_SESSION['admin_id'], "Deleted expense: LKR " . number_format($expense['amount'], 2) . " - " . $expense['description']);
            } else {
                $_SESSION['admin_message'] = "Expense not found";
            }
        } catch (PDOException $e) {
            $_SESSION['admin_message'] = "Error deleting expense";
        }
    }
}

    

    $_SESSION['play_notification'] = true;

    header("Location: admin.php");

    exit();

}



// Get all users with pagination

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);

$per_page = 20;

$offset = ($page - 1) * $per_page;



try {

    $stmt = $db->query("SELECT COUNT(*) FROM users");

    $total_users = $stmt->fetchColumn();

    $total_pages = ceil($total_users / $per_page);

    

    $stmt = $db->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");

    $stmt->bindValue(1, $per_page, PDO::PARAM_INT);

    $stmt->bindValue(2, $offset, PDO::PARAM_INT);

    $stmt->execute();

    $users = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching users: " . $e->getMessage());

    die("Error loading user data. Please try again later.");

}



// Get pending transactions

try {

    $stmt = $db->query("SELECT t.*, u.username, u.balance FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.status = 'pending' ORDER BY t.created_at DESC");

    $transactions = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching transactions: " . $e->getMessage());

    $transactions = [];

}



// Get pending bill payments

try {

    $stmt = $db->query("SELECT b.*, u.username, u.balance FROM bill_payments b JOIN users u ON b.user_id = u.id WHERE b.status = 'pending' ORDER BY b.created_at DESC");

    $bill_payments = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching bill payments: " . $e->getMessage());

    $bill_payments = [];

}



// Get pending bank deposits

try {

    $stmt = $db->query("SELECT b.*, u.username, u.balance FROM bank_deposits b JOIN users u ON b.user_id = u.id WHERE b.status = 'pending' ORDER BY b.created_at DESC");

    $bank_deposits = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching bank deposits: " . $e->getMessage());

    $bank_deposits = [];

}

try {

    $stmt = $db->query("SELECT p.*, s.username AS sender_name, r.username AS recipient_name FROM p2p_requests p JOIN users s ON p.sender_id = s.id JOIN users r ON p.recipient_id = r.id WHERE p.status = 'pending' ORDER BY p.created_at DESC");

    $p2p_requests = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching P2P requests: " . $e->getMessage());

    $p2p_requests = [];

}



// Get current share price

try {

    $stmt = $db->query("SELECT * FROM shares_price ORDER BY updated_at DESC LIMIT 1");

    $current_price = $stmt->fetch();

} catch (PDOException $e) {

    error_log("Error fetching share price: " . $e->getMessage());

    $current_price = false;

}



// Get share price history

// Remove this:

// Get share price history

try {

    $stmt = $db->query("SELECT * FROM shares_price ORDER BY updated_at DESC LIMIT 10");

    $price_history = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Error fetching price history: " . $e->getMessage());

    $price_history = [];

}



// Check for admin messages

$admin_message = isset($_SESSION['admin_message']) ? htmlspecialchars($_SESSION['admin_message'], ENT_QUOTES, 'UTF-8') : null;

unset($_SESSION['admin_message']);



// Helper function to log admin actions

function logAction($db, $admin_id, $action) {

    try {

        $stmt = $db->prepare("INSERT INTO admin_logs (admin_id, action, ip_address) VALUES (?, ?, ?)");

        $stmt->execute([$admin_id, $action, $_SERVER['REMOTE_ADDR']]);

    } catch (PDOException $e) {

        error_log("Failed to log admin action: " . $e->getMessage());

    }

}



?>

<!DOCTYPE html>

<html lang="si">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MACINTERNAL - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">


    <style>

/* Replace your <style> block with this */

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #181818;
    color: #e0e0e0;
    margin: 0;
    padding: 0;
    transition: background 0.3s;
}

.header {
    background: linear-gradient(90deg, #232526 0%, #414345 100%);
    color: #fff;
    padding: 18px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 16px rgba(0,0,0,0.4);
    animation: fadeInDown 0.8s;
}

@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-30px);}
    to { opacity: 1; transform: translateY(0);}
}

.header h1 {
    margin: 0;
    font-size: 26px;
    letter-spacing: 1px;
    font-weight: 600;
}

.container {
    display: flex;
    min-height: calc(100vh - 60px);
    flex-direction: column;
}

.sidebar {
    width: 100%;
    background: #222;
    color: #fff;
    padding: 12px 0;
    flex-wrap: wrap;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    animation: fadeInLeft 0.8s;
}

@keyframes fadeInLeft {
    from { opacity: 0; transform: translateX(-40px);}
    to { opacity: 1; transform: translateX(0);}
}

.sidebar a {
    color: #fff;
    padding: 12px 18px;
    text-decoration: none;
    margin: 0 4px;
    border-radius: 6px;
    transition: background 0.2s, color 0.2s;
    font-weight: 500;
    position: relative;
}

.sidebar a:hover {
    background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
    color: #fff;
    box-shadow: 0 2px 8px rgba(78,84,200,0.2);
}

.main-content {
    flex: 1;
    padding: 20px;
    animation: fadeIn 1s;
}

@keyframes fadeIn {
    from { opacity: 0;}
    to { opacity: 1;}
}

.section {
    background: #222;
    border-radius: 8px;
    padding: 22px;
    margin-bottom: 18px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.3);
    overflow-x: auto;
    transition: box-shadow 0.3s;
}

.section:hover {
    box-shadow: 0 4px 24px rgba(78,84,200,0.15);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 15px;
    min-width: 600px;
    background: #181818;
    border-radius: 8px;
    overflow: hidden;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #333;
    transition: background 0.2s;
}

th {
    background: #232526;
    color: #8f94fb;
    font-weight: 600;
}

tr {
    transition: background 0.2s;
}

tr:hover {
    background: #292929;
}

.form-group {
    margin-bottom: 12px;
}

label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #8f94fb;
}

input[type="text"], input[type="email"], input[type="number"], select {
    width: 100%;
    padding: 9px;
    border: 1px solid #333;
    border-radius: 5px;
    background: #181818;
    color: #e0e0e0;
    box-sizing: border-box;
    transition: border 0.2s;
}

input:focus, select:focus {
    border-color: #8f94fb;
    outline: none;
}

button {
    padding: 9px 14px;
    background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
    color: #fff;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin: 2px;
    font-weight: 500;
    transition: background 0.2s, box-shadow 0.2s;
    box-shadow: 0 2px 8px rgba(78,84,200,0.12);
}

/* Add to your existing CSS */
#daily-expenses-section {
    border: 2px solid #4e54c8;
    background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
}

#daily-expenses-section h2 {
    color: #8f94fb;
    border-bottom: 2px solid #4e54c8;
    padding-bottom: 10px;
}

/* Form styling for better visibility */
#daily-expenses-section input,
#daily-expenses-section textarea,
#daily-expenses-section select {
    background: #333 !important;
    color: #fff !important;
    border: 1px solid #555 !important;
}

#daily-expenses-section input:focus,
#daily-expenses-section textarea:focus {
    border-color: #8f94fb !important;
    box-shadow: 0 0 5px rgba(143, 148, 251, 0.5) !important;
}

button:hover {
    background: linear-gradient(90deg, #232526 0%, #414345 100%);
    box-shadow: 0 4px 16px rgba(78,84,200,0.18);
}

.two-columns {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.two-columns .form-group {
    flex: 1;
    min-width: 200px;
}

.status-pending {
    color: #ffb347;
    font-weight: bold;
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0% { color: #ffb347;}
    50% { color: #fff;}
    100% { color: #ffb347;}
}

.status-approved {
    color: #4CAF50;
    font-weight: bold;
}

.status-rejected {
    color: #e74c3c;
    font-weight: bold;
}

.message {
    padding: 12px;
    margin-bottom: 18px;
    border-radius: 6px;
    font-size: 1.05em;
    animation: fadeIn 0.7s;
}

.success {
    background: linear-gradient(90deg, #232526 0%, #4CAF50 100%);
    color: #fff;
}

.error {
    background: linear-gradient(90deg, #232526 0%, #e74c3c 100%);
    color: #fff;
}

.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(24,24,24,0.85);
    z-index: 1000;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.5s;
}

.modal-content {
    background: #232526;
    padding: 22px;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 4px 24px rgba(78,84,200,0.18);
    animation: scaleIn 0.4s;
}

@keyframes scaleIn {
    from { transform: scale(0.8); opacity: 0;}
    to { transform: scale(1); opacity: 1;}
}

.pagination {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 7px;
    margin-top: 18px;
}

.pagination a {
    padding: 7px 13px;
    background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
    color: #fff;
    text-decoration: none;
    border-radius: 4px;
    font-weight: 500;
    transition: background 0.2s;
}

.pagination a:hover, .pagination a[style*="font-weight:bold;"] {
    background: linear-gradient(90deg, #232526 0%, #414345 100%);
}

.loading {
    display: none;
    text-align: center;
    padding: 12px;
    color: #8f94fb;
    font-size: 1.1em;
    animation: fadeIn 0.7s;
}

@media (min-width: 768px) {
    .container {
        flex-direction: row;
    }
    .sidebar {
        width: 250px;
        flex-direction: column;
        padding: 24px 0;
    }
    .sidebar a {
        display: block;
        padding: 12px 24px;
    }
    .main-content {
        padding: 28px;
    }
    .section {
        padding: 28px;
    }
}

/* Live requests notification styles (unchanged) */
.live-requests {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 300px;
    max-height: 400px;
    overflow-y: auto;
    background: #232526;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.4);
    z-index: 1000;
    display: none;
    color: #fff;
    animation: fadeInUp 0.5s;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px);}
    to { opacity: 1; transform: translateY(0);}
}

.live-requests-header {
    background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
    color: white;
    padding: 10px;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.live-requests-header h3 {
    margin: 0;
    font-size: 16px;
}

.live-requests-content {
    padding: 10px;
}

.box {
    background: #181818;
    border: 1px solid #333;
    padding: 13px;
    margin-bottom: 10px;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(78,84,200,0.08);
}

.box strong {
    color: #8f94fb;
}

.notification-bell {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(78,84,200,0.18);
    z-index: 1001;
    font-size: 1.7em;
    transition: background 0.2s;
    animation: bellPulse 1.5s infinite;
}

@keyframes bellPulse {
    0% { box-shadow: 0 2px 8px rgba(78,84,200,0.18);}
    50% { box-shadow: 0 4px 16px rgba(78,84,200,0.28);}
    100% { box-shadow: 0 2px 8px rgba(78,84,200,0.18);}
}

.notification-bell .badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #e74c3c;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 13px;
    font-weight: bold;
    box-shadow: 0 2px 8px rgba(231,76,60,0.18);
    animation: badgeBounce 1s infinite;
}

@keyframes badgeBounce {
    0%, 100% { transform: scale(1);}
    50% { transform: scale(1.2);}
}

    </style>

</head>


<body>

    <div class="header">

        <h1>MACINTERNAL - Admin Dashboard</h1>

        <div>

            <span style="color: white; margin-right: 15px;">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>

            <a href="admin_logout.php" style="color: white; text-decoration: none;">Logout</a>

        </div>

    </div>

    

    <div class="container">

        <div class="sidebar">

            <a href="admin.php">Dashboard</a>
            <a href="#daily-expenses-section">Daily Expenses</a>
            <a href="#profit-reports-section">Profit Reports</a>
            <a href="#csr-section">CSR Fund</a>
            <a href="admin_welfare_orders.php">W/F Orders</a>

            <a href="admin_welfare.php">Welfere</a>

            <a href="site-control.php">OPEN/CLOSE</a>

            <a href="p2p_admin.php">P2P</a>

            <a href="admin_activity_logs.php">Activity Log</a>

            <a href="transaction_history.php">History all</a>

            <a href="#share-price-section">Share Price</a>
               
            <a href="marketplace_admin.php">Market Place Manage</a>
        </div>

        

        <div class="main-content">

            <?php if ($admin_message): ?>

                <div class="message <?php echo strpos($admin_message, 'Error') !== false ? 'error' : 'success'; ?>">

                    <?php echo $admin_message; ?>

                </div>

            <?php endif; ?>

                        <div class="section" id="pending-transactions-section">

                <h2>Pending Transactions</h2>

                <?php if (!empty($transactions)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>Username</th>

                                    <th>Mobile Number</th>

                                    <th>Amount</th>

                                    <th>Date</th>

                                    <th>Status</th>

                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($transactions as $transaction): ?>

                                    <tr>

                                        <td><?php echo htmlspecialchars($transaction['username']); ?></td>

                                        <td><?php echo htmlspecialchars($transaction['mobile_number']); ?></td>

                                        <td>LKR <?php echo number_format($transaction['amount'], 2); ?></td>

                                        <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>

                                        <td class="status-pending">Pending</td>

                                        <td>

                                            <form action="admin.php" method="post">

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">

                                                <select name="status" required style="margin-bottom: 5px;">

                                                    <option value="approved">Approve</option>

                                                    <option value="rejected">Reject</option>

                                                </select>

                                                <button type="submit" name="process_transaction">Process</button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No pending transactions.</p>

                <?php endif; ?>

            </div>

            ...................................................................

            
            <div class="section" id="pending-bills-section">

                <h2>Pending Bill Payments</h2>

                <?php if (!empty($bill_payments)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>User</th>

                                    <th>Bill Type</th>

                                    <th>Account Number</th>

                                    <th>Amount</th>

                                    <th>Date</th>

                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($bill_payments as $payment): ?>

                                    <tr>

                                        <td><?php echo htmlspecialchars($payment['username']); ?></td>

                                        <td><?php echo $payment['bill_type'] == 'electricity' ? 'Electricity' : 'Water'; ?></td>

                                        <td><?php echo htmlspecialchars($payment['account_number']); ?></td>

                                        <td>LKR <?php echo number_format($payment['amount'], 2); ?></td>

                                        <td><?php echo date('Y-m-d H:i', strtotime($payment['created_at'])); ?></td>

                                        <td>

                                            <form action="admin.php" method="post">

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">

                                                <select name="status" required style="margin-bottom: 5px;">

                                                    <option value="approved">Approve</option>

                                                    <option value="rejected">Reject</option>

                                                </select>

                                                <button type="submit" name="process_bill_payment">Process</button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No pending bill payments.</p>

                <?php endif; ?>

            </div>
            
            ....................................................................

                        <div class="section" id="pending-bank-deposits-section">

                <h2>Pending Bank Deposits</h2>

                <?php if (!empty($bank_deposits)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>User</th>

                                    <th>Bank</th>

                                    <th>Recipient</th>

                                    <th>Account Number</th>

                                    <th>Amount</th>

                                    <th>Date</th>

                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($bank_deposits as $deposit): ?>

                                    <tr>

                                        <td><?php echo htmlspecialchars($deposit['username']); ?></td>

                                        <td><?php echo htmlspecialchars($deposit['bank_name']); ?></td>

                                        <td><?php echo htmlspecialchars($deposit['recipient_name']); ?></td>

                                        <td><?php echo htmlspecialchars($deposit['account_number']); ?></td>

                                        <td>LKR <?php echo number_format($deposit['amount'], 2); ?></td>

                                        <td><?php echo date('Y-m-d H:i', strtotime($deposit['created_at'])); ?></td>

                                        <td>

                                            <form action="admin.php" method="post">

                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">

                                                <select name="status" required style="margin-bottom: 5px;">

                                                    <option value="approved">Approve</option>

                                                    <option value="rejected">Reject</option>

                                                </select>

                                                <button type="submit" name="process_bank_deposit">Process</button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No pending bank deposits.</p>

                <?php endif; ?>

            </div>

            ....................................................................

                        <!-- New Share Price Management Section -->

            <div class="section" id="share-price-section">

                <h2>Share Price Management</h2>

                

                <div class="form-group">

                    <label>Current Share Price:</label>

                    <p style="font-size: 1.2em; font-weight: bold;">

                        <?php echo $current_price ? number_format($current_price['price'], 8) : 'Not set'; ?>

                    </p>

                    <p><small>Last updated: <?php echo $current_price ? date('Y-m-d H:i', strtotime($current_price['updated_at'])) : 'Never'; ?></small></p>

                </div>

                

                <form action="admin.php" method="post">

                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">

                        <label for="new_share_price">New Share Price:</label>

                        <input type="number" id="new_share_price" name="new_share_price" step="0.00000001" min="0.00000001" required>

                    </div>

                    <button type="submit" name="update_share_price">Update Share Price</button>

                </form>

                

                <h3>Price History</h3>

                <?php if (!empty($price_history)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>Price</th>

                                    <th>Updated At</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($price_history as $price): ?>

                                    <tr>

                                        <td><?php echo number_format($price['price'], 8); ?></td>

                                        <td><?php echo date('Y-m-d H:i', strtotime($price['updated_at'])); ?></td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No price history available.</p>

                <?php endif; ?>

            </div>

            <!-- Daily Expenses Section -->
<!-- Daily Expenses Section -->
<div class="section" id="daily-expenses-section">
    <h2>📊 Daily Expenses Management</h2>
    
    <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 20px;">
        <div style="flex: 1; min-width: 300px; background: #2a2a2a; padding: 15px; border-radius: 5px;">
            <h3 style="margin-top: 0;">Add New Expense</h3>
            <form action="admin.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <div class="form-group">
                    <label for="expense_date">Date</label>
                    <input type="date" id="expense_date" name="expense_date" 
                           value="<?php echo date('Y-m-d'); ?>" required
                           style="width: 100%; padding: 8px; background: #333; color: white; border: 1px solid #444; border-radius: 4px;">
                </div>
                
                <div class="form-group">
                    <label for="expense_amount">Amount (LKR)</label>
                    <input type="number" id="expense_amount" name="expense_amount" 
                           step="0.01" min="0" required placeholder="0.00"
                           style="width: 100%; padding: 8px; background: #333; color: white; border: 1px solid #444; border-radius: 4px;">
                </div>
                
                <div class="form-group">
                    <label for="expense_description">Description</label>
                    <textarea id="expense_description" name="expense_description" rows="3" required
                              style="width: 100%; padding: 8px; background: #333; color: white; border: 1px solid #444; border-radius: 4px;"></textarea>
                </div>
                
                <button type="submit" name="add_expense" 
                        style="background: #4e54c8; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;">
                    Add Expense
                </button>
            </form>
        </div>
        
        <div style="flex: 1; min-width: 300px;">
            <h3>Today's Expenses Summary</h3>
            <?php
            try {
                // Get today's expenses
                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(amount), 0) as total_expenses, COUNT(*) as expense_count 
                    FROM daily_expenses 
                    WHERE expense_date = CURDATE()
                ");
                $stmt->execute();
                $summary = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Get current share price
                $stmt = $db->query("SELECT price FROM shares_price ORDER BY id DESC LIMIT 1");
                $share_price = $stmt->fetch(PDO::FETCH_ASSOC);
                $current_share_price = $share_price ? $share_price['price'] : 0;
                
                // Calculate share price decrease (30% of expenses / 700 shares)
                $expense_share_decrease = ($summary['total_expenses'] * 0.30) / 700;
                $new_share_price = $current_share_price - $expense_share_decrease;
                
                echo "<div style='background: #232526; padding: 15px; border-radius: 5px; color: white; margin-bottom: 15px;'>";
                echo "<p><strong>Total Expenses Today:</strong> LKR " . number_format($summary['total_expenses'], 2) . "</p>";
                echo "<p><strong>Number of Expenses:</strong> " . $summary['expense_count'] . "</p>";
                echo "<p><strong>30% Deduction from Company Profit:</strong> LKR " . number_format($summary['total_expenses'] * 0.30, 2) . "</p>";
                echo "<hr style='border-color: #444;'>";
                echo "<p><strong>Current Share Price:</strong> " . number_format($current_share_price, 8) . "</p>";
                echo "<p><strong>Share Price Decrease:</strong> " . number_format($expense_share_decrease, 8) . "</p>";
                echo "<p><strong>New Share Price After Expenses:</strong> " . number_format($new_share_price, 8) . "</p>";
                echo "</div>";
                
            } catch (PDOException $e) {
                echo "<div style='background: #ff3333; padding: 10px; border-radius: 5px; color: white;'>";
                echo "Error loading expenses: " . htmlspecialchars($e->getMessage());
                echo "</div>";
            }
            ?>
        </div>
    </div>
    
    <h3>Today's Expenses List</h3>
    <?php
    try {
        $stmt = $db->query("
            SELECT de.*, a.username as admin_name 
            FROM daily_expenses de 
            LEFT JOIN admin a ON de.admin_id = a.id 
            WHERE expense_date = CURDATE() 
            ORDER BY created_at DESC
        ");
        $expenses = $stmt->fetchAll();
        
        if (!empty($expenses)) {
            echo '<div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: #2a2a2a;">
                        <thead>
                            <tr style="background: #3a3a3a;">
                                <th style="padding: 10px; border: 1px solid #444;">Time</th>
                                <th style="padding: 10px; border: 1px solid #444;">Amount</th>
                                <th style="padding: 10px; border: 1px solid #444;">Description</th>
                                <th style="padding: 10px; border: 1px solid #444;">Added By</th>
                                <th style="padding: 10px; border: 1px solid #444;">Action</th>
                            </tr>
                        </thead>
                        <tbody>';
            
            foreach ($expenses as $expense) {
                echo '<tr>
                        <td style="padding: 10px; border: 1px solid #444;">' . date('H:i:s', strtotime($expense['created_at'])) . '</td>
                        <td style="padding: 10px; border: 1px solid #444; color: #ff6b6b; font-weight: bold;">LKR ' . number_format($expense['amount'], 2) . '</td>
                        <td style="padding: 10px; border: 1px solid #444;">' . htmlspecialchars($expense['description']) . '</td>
                        <td style="padding: 10px; border: 1px solid #444;">' . htmlspecialchars($expense['admin_name'] ?? 'System') . '</td>
                        <td style="padding: 10px; border: 1px solid #444;">
                            <form action="admin.php" method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">
                                <input type="hidden" name="expense_id" value="' . $expense['id'] . '">
                                <button type="submit" name="delete_expense" 
                                        onclick="return confirm(\'Delete this expense?\\nLKR ' . number_format($expense['amount'], 2) . ' - ' . htmlspecialchars($expense['description']) . '\')"
                                        style="background: #ff3333; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>';
            }
            
            echo '</tbody>
                </table>
            </div>';
        } else {
            echo '<div style="background: #2a2a2a; padding: 20px; border-radius: 5px; text-align: center;">';
            echo '<p>No expenses recorded for today.</p>';
            echo '</div>';
        }
    } catch (PDOException $e) {
        echo '<div style="background: #ff3333; padding: 10px; border-radius: 5px; color: white;">';
        echo "Error loading expenses: " . htmlspecialchars($e->getMessage());
        echo '</div>';
    }
    ?>
</div>

<!-- Profit Reports Section -->
<div class="section" id="profit-reports-section">
    <h2>💰 Profit Distribution Reports</h2>
    
    <form method="get" style="margin-bottom: 20px;">
        <input type="hidden" name="action" value="profit_report">
        <div class="form-group">
            <label for="report_date">Select Date</label>
            <input type="date" id="report_date" name="report_date" value="<?php echo date('Y-m-d'); ?>">
        </div>
        <button type="submit">Generate Report</button>
    </form>
<?php
if (isset($_GET['action']) && $_GET['action'] === 'profit_report') {
    $report_date = $_GET['report_date'] ?? date('Y-m-d');
    $summary = getProfitSummary($db, $report_date);
    
    if ($summary && $summary['success']) {
        echo '<div style="background: #232526; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <h3>Profit Distribution Summary for ' . $report_date . '</h3>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                    <div style="background: #4e54c8; padding: 15px; border-radius: 5px;">
                        <h4>Total Transactions</h4>
                        <p style="font-size: 24px; font-weight: bold;">' . $summary['summary']['transaction_count'] . '</p>
                    </div>
                    
                    <div style="background: #8f94fb; padding: 15px; border-radius: 5px;">
                        <h4>Total Profit</h4>
                        <p style="font-size: 24px; font-weight: bold;">LKR ' . number_format($summary['summary']['total_profit'], 2) . '</p>
                    </div>
                    
                    <div style="background: #4CAF50; padding: 15px; border-radius: 5px;">
                        <h4>Customer Personal Income</h4>
                        <p style="font-size: 24px; font-weight: bold;">LKR ' . number_format($summary['summary']['total_customer_personal'], 2) . '</p>
                    </div>
                    
                    <div style="background: #2196F3; padding: 15px; border-radius: 5px;">
                        <h4>Referrer Group Income</h4>
                        <p style="font-size: 24px; font-weight: bold;">LKR ' . number_format($summary['summary']['total_referrer_group'], 2) . '</p>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #444;">
                    <h4>Detailed Breakdown</h4>
                    <table style="width: 100%; margin-top: 10px;">
                        <tr>
                            <td><strong>Family Income Distributed:</strong></td>
                            <td>LKR ' . number_format($summary['summary']['total_family_income'], 2) . '</td>
                        </tr>
                        <tr>
                            <td><strong>Company Profit:</strong></td>
                            <td>LKR ' . number_format($summary['summary']['total_company_profit'], 2) . '</td>
                        </tr>
                        <tr>
                            <td><strong>CSR Contribution:</strong></td>
                            <td>LKR ' . number_format($summary['summary']['total_csr'], 2) . '</td>
                        </tr>
                        <tr>
                            <td><strong>Share Price Increase:</strong></td>
                            <td>LKR ' . number_format($summary['summary']['total_share_increase'], 8) . '</td>
                        </tr>
                        <tr>
                            <td><strong>Daily Expenses:</strong></td>
                            <td>LKR ' . number_format($summary['expenses']['total_expenses'], 2) . '</td>
                        </tr>
                        <tr>
                            <td><strong>CSR Fund Balance:</strong></td>
                            <td>LKR ' . number_format($summary['csr_balance'], 2) . '</td>
                        </tr>
                    </table>
                </div>
            </div>';
        
        // Show transaction details
        try {
            $stmt = $db->prepare("
                SELECT pd.*, t.mobile_number, t.amount as transaction_amount, 
                       u.username as customer, r.username as referrer_name,
                       DATE_FORMAT(pd.created_at, '%H:%i') as time
                FROM profit_distribution pd
                LEFT JOIN transactions t ON pd.transaction_id = t.id
                LEFT JOIN users u ON pd.user_id = u.id
                LEFT JOIN users r ON pd.referrer_user_id = r.id
                WHERE DATE(pd.created_at) = ?
                ORDER BY pd.created_at DESC
            ");
            $stmt->execute([$report_date]);
            $distributions = $stmt->fetchAll();
            
            if (!empty($distributions)) {
                echo '<h3>Transaction Details</h3>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Provider</th>
                                    <th>Referrer</th>
                                    <th>Customer Personal</th>
                                    <th>Referrer Group</th>
                                    <th>Family Income</th>
                                    <th>Company</th>
                                    <th>CSR</th>
                                </tr>
                            </thead>
                            <tbody>';
                
                $totals = [
                    'transaction_amount' => 0,
                    'customer_personal' => 0,
                    'referrer_group' => 0,
                    'family_income' => 0,
                    'company_profit' => 0,
                    'csr' => 0
                ];
                
                foreach ($distributions as $dist) {
                    $totals['transaction_amount'] += $dist['transaction_amount'];
                    $totals['customer_personal'] += $dist['customer_personal_income'];
                    $totals['referrer_group'] += $dist['referrer_group_income'];
                    $totals['family_income'] += $dist['family_income_total'];
                    $totals['company_profit'] += $dist['company_profit'];
                    $totals['csr'] += $dist['csr_contribution'];
                    
                    echo '<tr>
                            <td>' . $dist['time'] . '</td>
                            <td>' . htmlspecialchars($dist['customer']) . '</td>
                            <td>LKR ' . number_format($dist['transaction_amount'], 2) . '</td>
                            <td>' . htmlspecialchars($dist['provider_type']) . '</td>
                            <td>' . ($dist['referrer_name'] ? htmlspecialchars($dist['referrer_name']) : 'None') . '</td>
                            <td>LKR ' . number_format($dist['customer_personal_income'], 2) . '</td>
                            <td>LKR ' . number_format($dist['referrer_group_income'], 2) . '</td>
                            <td>LKR ' . number_format($dist['family_income_total'], 2) . '</td>
                            <td>LKR ' . number_format($dist['company_profit'], 2) . '</td>
                            <td>LKR ' . number_format($dist['csr_contribution'], 2) . '</td>
                        </tr>';
                }
                
                echo '<tr style="font-weight: bold; background-color: #f0f0f0;">
                        <td colspan="2">TOTALS</td>
                        <td>LKR ' . number_format($totals['transaction_amount'], 2) . '</td>
                        <td></td>
                        <td></td>
                        <td>LKR ' . number_format($totals['customer_personal'], 2) . '</td>
                        <td>LKR ' . number_format($totals['referrer_group'], 2) . '</td>
                        <td>LKR ' . number_format($totals['family_income'], 2) . '</td>
                        <td>LKR ' . number_format($totals['company_profit'], 2) . '</td>
                        <td>LKR ' . number_format($totals['csr'], 2) . '</td>
                    </tr>
                </tbody>
            </table>
        </div>';
            } else {
                echo '<p>No profit distributions found for ' . $report_date . '</p>';
            }
        } catch (PDOException $e) {
            echo '<p>Error loading distribution details: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    } else {
        echo '<p>Error generating report. Please check if the profit_functions.php file exists and contains the getProfitSummary() function.</p>';
        if ($summary && isset($summary['error'])) {
            echo '<p>Error details: ' . htmlspecialchars($summary['error']) . '</p>';
        }
    }
}
?>
</div>

<!-- CSR Fund Section -->
<div class="section" id="csr-section">
    <h2>🤝 CSR Fund Management</h2>
<?php
try {
    $stmt = $db->query("SELECT COALESCE(balance, 0) as balance FROM csr_fund ORDER BY id DESC LIMIT 1");
    $csr_balance = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<div style='background: #232526; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;'>
            <h3>CSR Fund Balance</h3>
            <p style='font-size: 36px; font-weight: bold; color: #4CAF50;'>LKR " . number_format($csr_balance['balance'], 2) . "</p>
          </div>";
    
    $stmt = $db->query("
        SELECT cf.*, t.mobile_number 
        FROM csr_fund cf 
        LEFT JOIN transactions t ON cf.transaction_id = t.id 
        ORDER BY cf.created_at DESC 
        LIMIT 10
    ");
    $contributions = $stmt->fetchAll();
    
    if (!empty($contributions)) {
        echo '<h3>Recent Contributions</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>';
        
        foreach ($contributions as $contribution) {
            echo '<tr>
                    <td>' . date('Y-m-d H:i', strtotime($contribution['created_at'])) . '</td>
                    <td>LKR ' . number_format($contribution['amount'], 2) . '</td>
                    <td>' . htmlspecialchars($contribution['description']) . '</td>
                    <td>LKR ' . number_format($contribution['balance'], 2) . '</td>
                </tr>';
        }
        
        echo '</tbody>
            </table>
        </div>';
    }
} catch (PDOException $e) {
    echo '<p>Error loading CSR fund: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>
</div>

        </div>

    </div>


    .............................. <br>
    ..............................<br>
    ..............................<br>

            

            <div class="section" id="pending-users-section">

                <h2>Pending User Approvals</h2>

                <?php if (!empty($users)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>Username</th>

                                    <th>Full Name</th>

                                    <th>Email</th>

                                    <th>Shares</th>

                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($users as $user): ?>

                                    <?php if (!$user['is_approved']): ?>

                                        <tr>

                                            <td><?php echo htmlspecialchars($user['username']); ?></td>

                                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>

                                            <td><?php echo htmlspecialchars($user['email']); ?></td>

                                            <td><?php echo $user['shares']; ?></td>

                                            <td>

                                                <form action="admin.php" method="post">

                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">

                                                    <button type="submit" name="approve_user">Approve</button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No users pending approval.</p>

                <?php endif; ?>

            </div>

            

            <div class="section">

                <h2>All Users</h2>

                <button onclick="refreshPage()">Refresh Data</button>

                <?php if (!empty($users)): ?>

                    <div style="overflow-x: auto;">

                        <table>

                            <thead>

                                <tr>

                                    <th>Username</th>

                                    <th>Full Name</th>

                                    <th>Email</th>

                                    <th>Shares</th>

                                    <th>Balance</th>

                                    <th>Referral Code</th>

                                    <th>Actions</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td><?php echo htmlspecialchars($user['username']); ?></td>

                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>

                                        <td><?php echo htmlspecialchars($user['email']); ?></td>

                                        <td><?php echo $user['shares']; ?></td>

                                        <td>LKR <?php echo number_format($user['balance'], 2); ?></td>

                                        <td><?php echo $user['referral_code'] ? htmlspecialchars($user['referral_code']) : 'N/A'; ?></td>

                                        <td>

                                            

                                            

                                            <a href="admin_edit_user.php?id=<?php echo $user['id']; ?>">Details</a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    

                    <div class="pagination">

                        <?php if ($page > 1): ?>

                            <a href="?page=<?php echo $page - 1; ?>">Previous</a>

                        <?php endif; ?>

                        

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>

                            <a href="?page=<?php echo $i; ?>" <?php echo $i == $page ? 'style="font-weight:bold;"' : ''; ?>><?php echo $i; ?></a>

                        <?php endfor; ?>

                        

                        <?php if ($page < $total_pages): ?>

                            <a href="?page=<?php echo $page + 1; ?>">Next</a>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <p>No users found.</p>

                <?php endif; ?>

            </div>

            



            

            



            



    

    <!-- Live Requests Notification Panel -->

    <div class="notification-bell" onclick="toggleLiveRequests()">

        🔔

        <div class="badge" id="notificationBadge">0</div>

    </div>

    

    <div class="live-requests" id="liveRequestsPanel">

        <div class="live-requests-header">

            <h3>🔔 Live Requests</h3>

            <button onclick="toggleLiveRequests()" style="background: none; border: none; color: white; cursor: pointer;">✕</button>

        </div>

        <div class="live-requests-content" id="liveRequestsContent">

            Loading live requests...

        </div>

    </div>

    

    <!-- Edit User Modal -->

    <div id="editModal" class="modal">

        <div class="modal-content">

            <h2>Edit User Information</h2>

            <form id="editForm" action="admin.php" method="post">

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="user_id" id="editUserId">

                <div class="form-group">

                    <label for="editUsername">Username</label>

                    <input type="text" id="editUsername" name="username" required>

                </div>

                <div class="form-group">

                    <label for="editFullName">Full Name</label>

                    <input type="text" id="editFullName" name="full_name" required>

                </div>

                <div class="form-group">

                    <label for="editEmail">Email</label>

                    <input type="email" id="editEmail" name="email" required>

                </div>

                <div class="two-columns">

                    <div class="form-group">

                        <label for="editShares">Shares</label>

                        <input type="number" id="editShares" name="shares" min="0" required>

                    </div>

                    <div class="form-group">

                        <label for="editBalance">Balance (LKR)</label>

                        <input type="number" id="editBalance" name="balance" step="0.01" min="0" required>

                    </div>

                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">

                    <button type="button" onclick="closeEditModal()">Cancel</button>

                    <button type="submit" name="update_user">Update</button>

                </div>

            </form>

        </div>

    </div>

    

    <!-- Upload Receipt Modal -->






    <audio id="notificationSound" preload="auto">
        <source src="../assets/sounds/notification1.wav" type="audio/mpeg">
    </audio>

    

    <script>

    // Modal functions

    function openEditModal(id, username, fullName, email, shares, balance) {

        document.getElementById('editUserId').value = id;

        document.getElementById('editUsername').value = username;

        document.getElementById('editFullName').value = fullName;

        document.getElementById('editEmail').value = email;

        document.getElementById('editShares').value = shares;

        document.getElementById('editBalance').value = balance;

        document.getElementById('editModal').style.display = 'flex';

    }

    

    function closeEditModal() {

        document.getElementById('editModal').style.display = 'none';

    }

    

    function openReceiptModal(id) {

        document.getElementById('receiptUserId').value = id;

        document.getElementById('receiptModal').style.display = 'flex';

    }

    

    function closeReceiptModal() {

        document.getElementById('receiptModal').style.display = 'none';

    }



    // Manual refresh function

    function refreshPage() {

        window.location.reload();

    }

    

    

    // Close modal when clicking outside

    window.addEventListener('click', function(event) {

        if (event.target === document.getElementById('editModal')) {

            closeEditModal();

        }

        if (event.target === document.getElementById('receiptModal')) {

            closeReceiptModal();

        }

    });



    // Audio for notifications

    const notificationSound = document.getElementById('notificationSound');

    

    // Play notification sound after form submission

    <?php if (isset($_SESSION['play_notification']) && $_SESSION['play_notification']): ?>

        notificationSound.play().catch(e => {

            console.log('Audio playback failed:', e);

        });

        <?php unset($_SESSION['play_notification']); ?>

    <?php endif; ?>

    

    // Live requests functionality

    let lastRequestId = 0;

    let requestCount = 0;

    const liveRequestsPanel = document.getElementById('liveRequestsPanel');

    const liveRequestsContent = document.getElementById('liveRequestsContent');

    const notificationBadge = document.getElementById('notificationBadge');

    

    function toggleLiveRequests() {

        if (liveRequestsPanel.style.display === 'block') {

            liveRequestsPanel.style.display = 'none';

            requestCount = 0;

            updateBadge();

        } else {

            liveRequestsPanel.style.display = 'block';

            checkLiveRequests();

        }

    }

    

    function updateBadge() {

        notificationBadge.textContent = requestCount > 0 ? requestCount : '';

        notificationBadge.style.display = requestCount > 0 ? 'flex' : 'none';

    }

    

function checkLiveRequests() {
    fetch('admin.php?action=check_live_requests')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                liveRequestsContent.innerHTML = data.html;

                // Only play sound and show notification if new requests and panel is closed
                if (data.latestId > lastRequestId) {
                    lastRequestId = data.latestId;
                    if (liveRequestsPanel.style.display !== 'block') {
                        requestCount++;
                        updateBadge();

                        // Play sound
                        notificationSound.play().catch(e => {
                            document.body.addEventListener('click', () => {
                                notificationSound.play();
                            }, { once: true });
                        });

                        // Show browser notification
                        showNativeNotification("MACINTERNAL Admin", "New pending request(s) need your attention.");
                    }
                }
            } else {
                liveRequestsContent.innerHTML = 'Error loading requests: ' + (data.error || 'Unknown error');
            }
        })
        .catch(err => {
            liveRequestsContent.innerHTML = 'Failed to fetch requests: ' + err.message;
        });
}

// Request notification permission on page load
if ("Notification" in window && Notification.permission !== "granted") {
    Notification.requestPermission();
}

// Show native notification
function showNativeNotification(title, message) {
    if ("Notification" in window && Notification.permission === "granted") {
        new Notification(title, { body: message, icon: "../assets/images/tl.png" });
    }
}
    

    // Check for new requests every 5 seconds

    setInterval(checkLiveRequests, 1000);

    

    // Initial check

    checkLiveRequests();

    // Request notification permission on page load
if ("Notification" in window && Notification.permission !== "granted") {
    Notification.requestPermission();
}

// Show native notification
function showNativeNotification(title, message) {
    if ("Notification" in window && Notification.permission === "granted") {
        new Notification(title, { body: message, icon: "../assets/images/tl.png" });
    }
}

// In checkLiveRequests, after playing sound for new requests, add:
if (data.latestId > lastRequestId) {
    lastRequestId = data.latestId;
    if (liveRequestsPanel.style.display !== 'block') {
        requestCount++;
        updateBadge();

        notificationSound.play().catch(e => {
            document.body.addEventListener('click', () => {
                notificationSound.play();
            }, { once: true });
        });

        // Show browser notification
        showNativeNotification("MACINTERNAL Admin", "New pending request(s) need your attention.");
    }
}

    </script>

</body>

</html>