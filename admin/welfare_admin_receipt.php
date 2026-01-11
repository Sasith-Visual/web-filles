<?php
session_start();
require_once '../includes/config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// Get order ID
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$download = isset($_GET['download']) ? true : false;

if ($order_id <= 0) {
    die("Invalid order ID");
}

// Get order details
$stmt = $conn->prepare("
    SELECT wo.*, u.username, u.full_name, u.email
    FROM welfare_orders wo
    JOIN users u ON wo.user_id = u.id
    WHERE wo.id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    die("Order not found");
}

// Get order items
$items_stmt = $conn->prepare("
    SELECT woi.*, wi.item_name
    FROM welfare_order_items woi
    JOIN welfare_items wi ON woi.item_id = wi.id
    WHERE woi.order_id = ?
    ORDER BY wi.item_name
");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$total_store_price = 0;
$total_mac_price = 0;
$total_profit = 0;

foreach ($order_items as $item) {
    $total_store_price += $item['store_price'] * $item['quantity'];
    $total_mac_price += $item['mac_price'] * $item['quantity'];
    $total_profit += $item['profit'] * $item['quantity'];
}

// Generate security code
$security_code = substr(md5($order_id . 'MACINTERNAL' . date('Ymd')), 0, 12);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Welfare Receipt #<?= $order_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --dark-color: #2c3e50;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
        }
        
        .receipt-container {
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            overflow: hidden;
            position: relative;
        }
        
        /* === MULTI-LAYER WATERMARKS - DIFFICULT TO EDIT === */
        
        /* Layer 1: Semi-transparent diagonal watermark */
        .watermark-layer-1 {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 100px,
                rgba(24, 118, 97, 0.03) 100px,
                rgba(24, 118, 97, 0.03) 200px
            );
            pointer-events: none;
            z-index: 1;
        }
        
        /* Layer 2: Diagonal text watermark */
        .watermark-layer-2 {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: repeating-linear-gradient(
                135deg,
                transparent,
                transparent 200px,
                rgba(231, 76, 60, 0.02) 200px,
                rgba(231, 76, 60, 0.02) 400px
            );
            pointer-events: none;
            z-index: 1;
        }
        
        /* Layer 3: MACINTERNAL text all over */
        .watermark-text {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 2;
        }
        
        .watermark-text span {
            position: absolute;
            font-size: 40px;
            color: rgba(24, 118, 97, 0.1);
            font-weight: bold;
            opacity: 0.7;
            transform: rotate(-45deg);
            white-space: nowrap;
            user-select: none;
        }
        
        /* Multiple watermark text positions */
        .watermark-1 { top: 30%; left: -100px; }
        .watermark-2 { top: 50%; left: -50px; }
        .watermark-3 { top: 70%; left: -150px; }
        .watermark-4 { top: 10%; right: -100px; transform: rotate(45deg); }
        .watermark-5 { top: 40%; right: -150px; transform: rotate(45deg); }
        
        /* Layer 4: Security pattern overlay */
        .security-pattern {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(255, 0, 0, 0.02) 1px, transparent 1px),
                radial-gradient(circle at 90% 80%, rgba(0, 0, 255, 0.02) 1px, transparent 1px);
            background-size: 50px 50px;
            pointer-events: none;
            z-index: 1;
        }
        
        /* Layer 5: Micro text security border */
        .security-border {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border: 15px solid transparent;
            background: repeating-linear-gradient(
                0deg,
                transparent,
                transparent 2px,
                rgba(0,0,0,0.02) 2px,
                rgba(0,0,0,0.02) 4px
            );
            background-clip: padding-box;
            pointer-events: none;
            z-index: 3;
        }
        
        /* Hidden security text (visible only when printed/exported) */
        .hidden-security {
            position: absolute;
            color: rgba(0,0,0,0.05);
            font-size: 6px;
            pointer-events: none;
            user-select: none;
        }
        
        .security-1 { top: 5px; left: 5px; }
        .security-2 { top: 5px; right: 5px; }
        .security-3 { bottom: 5px; left: 5px; }
        .security-4 { bottom: 5px; right: 5px; }
        
        /* === RECEIPT CONTENT === */
        .receipt-content {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.95);
        }
        
        .receipt-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #156c5a 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
            z-index: 11;
        }
        
        .receipt-header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .receipt-header h2 {
            margin: 10px 0 0 0;
            font-size: 1.5rem;
            font-weight: 400;
            opacity: 0.9;
        }
        
        .security-code {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.3);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-family: monospace;
        }
        
        .receipt-content-inner {
            padding: 30px;
            position: relative;
            z-index: 11;
        }
        
        .customer-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary-color);
            position: relative;
            z-index: 12;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item strong {
            display: block;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .table-responsive {
            margin: 30px 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: relative;
            z-index: 12;
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 15px;
            position: sticky;
            top: 0;
            z-index: 13;
        }
        
        .table td {
            padding: 12px 15px;
            vertical-align: middle;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .summary-box {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-radius: 10px;
            padding: 25px;
            margin: 30px 0;
            border: 2px solid var(--secondary-color);
            position: relative;
            z-index: 12;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #ccc;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .total-amount {
            background: var(--primary-color);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            font-size: 1.8rem;
            font-weight: bold;
            margin: 20px 0;
            position: relative;
            z-index: 12;
        }
        
        .admin-notes {
            background: #fff8e1;
            border-radius: 8px;
            padding: 20px;
            margin: 30px 0;
            border-left: 4px solid #ffb300;
            position: relative;
            z-index: 12;
        }
        
        .stamp {
            float: right;
            padding: 20px;
            border: 3px solid var(--primary-color);
            border-radius: 10px;
            text-align: center;
            margin: 20px;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
            z-index: 12;
        }
        
        .stamp h4 {
            margin: 0;
            color: var(--primary-color);
            font-size: 24px;
        }
        
        .verification-badge {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--primary-color);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 12px;
            z-index: 1000;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            position: relative;
            z-index: 100;
        }
        
        .btn-lg {
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
        }
        
        @media print {
            .action-buttons, .no-print, .verification-badge {
                display: none !important;
            }
            
            body {
                background: white;
                margin: 0;
                padding: 0;
            }
            
            .receipt-container {
                box-shadow: none;
                margin: 0;
                width: 100%;
            }
            
            /* Make watermarks more visible when printed */
            .watermark-text span {
                opacity: 0.15;
            }
            
            .hidden-security {
                opacity: 0.1;
            }
        }
        
        /* Make watermarks more prominent on screen */
        @media screen {
            .watermark-text span {
                opacity: 0.3;
            }
        }
    </style>
</head>
<body>
    <!-- Verification Badge -->
    <div class="verification-badge no-print">
        <i class="fas fa-shield-alt me-2"></i>
        Secured Document - <?= $security_code ?>
    </div>
    
    <div class="receipt-container">
        <!-- === MULTI-LAYER WATERMARKS === -->
        <div class="watermark-layer-1"></div>
        <div class="watermark-layer-2"></div>
        <div class="watermark-text">
            <span class="watermark-1">MACINTERNAL SECURE</span>
            <span class="watermark-2">MACINTERNAL VERIFIED</span>
            <span class="watermark-3">MACINTERNAL ORIGINAL</span>
            <span class="watermark-4">MACINTERNAL COPYRIGHT</span>
            <span class="watermark-5">MACINTERNAL GENUINE</span>
        </div>
        <div class="security-pattern"></div>
        <div class="security-border"></div>
        
        <!-- Hidden security microtext -->
        <div class="hidden-security security-1">SEC<?= substr($security_code, 0, 4) ?>-<?= date('Ymd') ?></div>
        <div class="hidden-security security-2">ID:<?= $order_id ?>-<?= substr($security_code, 4, 4) ?></div>
        <div class="hidden-security security-3">VER:<?= substr($security_code, 8, 4) ?>-MAC</div>
        <div class="hidden-security security-4">GEN:<?= date('His') ?>-INTERNAL</div>
        
        <!-- Receipt Content -->
        <div class="receipt-content">
            <!-- Header -->
            <div class="receipt-header">
                <div class="security-code">
                    SEC-<?= $security_code ?>
                </div>
                <h1><i class="fas fa-store-alt me-3"></i>MACINTERNAL WELFARE SHOP</h1>
                <h2>ADMIN RECEIPT - ORDER #<?= $order_id ?></h2>
                <p style="opacity: 0.8; font-size: 14px; margin-top: 10px;">
                    <i class="fas fa-lock me-1"></i>
                </p>
            </div>
            
            <div class="receipt-content-inner">
                <!-- Order Status -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <span class="badge bg-<?= $order['status'] == 'approved' ? 'success' : 'warning' ?> mb-2">
                            Status: <?= strtoupper($order['status']) ?>
                        </span>
                        <span class="ms-3 text-muted">
                            <i class="far fa-calendar me-1"></i>
                            <?= date('F j, Y, g:i a', strtotime($order['created_at'])) ?>
                        </span>
                    </div>
                    <div class="stamp">
                        <h4>APPROVED</h4>
                        <p class="mb-0">Admin Verified</p>
                        <small><?= date('d/m/Y') ?></small>
                    </div>
                </div>
                
                <!-- Customer Information -->
                <div class="customer-info">
                    <h4 class="mb-3"><i class="fas fa-user-circle me-2"></i>Customer Information</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Customer ID</strong>
                            <?= htmlspecialchars($order['username']) ?>
                        </div>
                        <div class="info-item">
                            <strong>Full Name</strong>
                            <?= htmlspecialchars($order['full_name'] ?: 'Not Provided') ?>
                        </div>
                        <div class="info-item">
                            <strong>Email Address</strong>
                            <?= htmlspecialchars($order['email']) ?>
                        </div>
                        <div class="info-item">
                            <strong>Order Reference</strong>
                            WELF-ADMIN-<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?>
                        </div>
                    </div>
                </div>
                
                <!-- Order Items -->
                <h4 class="mb-3"><i class="fas fa-shopping-cart me-2"></i>Order Items</h4>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item Description</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Store Price</th>
                                <th class="text-end">MAC Price</th>
                                <th class="text-end">Profit/Item</th>
                                <th class="text-end">Item Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $row = 1; foreach ($order_items as $item): ?>
                            <?php 
                                $item_total = $item['mac_price'] * $item['quantity'];
                                $item_profit = $item['profit'] * $item['quantity'];
                            ?>
                            <tr>
                                <td><?= $row ?></td>
                                <td><?= htmlspecialchars($item['item_name']) ?></td>
                                <td class="text-center"><?= $item['quantity'] ?></td>
                                <td class="text-end">LKR <?= number_format($item['store_price'], 2) ?></td>
                                <td class="text-end text-primary fw-bold">
                                    LKR <?= number_format($item['mac_price'], 2) ?>
                                </td>
                                <td class="text-end text-success fw-bold">
                                    LKR <?= number_format($item['profit'], 2) ?>
                                </td>
                                <td class="text-end fw-bold">
                                    LKR <?= number_format($item_total, 2) ?>
                                </td>
                            </tr>
                            <?php $row++; endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Order Summary -->
                <div class="summary-box">
                    <h4 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Order Summary</h4>
                    
                    <div class="summary-item">
                        <span>Total Store Price:</span>
                        <span class="fw-bold">LKR <?= number_format($total_store_price, 2) ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span>Total MAC Price:</span>
                        <span class="fw-bold">LKR <?= number_format($total_mac_price, 2) ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span>Total Profit (Customer Savings):</span>
                        <span class="fw-bold text-success">
                            LKR <?= number_format($total_profit, 2) ?>
                        </span>
                    </div>
                    
                    <div class="total-amount mt-4">
                        <div>AMOUNT PAID BY CUSTOMER</div>
                        <div class="display-4">LKR <?= number_format($order['total'], 2) ?></div>
                    </div>
                </div>
                
                <!-- Security Notes -->
                <div class="admin-notes">
                    <h5><i class="fas fa-shield-alt me-2"></i>Security Information</h5>
                    <p class="mb-0">
                        
                        • Security Code: <code><?= $security_code ?></code><br>
                        • Document ID: WELF-ADMIN-<?= $order_id ?>-<?= date('Ymd') ?><br>
                        • Generated by MACINTERNAL Admin System on: <?= date('F j, Y \a\t g:i a') ?>
                    </p>
                </div>
                
                <!-- Footer -->
                <div class="text-center text-muted mt-5">
                    <p class="mb-1">
                        <i class="fas fa-shield-alt me-1"></i>
                        MACINTERNAL Welfare Shop - Secured Admin Receipt
                    </p>
                    <p class="small">
                        Receipt ID: WELF-ADMIN-<?= $order_id ?> | 
                        Security Code: <?= $security_code ?> |
                        Generated: <?= date('Y-m-d H:i:s') ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="action-buttons no-print">
        <button onclick="window.print()" class="btn btn-lg btn-primary">
            <i class="fas fa-print me-2"></i>Print Receipt
        </button>
        <button onclick="downloadAsImage()" class="btn btn-lg btn-success">
            <i class="fas fa-download me-2"></i>Download Image
        </button>
        <a href="admin_welfare_orders.php" class="btn btn-lg btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Orders
        </a>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    
    <script>
        // Download as Image with watermarks
        function downloadAsImage() {
            const element = document.querySelector('.receipt-container');
            const btn = event.target;
            const originalText = btn.innerHTML;
            
            // Show loading
            btn.innerHTML = '⏳ Creating Secure Image...';
            btn.disabled = true;
            
            // Enhance watermarks for image export
            const watermarks = document.querySelectorAll('.watermark-text span');
            watermarks.forEach(wm => wm.style.opacity = '0.2');
            
            html2canvas(element, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false,
                allowTaint: true,
                removeContainer: true
            })
            .then(canvas => {
                // Restore original opacity
                watermarks.forEach(wm => wm.style.opacity = '0.3');
                
                // Ask for format
                const usePNG = confirm('Download as:\n\nOK = PNG (Higher Quality)\nCancel = JPEG (Smaller File)');
                const format = usePNG ? 'png' : 'jpeg';
                const quality = usePNG ? 1.0 : 0.9;
                
                // Create download link
                const link = document.createElement('a');
                const timestamp = '<?= date('Ymd_His') ?>';
                const securityCode = '<?= $security_code ?>';
                
                link.download = `MACINTERNAL_Receipt_${<?= $order_id ?>}_${securityCode}_${timestamp}.${format}`;
                link.href = canvas.toDataURL(`image/${format}`, quality);
                
                // Trigger download
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Restore button
                btn.innerHTML = originalText;
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Image generation error:', error);
                alert('Error creating secure image. Please try printing instead.');
                watermarks.forEach(wm => wm.style.opacity = '0.3');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }
        
        // Auto-focus for accessibility
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.btn-primary').focus();
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+P for print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            // Ctrl+S for save image
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                downloadAsImage();
            }
        });
        
        // Add security warning
        window.onbeforeprint = function() {
            console.log('SECURITY: Printing secured MACINTERNAL document');
        };
    </script>
</body>
</html>