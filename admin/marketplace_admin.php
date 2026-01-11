<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $item_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $conn->query("UPDATE marketplace_items SET status = 'active' WHERE id = $item_id");
        
        // Get item info for notification
        $item_query = $conn->query("SELECT seller_id, title FROM marketplace_items WHERE id = $item_id");
        $item = $item_query->fetch_assoc();
        
        // Notify seller
      
        // Log admin activity
        $admin_id = $_SESSION['admin_id'];
        $action_type = 'marketplace_approve';
        $description = "Approved marketplace item #$item_id";
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        $conn->query("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) 
                     VALUES ($admin_id, 'admin', '$action_type', '$description', '$ip_address', '$user_agent')");
        
        header("Location: marketplace_admin.php?success=approved");
        exit();
        
    } elseif ($action === 'reject') {
        $conn->query("UPDATE marketplace_items SET status = 'rejected' WHERE id = $item_id");
        
        // Get item info for notification
        $item_query = $conn->query("SELECT seller_id, title FROM marketplace_items WHERE id = $item_id");
        $item = $item_query->fetch_assoc();
        
     
        // Log admin activity
        $admin_id = $_SESSION['admin_id'];
        $action_type = 'marketplace_reject';
        $description = "Rejected marketplace item #$item_id";
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        $conn->query("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) 
                     VALUES ($admin_id, 'admin', '$action_type', '$description', '$ip_address', '$user_agent')");
        
        header("Location: marketplace_admin.php?success=rejected");
        exit();
        
    } elseif ($action === 'delete') {
        $conn->query("DELETE FROM marketplace_items WHERE id = $item_id");
        
        // Log admin activity
        $admin_id = $_SESSION['admin_id'];
        $action_type = 'marketplace_delete';
        $description = "Deleted marketplace item #$item_id";
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        $conn->query("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) 
                     VALUES ($admin_id, 'admin', '$action_type', '$description', '$ip_address', '$user_agent')");
        
        header("Location: marketplace_admin.php?success=deleted");
        exit();
    }
}

// Get pending items
$pending_query = "SELECT mi.*, u.username, u.full_name 
                 FROM marketplace_items mi 
                 JOIN users u ON mi.seller_id = u.id 
                 WHERE mi.status = 'pending' 
                 ORDER BY mi.created_at DESC";
$pending_result = $conn->query($pending_query);

// Get all items with filters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$all_query = "SELECT mi.*, u.username, u.full_name 
             FROM marketplace_items mi 
             JOIN users u ON mi.seller_id = u.id 
             WHERE 1=1";

if ($status && $status !== 'all') {
    $all_query .= " AND mi.status = '$status'";
}

if ($search) {
    $all_query .= " AND (mi.title LIKE '%$search%' OR u.username LIKE '%$search%' OR u.full_name LIKE '%$search%')";
}

$all_query .= " ORDER BY mi.created_at DESC";
$all_result = $conn->query($all_query);

// Get stats
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM marketplace_items")->fetch_assoc()['count'],
    'pending' => $conn->query("SELECT COUNT(*) as count FROM marketplace_items WHERE status = 'pending'")->fetch_assoc()['count'],
    'active' => $conn->query("SELECT COUNT(*) as count FROM marketplace_items WHERE status = 'active'")->fetch_assoc()['count'],
    'sold' => $conn->query("SELECT COUNT(*) as count FROM marketplace_items WHERE status = 'sold'")->fetch_assoc()['count'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 15px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .card-header {
            background: var(--primary-color);
            color: white;
        }
        
        .nav-tabs .nav-link {
            color: #666;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--secondary-color);
            border-bottom: 3px solid var(--secondary-color);
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-active { background: #d4edda; color: #155724; }
        .status-sold { background: #e2e3e5; color: #383d41; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        
        .action-buttons .btn {
            padding: 3px 8px;
            font-size: 0.85rem;
            margin-right: 5px;
        }
        
        .item-image-sm {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .preview-modal-img {
            max-width: 100%;
            max-height: 400px;
            object-fit: contain;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary-color);">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin.php">
                <i class="fas fa-cogs"></i> Admin Panel
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="marketplace_admin.php"><i class="fas fa-store"></i> Marketplace</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transaction_history.php"><i class="fas fa-history"></i> Transactions</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_welfare_orders.php"><i class="fas fa-shopping-basket"></i> Welfare</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="admin-container">
        <!-- Success Messages -->
        <?php if(isset($_GET['success'])): ?>
            <?php 
            $messages = [
                'approved' => ['Item approved successfully!', 'success'],
                'rejected' => ['Item rejected successfully!', 'danger'],
                'deleted' => ['Item deleted successfully!', 'warning']
            ];
            $msg = $messages[$_GET['success']];
            ?>
            <div class="alert alert-<?php echo $msg[1]; ?> alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $msg[0]; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-warning"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending Approval</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-success"><?php echo $stats['active']; ?></div>
                <div class="stat-label">Active Listings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-info"><?php echo $stats['sold']; ?></div>
                <div class="stat-label">Sold Items</div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-store"></i> Marketplace Management</h5>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" id="adminTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending">
                            <i class="fas fa-clock"></i> Pending Approval 
                            <span class="badge bg-warning"><?php echo $stats['pending']; ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all">
                            <i class="fas fa-list"></i> All Listings
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content mt-4">
                    <!-- Pending Tab -->
                    <div class="tab-pane fade show active" id="pending">
                        <?php if($pending_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Image</th>
                                            <th>Title</th>
                                            <th>Seller</th>
                                            <th>Price</th>
                                            <th>Category</th>
                                            <th>Posted</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($item = $pending_result->fetch_assoc()): ?>
                                            <tr>
                                                <td>#<?php echo $item['id']; ?></td>
                                                <td>
                                                    <?php if($item['image']): ?>
                                                        <img src="../../system/services/shop/marketplace/uploads/marketplace/<?php echo $item['image']; ?>" 
                                                             class="item-image-sm" alt="Item Image"
                                                             data-bs-toggle="modal" data-bs-target="#imageModal<?php echo $item['id']; ?>"
                                                             style="cursor: pointer;">
                                                    <?php else: ?>
                                                        <div class="item-image-sm bg-light d-flex align-items-center justify-content-center">
                                                            <i class="fas fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                                                    <small class="text-muted"><?php echo substr(htmlspecialchars($item['description']), 0, 50); ?>...</small>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($item['full_name']); ?><br>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($item['username']); ?></small>
                                                </td>
                                                <td class="text-success fw-bold">
                                                    Rs <?php echo number_format($item['price'], 2); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['category']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                                                <td class="action-buttons">
                                                    <button class="btn btn-sm btn-success" 
                                                            onclick="approveItem(<?php echo $item['id']; ?>)">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="rejectItem(<?php echo $item['id']; ?>)">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#previewModal<?php echo $item['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </td>
                                            </tr>
                                            
                                            <!-- Preview Modal -->
                                            <div class="modal fade" id="previewModal<?php echo $item['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Preview: <?php echo htmlspecialchars($item['title']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <?php if($item['image']): ?>
                                                                        <img src="../system/services/shop/marketplace/uploads/marketplace/<?php echo $item['image']; ?>" 
                                                                             class="preview-modal-img mb-3">
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <h6>Item Details</h6>
                                                                    <p><strong>Price:</strong> Rs <?php echo number_format($item['price'], 2); ?></p>
                                                                    <p><strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?></p>
                                                                    <p><strong>Location:</strong> <?php echo htmlspecialchars($item['location']); ?></p>
                                                                    <p><strong>Contact:</strong> <?php echo htmlspecialchars($item['contact_phone']); ?></p>
                                                                    
                                                                    <h6 class="mt-4">Seller Info</h6>
                                                                    <p><?php echo htmlspecialchars($item['full_name']); ?> (@<?php echo htmlspecialchars($item['username']); ?>)</p>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mt-3">
                                                                <h6>Description</h6>
                                                                <div style="white-space: pre-line; background: #f8f9fa; padding: 15px; border-radius: 5px;">
                                                                    <?php echo htmlspecialchars($item['description']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <button class="btn btn-success" 
                                                                    onclick="approveItem(<?php echo $item['id']; ?>)">
                                                                <i class="fas fa-check"></i> Approve
                                                            </button>
                                                            <button class="btn btn-danger" 
                                                                    onclick="rejectItem(<?php echo $item['id']; ?>)">
                                                                <i class="fas fa-times"></i> Reject
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> No pending items for approval.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- All Listings Tab -->
                    <div class="tab-pane fade" id="all">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <form method="GET" action="">
                                    <div class="input-group">
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="Search by title, seller..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-4">
                                <form method="GET" action="" class="d-flex">
                                    <select name="status" class="form-select" onchange="this.form.submit()">
                                        <option value="all" <?php echo ($status === 'all' || !$status) ? 'selected' : ''; ?>>All Status</option>
                                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="sold" <?php echo $status === 'sold' ? 'selected' : ''; ?>>Sold</option>
                                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                    <?php if($search): ?>
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <?php endif; ?>
                                </form>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="marketplace_admin.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-sync"></i> Reset Filters
                                </a>
                            </div>
                        </div>
                        
                        <?php if($all_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Seller</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Posted</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($item = $all_result->fetch_assoc()): ?>
                                            <tr>
                                                <td>#<?php echo $item['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($item['category']); ?></small>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($item['full_name']); ?><br>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($item['username']); ?></small>
                                                </td>
                                                <td class="text-success fw-bold">
                                                    Rs <?php echo number_format($item['price'], 2); ?>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $item['status']; ?>">
                                                        <?php echo strtoupper($item['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                                                <td class="action-buttons">
                                                    <?php if($item['status'] === 'pending'): ?>
                                                        <button class="btn btn-sm btn-success" 
                                                                onclick="approveItem(<?php echo $item['id']; ?>)">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="rejectItem(<?php echo $item['id']; ?>)">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php elseif($item['status'] === 'active'): ?>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick="rejectItem(<?php echo $item['id']; ?>)">
                                                            <i class="fas fa-ban"></i> Deactivate
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="deleteItem(<?php echo $item['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <a href="../system/services/shop/marketplace/view.php?id=<?php echo $item['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" target="_blank">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No items found matching your criteria.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function approveItem(id) {
            if (confirm('Are you sure you want to approve this item?')) {
                window.location.href = 'marketplace_admin.php?action=approve&id=' + id;
            }
        }
        
        function rejectItem(id) {
            if (confirm('Are you sure you want to reject this item?')) {
                window.location.href = 'marketplace_admin.php?action=reject&id=' + id;
            }
        }
        
        function deleteItem(id) {
            if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                window.location.href = 'marketplace_admin.php?action=delete&id=' + id;
            }
        }
        
        // Initialize tabs
        const triggerTabList = document.querySelectorAll('#adminTab button')
        triggerTabList.forEach(triggerEl => {
            const tabTrigger = new bootstrap.Tab(triggerEl)
            triggerEl.addEventListener('click', event => {
                event.preventDefault()
                tabTrigger.show()
            })
        })
        
        // Auto-close alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert)
                bsAlert.close()
            })
        }, 5000)
    </script>
</body>
</html>

<?php
$conn->close();
?>