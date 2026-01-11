<?php
session_start();

// Set UTF-8 headers
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

require '../includes/config.php';

// Security Checks
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Form Resubmission Protection
if (!isset($_SESSION['form_tokens'])) {
    $_SESSION['form_tokens'] = [];
}

// Initialize messages
$error = '';
$success = '';

// Generate unique form tokens
$add_form_token = bin2hex(random_bytes(16));
$update_form_token = bin2hex(random_bytes(16));

// Add Item with Prepared Statement - UTF-8 Version
if (isset($_POST['add_item']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        // Check for form resubmission
        if (isset($_POST['form_token']) && in_array($_POST['form_token'], $_SESSION['form_tokens'])) {
            throw new Exception("This form has already been submitted. Please refresh the page.");
        }
        
        // Add form token to used tokens (expire after 1 hour)
        $_SESSION['form_tokens'][] = $_POST['form_token'];
        // Keep only last 50 tokens to prevent session bloat
        if (count($_SESSION['form_tokens']) > 50) {
            array_shift($_SESSION['form_tokens']);
        }
        
        // Validate and sanitize input
        $name = trim($_POST['item_name']);
        $store_price = floatval($_POST['store_price']);
        $mac_price = floatval($_POST['mac_price']);
        
        // Input validation
        if (empty($name)) {
            throw new Exception("Item name is required");
        }
        
        if (strlen($name) > 255) {
            throw new Exception("Item name is too long");
        }
        
        if ($store_price <= 0 || $mac_price <= 0) {
            throw new Exception("Prices must be positive values");
        }
        
        if ($store_price > 999999.99 || $mac_price > 999999.99) {
            throw new Exception("Prices are too high");
        }

        // Check for duplicate item names
        $check_stmt = $conn->prepare("SELECT id FROM welfare_items WHERE item_name = ?");
        $check_stmt->bind_param("s", $name);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            throw new Exception("Item with this name already exists");
        }
        $check_stmt->close();

        $stmt = $conn->prepare("INSERT INTO welfare_items (item_name, store_price, mac_price, status) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("sdd", $name, $store_price, $mac_price);
        
        if ($stmt->execute()) {
            $success = "Item added successfully!";
            // Redirect to prevent resubmission
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=item_added");
            exit();
        } else {
            throw new Exception("Database error: " . $stmt->error);
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Update Items with Prepared Statement - FIXED for new array structure
if (isset($_POST['update_price']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        // Check for form resubmission
        if (isset($_POST['form_token']) && in_array($_POST['form_token'], $_SESSION['form_tokens'])) {
            throw new Exception("This form has already been submitted. Please refresh the page.");
        }
        
        $_SESSION['form_tokens'][] = $_POST['form_token'];
        if (count($_SESSION['form_tokens']) > 50) {
            array_shift($_SESSION['form_tokens']);
        }
        
        $conn->begin_transaction();
        
        foreach ($_POST['store_price'] as $id => $store_price) {
            $id = intval($id);
            $store_price = floatval($store_price);
            $mac_price = floatval($_POST['mac_price'][$id]);
            $stock = intval($_POST['stock'][$id]);
            
            // Validate input ranges
            if ($store_price < 0 || $store_price > 999999.99) {
                throw new Exception("Invalid store price for item ID: $id");
            }
            
            if ($mac_price < 0 || $mac_price > 999999.99) {
                throw new Exception("Invalid MAC price for item ID: $id");
            }
            
            if ($stock < 0 || $stock > 999999) {
                throw new Exception("Invalid stock quantity for item ID: $id");
            }
            
            $stmt = $conn->prepare("UPDATE welfare_items SET store_price=?, mac_price=?, stock=? WHERE id=?");
            $stmt->bind_param("ddii", $store_price, $mac_price, $stock, $id);
            $stmt->execute();
        }
        
        $conn->commit();
        $success = "Prices and stock updated successfully!";
        // Redirect to prevent resubmission
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=prices_updated");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating items: " . $e->getMessage();
    }
}

// Toggle Status with Prepared Statement - FIXED
if (isset($_POST['toggle_shop']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        // Check for form resubmission
        if (isset($_POST['form_token']) && in_array($_POST['form_token'], $_SESSION['form_tokens'])) {
            throw new Exception("This action has already been processed. Please refresh the page.");
        }
        
        $_SESSION['form_tokens'][] = $_POST['form_token'];
        if (count($_SESSION['form_tokens']) > 50) {
            array_shift($_SESSION['form_tokens']);
        }
        
        $id = intval($_POST['item_id']);
        
        // Validate item exists
        $check_stmt = $conn->prepare("SELECT id, item_name, status FROM welfare_items WHERE id = ?");
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_stmt->store_result();
        $check_stmt->bind_result($item_id, $item_name, $current_status);
        $check_stmt->fetch();
        
        if ($check_stmt->num_rows === 0) {
            throw new Exception("Item not found");
        }
        $check_stmt->close();
        
        $new_status = $current_status ? 0 : 1;
        $status_text = $new_status ? 'enabled' : 'disabled';
        
        $stmt = $conn->prepare("UPDATE welfare_items SET status = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_status, $id);
        if ($stmt->execute()) {
            $success = "Item '{$item_name}' has been {$status_text}!";
            // Redirect to prevent resubmission
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=status_toggled&item=" . urlencode($item_name) . "&status=" . $status_text);
            exit();
        } else {
            throw new Exception("Failed to toggle status");
        }
    } catch (Exception $e) {
        $error = "Error toggling status: " . $e->getMessage();
    }
}

// Delete Item with Prepared Statement - FIXED
if (isset($_POST['delete_item']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        // Check for form resubmission
        if (isset($_POST['form_token']) && in_array($_POST['form_token'], $_SESSION['form_tokens'])) {
            throw new Exception("This action has already been processed. Please refresh the page.");
        }
        
        $_SESSION['form_tokens'][] = $_POST['form_token'];
        if (count($_SESSION['form_tokens']) > 50) {
            array_shift($_SESSION['form_tokens']);
        }
        
        $id = intval($_POST['item_id']);
        
        // Get item name for success message
        $check_stmt = $conn->prepare("SELECT item_name FROM welfare_items WHERE id = ?");
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_stmt->bind_result($item_name);
        $check_stmt->fetch();
        $check_stmt->close();
        
        // Check if item exists and has no active orders
        $check_stmt = $conn->prepare("
            SELECT wi.id 
            FROM welfare_items wi 
            LEFT JOIN welfare_order_items woi ON wi.id = woi.item_id 
            LEFT JOIN welfare_orders wo ON woi.order_id = wo.id AND wo.status = 'pending'
            WHERE wi.id = ? AND wo.id IS NOT NULL
        ");
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            throw new Exception("Cannot delete item '{$item_name}' because it has pending orders");
        }
        $check_stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM welfare_items WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Item '{$item_name}' has been deleted successfully!";
            // Redirect to prevent resubmission
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=item_deleted&item=" . urlencode($item_name));
            exit();
        } else {
            throw new Exception("Failed to delete item");
        }
    } catch (Exception $e) {
        $error = "Error deleting item: " . $e->getMessage();
    }
}

// Bulk Delete Items
if (isset($_POST['bulk_delete']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        if (!isset($_POST['selected_items']) || empty($_POST['selected_items'])) {
            throw new Exception("No items selected for deletion");
        }
        
        $selected_items = $_POST['selected_items'];
        $deleted_count = 0;
        $error_items = [];
        
        $conn->begin_transaction();
        
        foreach ($selected_items as $item_id) {
            $item_id = intval($item_id);
            
            // Check if item has pending orders
            $check_stmt = $conn->prepare("
                SELECT wi.id, wi.item_name
                FROM welfare_items wi 
                LEFT JOIN welfare_order_items woi ON wi.id = woi.item_id 
                LEFT JOIN welfare_orders wo ON woi.order_id = wo.id AND wo.status = 'pending'
                WHERE wi.id = ? AND wo.id IS NOT NULL
            ");
            $check_stmt->bind_param("i", $item_id);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if ($check_stmt->num_rows === 0) {
                // Safe to delete
                $stmt = $conn->prepare("DELETE FROM welfare_items WHERE id = ?");
                $stmt->bind_param("i", $item_id);
                if ($stmt->execute()) {
                    $deleted_count++;
                } else {
                    $error_items[] = $item_id;
                }
            } else {
                $error_items[] = $item_id;
            }
            $check_stmt->close();
        }
        
        $conn->commit();
        
        if ($deleted_count > 0) {
            $success = "Successfully deleted {$deleted_count} item(s)!";
            if (!empty($error_items)) {
                $success .= " " . count($error_items) . " item(s) could not be deleted due to pending orders.";
            }
        } else {
            throw new Exception("No items were deleted. All selected items have pending orders.");
        }
        
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=bulk_deleted&count=" . $deleted_count);
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error in bulk deletion: " . $e->getMessage();
    }
}

// Check for success redirect parameters and set messages
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'item_added':
            $success = "Item added successfully!";
            break;
        case 'prices_updated':
            $success = "Prices and stock updated successfully!";
            break;
        case 'status_toggled':
            $item_name = $_GET['item'] ?? '';
            $status = $_GET['status'] ?? '';
            $success = "Item '{$item_name}' has been {$status}!";
            break;
        case 'item_deleted':
            $item_name = $_GET['item'] ?? '';
            $success = "Item '{$item_name}' has been deleted successfully!";
            break;
        case 'bulk_deleted':
            $count = $_GET['count'] ?? 0;
            $success = "Successfully deleted {$count} item(s)!";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Welfare Items</title>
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
            padding-top: 20px;
        }
        
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .status-open {
            color: var(--success-color);
            background-color: rgba(28, 200, 138, 0.1);
        }
        
        .status-closed {
            color: var(--danger-color);
            background-color: rgba(231, 74, 59, 0.1);
        }
        
        .badge-status {
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
            font-weight: 600;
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
            animation: slideIn 0.5s forwards;
            min-width: 300px;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .nav-buttons {
            margin: 1px 0 40px 10px;
        }
        
        .profit-positive {
            color: var(--success-color);
            font-weight: bold;
        }
        
        .profit-negative {
            color: var(--danger-color);
            font-weight: bold;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(78, 115, 223, 0.05);
        }
        
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        
        .selected-row {
            background-color: rgba(78, 115, 223, 0.1) !important;
        }
        
        /* Custom Modal Styles */
        .custom-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .custom-modal.show {
            display: flex;
        }
        
        .custom-modal-content {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            max-width: 500px;
            width: 90%;
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .custom-modal-header {
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .custom-modal-body {
            padding: 20px;
        }
        
        .custom-modal-footer {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-custom {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-custom-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-custom-danger {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-custom-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .bulk-actions {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Navigation Buttons -->
    <div class="nav-buttons">
        <a href="admin.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Admin
        </a>
        <a href="admin_welfare_orders.php" class="btn btn-primary ms-2">
            <i class="fas fa-list"></i> View Orders
        </a>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <!-- Flash Messages -->
                <?php if ($error): ?>
                    <div class="flash-message alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="flash-message alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h1 class="h3 mb-0 text-gray-800">
                            <i class="fas fa-hand-holding-heart text-primary me-2"></i>
                            Welfare Items Management
                        </h1>
                        <span class="badge bg-primary">
                            <i class="fas fa-cube me-1"></i>
                            <?php 
                                $count_result = $conn->query("SELECT COUNT(*) as total FROM welfare_items");
                                $total_items = $count_result->fetch_assoc()['total'];
                                echo $total_items . " Items";
                            ?>
                        </span>
                    </div>
                    
                    <div class="card-body">
                        <!-- Add Item Form -->
                        <form method="POST" class="mb-4 p-3 border rounded bg-light">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="form_token" value="<?= $add_form_token ?>">
                            <h5 class="mb-3"><i class="fas fa-plus-circle"></i> Add New Item</h5>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="item_name" placeholder="Item Name" required 
                                        maxlength="255" pattern=".*\S+.*" title="Item name cannot be empty">
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" min="0.01" max="999999.99" class="form-control" 
                                        name="store_price" placeholder="Store Price" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" min="0.01" max="999999.99" class="form-control" 
                                        name="mac_price" placeholder="MAC Price" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" name="add_item" class="btn btn-success w-100">
                                        <i class="fas fa-plus"></i> Add Item
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Bulk Actions -->
                        <div class="bulk-actions">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <strong><i class="fas fa-tasks me-2"></i>Bulk Actions</strong>
                                    <small class="text-muted d-block">Select items to perform bulk operations</small>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-outline-primary btn-sm me-2" id="selectAllBtn">
                                        <i class="fas fa-check-square"></i> Select All
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm me-2" id="deselectAllBtn">
                                        <i class="fas fa-square"></i> Deselect All
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm" id="bulkDeleteBtn" disabled>
                                        <i class="fas fa-trash"></i> Delete Selected
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <form method="POST" id="mainForm">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="form_token" value="<?= $update_form_token ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th class="checkbox-cell">
                                                <input type="checkbox" id="selectAll">
                                            </th>
                                            <th>Item Name</th>
                                            <th>Store Price</th>
                                            <th>MAC Price</th>
                                            <th>Profit</th>
                                            <th>Stock</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $res = $conn->query("SELECT * FROM welfare_items ORDER BY item_name");
                                        while ($row = $res->fetch_assoc()):
                                            $profit = $row['store_price'] - $row['mac_price'];
                                            $profit_class = ($profit >= 0) ? 'profit-positive' : 'profit-negative';
                                            $status_class = $row['status'] ? 'status-open' : 'status-closed';
                                            $status_text = $row['status'] ? 'Open' : 'Closed';
                                            $status_icon = $row['status'] ? 'fa-check' : 'fa-times';
                                        ?>
                                        <tr data-item-id="<?= $row['id'] ?>">
                                            <td class="checkbox-cell">
                                                <input type="checkbox" class="item-checkbox" name="selected_items[]" value="<?= $row['id'] ?>">
                                            </td>
                                            <td><?= htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control" name="store_price[<?= $row['id'] ?>]" 
                                                    value="<?= htmlspecialchars($row['store_price']) ?>">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control" name="mac_price[<?= $row['id'] ?>]" 
                                                    value="<?= htmlspecialchars($row['mac_price']) ?>">
                                            </td>
                                            <td class="<?= $profit_class ?>">
                                                $<?= number_format($profit, 2) ?>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control" name="stock[<?= $row['id'] ?>]" 
                                                    value="<?= htmlspecialchars($row['stock']) ?>">
                                            </td>
                                            <td>
                                                <span class="badge badge-status <?= $status_class ?>">
                                                    <i class="fas <?= $status_icon ?> me-1"></i>
                                                    <?= $status_text ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <!-- Toggle Status Button -->
                                                <button type="button" class="btn btn-sm btn-warning action-btn me-1 toggle-btn" 
                                                        data-item-id="<?= $row['id'] ?>" 
                                                        data-item-name="<?= htmlspecialchars($row['item_name']) ?>"
                                                        data-current-status="<?= $row['status'] ?>"
                                                        title="Toggle Status">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                                
                                                <!-- Delete Button -->
                                                <button type="button" class="btn btn-sm btn-danger action-btn delete-btn" 
                                                        data-item-id="<?= $row['id'] ?>" 
                                                        data-item-name="<?= htmlspecialchars($row['item_name']) ?>"
                                                        title="Delete">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="selected-count text-muted">
                                    <span id="selectedCount">0</span> items selected
                                </div>
                                <button type="submit" name="update_price" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update All Prices & Stock
                                </button>
                            </div>
                        </form>

                        <!-- Bulk Delete Form (Hidden) -->
                        <form method="POST" id="bulkDeleteForm" style="display: none;">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="form_token" value="<?= bin2hex(random_bytes(16)) ?>">
                            <input type="hidden" name="bulk_delete" value="1">
                            <!-- Selected items will be added dynamically -->
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Confirm Modal -->
    <div class="custom-modal" id="confirmModal">
        <div class="custom-modal-content">
            <div class="custom-modal-header">
                <i class="fas fa-exclamation-triangle text-warning fa-2x"></i>
                <h5 class="modal-title" id="confirmModalTitle">Confirm Action</h5>
            </div>
            <div class="custom-modal-body">
                <p id="confirmModalMessage">Are you sure you want to perform this action?</p>
            </div>
            <div class="custom-modal-footer">
                <button type="button" class="btn-custom btn-custom-secondary" id="confirmModalCancel">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn-custom btn-custom-danger" id="confirmModalConfirm">
                    <i class="fas fa-check me-1"></i> Confirm
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        let currentAction = null;
        let currentData = null;

        // Custom Confirm Modal
        function showConfirmModal(title, message, confirmCallback) {
            $('#confirmModalTitle').text(title);
            $('#confirmModalMessage').html(message);
            $('#confirmModal').addClass('show');
            
            $('#confirmModalConfirm').off('click').on('click', function() {
                if (typeof confirmCallback === 'function') {
                    confirmCallback();
                }
                $('#confirmModal').removeClass('show');
            });
            
            $('#confirmModalCancel').off('click').on('click', function() {
                $('#confirmModal').removeClass('show');
            });
        }

        // Auto-close flash messages
        setTimeout(function() {
            $('.flash-message').fadeOut(500, function() {
                $(this).alert('close');
            });
        }, 5000);

        // Highlight row on input focus
        $('input').focus(function() {
            $(this).closest('tr').addClass('table-active');
        }).blur(function() {
            $(this).closest('tr').removeClass('table-active');
        });

        // Simple back button to admin.php
        $('.btn-secondary').on('click', function(e) {
            e.preventDefault();
            window.location.href = 'admin.php';
        });

        // Override browser back button
        history.pushState(null, null, location.href);
        window.onpopstate = function() {
            window.location.href = 'admin.php';
        };

        // Checkbox selection functionality
        $('#selectAll').change(function() {
            $('.item-checkbox').prop('checked', this.checked);
            updateSelection();
        });

        $('.item-checkbox').change(function() {
            if (!$('.item-checkbox').length === $('.item-checkbox:checked').length) {
                $('#selectAll').prop('checked', true);
            } else {
                $('#selectAll').prop('checked', false);
            }
            updateSelection();
        });

        function updateSelection() {
            const selectedCount = $('.item-checkbox:checked').length;
            $('#selectedCount').text(selectedCount);
            $('#bulkDeleteBtn').prop('disabled', selectedCount === 0);
            
            // Highlight selected rows
            $('tbody tr').removeClass('selected-row');
            $('.item-checkbox:checked').each(function() {
                $(this).closest('tr').addClass('selected-row');
            });
        }

        // Bulk selection buttons
        $('#selectAllBtn').click(function() {
            $('.item-checkbox').prop('checked', true);
            $('#selectAll').prop('checked', true);
            updateSelection();
        });

        $('#deselectAllBtn').click(function() {
            $('.item-checkbox').prop('checked', false);
            $('#selectAll').prop('checked', false);
            updateSelection();
        });

        // Toggle status with custom confirm
        $('.toggle-btn').click(function() {
            const itemId = $(this).data('item-id');
            const itemName = $(this).data('item-name');
            const currentStatus = $(this).data('current-status');
            const newStatus = currentStatus ? 0 : 1;
            const statusText = newStatus ? 'enable' : 'disable';
            
            showConfirmModal(
                'Toggle Item Status',
                `Are you sure you want to <strong>${statusText}</strong> the item "<strong>${itemName}</strong>"?`,
                function() {
                    // Create a form and submit it
                    const form = $('<form>').attr({
                        method: 'POST',
                        action: ''
                    }).append(
                        $('<input>').attr({type: 'hidden', name: 'csrf_token', value: '<?= $_SESSION['csrf_token'] ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'form_token', value: '<?= bin2hex(random_bytes(16)) ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'item_id', value: itemId}),
                        $('<input>').attr({type: 'hidden', name: 'toggle_shop', value: '1'})
                    );
                    
                    $('body').append(form);
                    form.submit();
                }
            );
        });

        // Delete item with custom confirm
        $('.delete-btn').click(function() {
            const itemId = $(this).data('item-id');
            const itemName = $(this).data('item-name');
            
            showConfirmModal(
                'Delete Item',
                `Are you sure you want to delete the item "<strong>${itemName}</strong>"?<br><small class="text-danger">This action cannot be undone!</small>`,
                function() {
                    // Create a form and submit it
                    const form = $('<form>').attr({
                        method: 'POST',
                        action: ''
                    }).append(
                        $('<input>').attr({type: 'hidden', name: 'csrf_token', value: '<?= $_SESSION['csrf_token'] ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'form_token', value: '<?= bin2hex(random_bytes(16)) ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'item_id', value: itemId}),
                        $('<input>').attr({type: 'hidden', name: 'delete_item', value: '1'})
                    );
                    
                    $('body').append(form);
                    form.submit();
                }
            );
        });

        // Bulk delete with custom confirm
        $('#bulkDeleteBtn').click(function() {
            const selectedItems = $('.item-checkbox:checked').map(function() {
                return $(this).val();
            }).get();
            
            if (selectedItems.length === 0) return;
            
            showConfirmModal(
                'Bulk Delete Items',
                `Are you sure you want to delete <strong>${selectedItems.length}</strong> selected item(s)?<br><small class="text-danger">This action cannot be undone!</small>`,
                function() {
                    // Add selected items to bulk delete form and submit
                    const form = $('#bulkDeleteForm');
                    form.empty();
                    
                    form.append(
                        $('<input>').attr({type: 'hidden', name: 'csrf_token', value: '<?= $_SESSION['csrf_token'] ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'form_token', value: '<?= bin2hex(random_bytes(16)) ?>'}),
                        $('<input>').attr({type: 'hidden', name: 'bulk_delete', value: '1'})
                    );
                    
                    selectedItems.forEach(function(itemId) {
                        form.append(
                            $('<input>').attr({type: 'hidden', name: 'selected_items[]', value: itemId})
                        );
                    });
                    
                    form.submit();
                }
            );
        });

        // Close modal when clicking outside
        $('#confirmModal').click(function(e) {
            if (e.target === this) {
                $(this).removeClass('show');
            }
        });

        // Close modal with Escape key
        $(document).keyup(function(e) {
            if (e.key === "Escape") {
                $('#confirmModal').removeClass('show');
            }
        });

        // Initialize selection count
        updateSelection();
    });
    </script>
</body>
</html>