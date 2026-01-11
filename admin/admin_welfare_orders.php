<?php
session_start();
require_once '../includes/config.php';


// --- Enhanced Security ---
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Approve Order with Notification ---
// --- Approve Order with Notification AND Profit Distribution ---
// --- Approve Order with Notification AND Profit Distribution ---
if (isset($_POST['approve_order']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $order_id = intval($_POST['order_id']);
    
    try {
        $conn->begin_transaction();
        
        // First, get order details including user_id and total
        $stmt_order = $conn->prepare("
            SELECT wo.user_id, wo.total, u.username 
            FROM welfare_orders wo
            JOIN users u ON wo.user_id = u.id
            WHERE wo.id = ?
        ");
        $stmt_order->bind_param("i", $order_id);
        $stmt_order->execute();
        $order_result = $stmt_order->get_result();
        $order = $order_result->fetch_assoc();
        
        if (!$order) {
            throw new Exception("Order not found!");
        }
        
        // Calculate total profit from all items
        $stmt_profit = $conn->prepare("
            SELECT SUM(profit * quantity) as total_profit 
            FROM welfare_order_items 
            WHERE order_id = ?
        ");
        $stmt_profit->bind_param("i", $order_id);
        $stmt_profit->execute();
        $profit_result = $stmt_profit->get_result();
        $profit_data = $profit_result->fetch_assoc();
        $total_profit = $profit_data['total_profit'] ?? 0;
        
        if ($total_profit <= 0) {
            throw new Exception("No profit found for this order!");
        }
        
        // Update order status
        $stmt = $conn->prepare("UPDATE welfare_orders SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        
        // DISTRIBUTE PROFIT
        
        // 1. Update customer's personal income (30%)
        $customer_personal = $total_profit * 0.30;
        $stmt = $conn->prepare("UPDATE users SET personal_income = personal_income + ? WHERE id = ?");
        $stmt->bind_param("di", $customer_personal, $order['user_id']);
        $stmt->execute();
        
        // 2. Get referrer and update group income (15%)
        $referrer_group = $total_profit * 0.15;
        $stmt_referrer = $conn->prepare("
            SELECT r.id as referrer_id 
            FROM users u 
            LEFT JOIN users r ON u.reference_number = r.referral_code 
            WHERE u.id = ?
        ");
        $stmt_referrer->bind_param("i", $order['user_id']);
        $stmt_referrer->execute();
        $referrer_result = $stmt_referrer->get_result();
        $referrer = $referrer_result->fetch_assoc();
        
        $has_referrer = false;
        $referrer_id_value = null;
        $referrer_income_value = 0;
        
        if ($referrer && !empty($referrer['referrer_id'])) {
            $has_referrer = true;
            $referrer_id_value = $referrer['referrer_id'];
            $referrer_income_value = $referrer_group;
            
            $stmt = $conn->prepare("UPDATE users SET group_income = group_income + ? WHERE id = ?");
            $stmt->bind_param("di", $referrer_group, $referrer_id_value);
            $stmt->execute();
        }
        
        // 3. Update family income for all users (20% divided by 700 shares)
        $family_income_total = $total_profit * 0.20;
        $family_income_per_share = $family_income_total / 700;
        $stmt = $conn->prepare("UPDATE users SET family_income = family_income + ? WHERE shares > 0");
        $stmt->bind_param("d", $family_income_per_share);
        $stmt->execute();
        
        // 4. Update company profit and share price (30% after expenses)
        $company_profit = $total_profit * 0.30;
        
        // Get daily expenses for deduction
        $stmt_expenses = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM daily_expenses WHERE expense_date = CURDATE()");
        $stmt_expenses->execute();
        $expenses_result = $stmt_expenses->get_result();
        $expenses_data = $expenses_result->fetch_assoc();
        $daily_expenses = $expenses_data['total_expenses'] ?? 0;
        
        $expense_reduction = $daily_expenses * 0.30;
        $company_profit_after_expenses = max(0, $company_profit - $expense_reduction);
        $share_price_increase = $company_profit_after_expenses / 700;
        
        // Update share price
        $stmt = $conn->prepare("UPDATE shares_price SET price = price + ?, updated_at = NOW() WHERE id = 1");
        $stmt->bind_param("d", $share_price_increase);
        $stmt->execute();
        
        // 5. Add to CSR fund (5%)
        $csr_contribution = $total_profit * 0.05;
        
        // Get current CSR balance
        $stmt_csr = $conn->prepare("SELECT COALESCE(balance, 0) as current_balance FROM csr_fund ORDER BY id DESC LIMIT 1");
        $stmt_csr->execute();
        $csr_result = $stmt_csr->get_result();
        $csr_data = $csr_result->fetch_assoc();
        $current_csr_balance = $csr_data ? $csr_data['current_balance'] : 0;
        $new_csr_balance = $current_csr_balance + $csr_contribution;
        
        // Insert CSR transaction
        $description = "Welfare Order #$order_id - User: " . $order['username'];
        $stmt_csr_insert = $conn->prepare("
            INSERT INTO csr_fund (transaction_id, amount, description, balance) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt_csr_insert->bind_param("idsd", $order_id, $csr_contribution, $description, $new_csr_balance);
        $stmt_csr_insert->execute();
        
        // 6. Record profit distribution
        $provider_type = 'welfare';
        $profit_percentage = 100.00;
        
        $stmt_profit_dist = $conn->prepare("
            INSERT INTO profit_distribution (
                transaction_id, user_id, amount, provider_type, profit_percentage, profit_amount,
                customer_personal_income, referrer_user_id, referrer_group_income,
                family_income_per_share, family_income_total, company_profit_before_expenses,
                company_profit_after_expenses, csr_contribution, daily_expenses_deducted, share_price_increase
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        // Bind parameters
        $stmt_profit_dist->bind_param("iisdiddidddddddd", 
            $order_id, 
            $order['user_id'], 
            $order['total'], 
            $provider_type,
            $profit_percentage,
            $total_profit,
            $customer_personal,
            $referrer_id_value,
            $referrer_income_value,
            $family_income_per_share,
            $family_income_total,
            $company_profit,
            $company_profit_after_expenses,
            $csr_contribution,
            $expense_reduction,
            $share_price_increase
        );
        $stmt_profit_dist->execute();
        
        // Get order items (for notification if needed)
        $stmt_items = $conn->prepare("
            SELECT welfare_order_items.*, welfare_items.item_name
            FROM welfare_order_items
            JOIN welfare_items ON welfare_order_items.item_id = welfare_items.id
            WHERE welfare_order_items.order_id = ?
            ORDER BY welfare_order_items.id
        ");
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $orderItems = $stmt_items->get_result();
        
        // Insert notification
        $message = "Your welfare order #$order_id has been approved and LKR " . number_format($customer_personal, 2) . " added to your personal income!";
        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $notif_stmt->bind_param("is", $order['user_id'], $message);
        $notif_stmt->execute();
        
        $conn->commit();
        
        $_SESSION['flash_message'] = [
            'type' => 'success', 
            'text' => 'Order approved successfully! Profit distributed: LKR ' . number_format($total_profit, 2)
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'Error: ' . $e->getMessage()];
        error_log("Welfare order approval error: " . $e->getMessage());
    }
    
    header("Location: admin_welfare_orders.php");
    exit();
}

// --- Reject Order with Notification and Balance Recovery ---
if (isset($_POST['reject_order']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $order_id = intval($_POST['order_id']);
    
    try {
        $conn->begin_transaction();
        
        // Get order details including user_id and total
        $stmt = $conn->prepare("SELECT user_id, total FROM welfare_orders WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        
        if (!$order) {
            throw new Exception("Order not found!");
        }
        
        // Restore stock for each item in the order
        $stmt_items = $conn->prepare("
            SELECT item_id, quantity 
            FROM welfare_order_items 
            WHERE order_id = ?
        ");
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $items_result = $stmt_items->get_result();
        
        while ($item = $items_result->fetch_assoc()) {
            $restore_stmt = $conn->prepare("
                UPDATE welfare_items 
                SET stock = stock + ? 
                WHERE id = ?
            ");
            $restore_stmt->bind_param("ii", $item['quantity'], $item['item_id']);
            $restore_stmt->execute();
        }
        
        // Restore user balance
        $balance_stmt = $conn->prepare("
            UPDATE users 
            SET balance = balance + ? 
            WHERE id = ?
        ");
        $balance_stmt->bind_param("di", $order['total'], $order['user_id']);
        $balance_stmt->execute();
        
        // Update order status to rejected
        $status_stmt = $conn->prepare("UPDATE welfare_orders SET status = 'rejected' WHERE id = ?");
        $status_stmt->bind_param("i", $order_id);
        $status_stmt->execute();
        
        // Insert notification
        $message = "Your order #$order_id has been rejected. Your balance of LKR " . number_format($order['total'], 2) . " has been restored.";
        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $notif_stmt->bind_param("is", $order['user_id'], $message);
        $notif_stmt->execute();
        
        $conn->commit();
        
        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Order rejected and user balance restored successfully!'];
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'Error: ' . $e->getMessage()];
    }
    
    header("Location: admin_welfare_orders.php");
    exit();
}

// --- Fetch all orders ---
$stmt = $conn->prepare("
    SELECT welfare_orders.*, users.username 
    FROM welfare_orders
    JOIN users ON welfare_orders.user_id = users.id
    ORDER BY welfare_orders.created_at DESC
");
$stmt->execute();
$orders = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Welfare Orders</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
            --info-color: #36b9cc;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', sans-serif;
        }
        
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .status-pending {
            color: var(--warning-color);
            background-color: rgba(246, 194, 62, 0.1);
        }
        
        .status-approved {
            color: var(--success-color);
            background-color: rgba(28, 200, 138, 0.1);
        }
        
        .status-rejected {
            color: var(--danger-color);
            background-color: rgba(231, 74, 59, 0.1);
        }
        
        .badge-status {
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
            font-weight: 600;
        }
        /* Add to existing CSS in admin_welfare_orders.php */
.quick-actions {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.quick-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    font-size: 14px;
}

.btn-group-vertical .btn {
    width: 32px;
    height: 32px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.receipt-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}
        
        .order-details {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out;
        }
        
        .order-details.show {
            max-height: 1000px;
            transition: max-height 0.5s ease-in;
        }
        
        .action-btn {
            transition: all 0.2s ease;
        }
        
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        .flash-message {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            animation: slideIn 0.5s forwards, fadeOut 0.5s forwards 3s;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .search-box {
            transition: width 0.4s ease;
        }
        
        .search-box:focus {
            width: 300px !important;
        }
        
        .back-btn {
            margin-top: 1px; 
            margin-bottom: 30px;
            margin-left: 1px;
            
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Back Button Added Here -->
        <a href="admin.php" class="btn btn-secondary back-btn">
            <i class="fas fa-arrow-left"></i> Back to Admin Panel
        </a>
        
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-hand-holding-heart text-primary me-2"></i>
                        Welfare Orders Management
                    </h1>
                    <div class="d-flex">
                        <input type="text" id="searchInput" class="form-control search-box me-2" placeholder="Search..." style="width: 200px;">
                        <button class="btn btn-primary" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="flash-message alert alert-<?= $_SESSION['flash_message']['type'] ?> alert-dismissible fade show" role="alert">
                <?= $_SESSION['flash_message']['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">All Orders</h6>
                <div>
                    <span class="badge bg-primary">Total: <?= $orders->num_rows ?></span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="ordersTable" width="100%" cellspacing="0">
                        <thead class="thead-light">
                            <tr>
                                <th>Order ID</th>
                                <th>User</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($o = $orders->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($o['id']) ?></td>
                                <td><?= htmlspecialchars($o['username']) ?></td>
                                <td>$<?= number_format($o['total'], 2) ?></td>
                                <td>
                                    <span class="badge badge-status status-<?= htmlspecialchars($o['status']) ?>">
                                        <?= ucfirst(htmlspecialchars($o['status'])) ?>
                                    </span>
                                </td>
                                <td><?= date('M j, Y g:i A', strtotime($o['created_at'])) ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button class="btn btn-info action-btn view-order-btn" data-order-id="<?= htmlspecialchars($o['id']) ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($o['status'] == 'approved'): ?>
                                                <a href="welfare_admin_receipt.php?order_id=<?= $o['id'] ?>" 
                                                class="btn btn-success action-btn" title="View Receipt">
                                                    <i class="fas fa-receipt"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                            </tr>
                            <tr class="order-details-row" id="order-details-<?= htmlspecialchars($o['id']) ?>" style="display: none;">
                                <td colspan="6" class="p-0">
                                    <div class="order-details p-3 bg-light">
                                        <h5 class="mb-3">Order #<?= htmlspecialchars($o['id']) ?> Details</h5>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Item</th>
                                                        <th>Quantity</th>
                                                        <th>Store Price</th>
                                                        <th>MAC Price</th>
                                                        <th>Profit</th>
                                                        <th>Item Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt_items = $conn->prepare("
                                                        SELECT welfare_order_items.*, welfare_items.item_name
                                                        FROM welfare_order_items
                                                        JOIN welfare_items ON welfare_order_items.item_id = welfare_items.id
                                                        WHERE welfare_order_items.order_id = ?
                                                    ");
                                                    $stmt_items->bind_param("i", $o['id']);
                                                    $stmt_items->execute();
                                                    $orderItems = $stmt_items->get_result();
                                                    
                                                    while ($item = $orderItems->fetch_assoc()):
                                                        $itemTotal = $item['mac_price'] * $item['quantity'];
                                                    ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($item['item_name']) ?></td>
                                                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                                                        <td>$<?= number_format($item['store_price'], 2) ?></td>
                                                        <td>$<?= number_format($item['mac_price'], 2) ?></td>
                                                        <td>$<?= number_format($item['profit'], 2) ?></td>
                                                        <td>$<?= number_format($itemTotal, 2) ?></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <?php if ($o['status'] == 'pending'): ?>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <?php if ($o['status'] == 'pending'): ?>
                                                <div>
                                                    <form method="POST" class="d-inline me-2">
                                                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['id']) ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                                        <button type="submit" name="approve_order" class="btn btn-success action-btn me-2">
                                                            <i class="fas fa-check-circle"></i> Approve
                                                        </button>
                                                        <button type="submit" name="reject_order" class="btn btn-danger action-btn">
                                                            <i class="fas fa-times-circle"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($o['status'] == 'approved'): ?>
                                                <div class="receipt-actions">
                                                    <a href="welfare_admin_receipt.php?order_id=<?= $o['id'] ?>" target="_blank" 
                                                    class="btn btn-info action-btn me-2">
                                                        <i class="fas fa-receipt"></i> View Receipt
                                                    </a>
                                                    <a href="welfare_admin_receipt.php?order_id=<?= $o['id'] ?>&download=1" 
                                                    class="btn btn-primary action-btn">
                                                        <i class="fas fa-download"></i> Download PDF
                                                    </a>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle order details
            $('.view-order-btn').click(function() {
                const orderId = $(this).data('order-id');
                const detailsRow = $('#order-details-' + orderId);
                const detailsContent = detailsRow.find('.order-details');
                
                // Close all other open details
                $('.order-details-row').not(detailsRow).hide();
                $('.order-details-row').not(detailsRow).find('.order-details').removeClass('show');
                
                // Toggle current details
                detailsRow.toggle();
                if (detailsRow.is(':visible')) {
                    detailsContent.addClass('show');
                    $(this).html('<i class="fas fa-eye-slash"></i> Hide');
                } else {
                    detailsContent.removeClass('show');
                    $(this).html('<i class="fas fa-eye"></i> View');
                }
            });
            
            // Search functionality
            $('#searchBtn').click(function() {
                filterOrders();
            });
            
            $('#searchInput').keyup(function(e) {
                if (e.key === 'Enter') {
                    filterOrders();
                }
            });
            
            function filterOrders() {
                const searchText = $('#searchInput').val().toLowerCase();
                $('#ordersTable tbody tr').each(function() {
                    const rowText = $(this).text().toLowerCase();
                    if (rowText.includes(searchText)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            }
            
            // Auto-close flash message
            setTimeout(function() {
                $('.flash-message').alert('close');
            }, 3500);
            
            // Smooth scroll to top
            $('html, body').animate({ scrollTop: 0 }, 'fast');
        });
    </script>
</body>
</html>