<?php
session_start();
require '../../../includes/config.php';
require '../../../includes/site_control.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Get order ID
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    die("Invalid order ID");
}

// Get order details
$stmt = $db->prepare("
    SELECT wo.*, u.username, u.full_name, u.email
    FROM welfare_orders wo
    JOIN users u ON wo.user_id = u.id
    WHERE wo.id = ? AND wo.user_id = ? AND wo.status = 'approved'
");
$user_id = $_SESSION['user_id'];
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    die("Order not found or not approved");
}

// Get order items
$items_stmt = $db->prepare("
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
?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>Receipt #<?= $order_id ?></title>
    <style>
        /* SIMPLE, CLEAN STYLES THAT WORK WITH HTML2CANVAS */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .receipt-wrapper {
            width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        /* HEADER */
        .header {
            text-align: center;
            border-bottom: 2px solid #187661;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            color: #187661;
            margin: 10px 0;
            font-size: 28px;
        }
        
        .header h2 {
            color: #666;
            margin: 5px 0;
            font-size: 18px;
        }
        
        /* ORDER INFO */
        .order-info {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .info-line {
            margin: 8px 0;
            display: flex;
        }
        
        .info-label {
            font-weight: bold;
            width: 150px;
        }
        
        /* ITEMS TABLE - FIXED FOR IMAGE CONVERSION */
        .items-container {
            margin: 25px 0;
            overflow-x: auto;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #ddd;
            font-size: 12px; /* SMALLER FONT FOR TABLE */
        }
        
        .items-table th {
            background: #187661;
            color: white;
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #156c5a;
        }
        
        .items-table td {
            padding: 8px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        
        /* COLUMN WIDTHS - CRITICAL FOR IMAGE CONVERSION */
        .col-no { width: 30px; text-align: center; }
        .col-item { width: 200px; }
        .col-qty { width: 60px; text-align: center; }
        .col-store { width: 100px; text-align: right; }
        .col-mac { width: 100px; text-align: right; }
        .col-save { width: 100px; text-align: right; }
        .col-total { width: 100px; text-align: right; font-weight: bold; }
        
        /* TOTALS */
        .totals {
            margin: 25px 0;
            padding: 20px;
            background: #e8f5e9;
            border-radius: 5px;
            border: 2px solid #187661;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px dashed #ccc;
        }
        
        .total-line:last-child {
            border-bottom: none;
        }
        
        .amount-paid {
            background: #187661;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 20px;
            font-weight: bold;
            text-align: center;
        }
        
        /* FOOTER */
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px dashed #187661;
            text-align: center;
            color: #666;
            font-size: 13px;
        }
        
        /* STAMP */
        .stamp {
            float: right;
            padding: 10px 15px;
            border: 2px solid #187661;
            border-radius: 5px;
            margin-top: 20px;
            background: white;
            text-align: center;
        }
        
        .stamp h3 {
            margin: 0;
            color: #187661;
        }
        
        /* ACTION BUTTONS (NOT INCLUDED IN RECEIPT) */
        .actions {
            margin-top: 30px;
            text-align: center;
            padding: 20px;
        }
        
        .btn {
            padding: 12px 25px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-print { background: #187661; color: white; }
        .btn-pdf { background: #dc3545; color: white; }
        .btn-img { background: #2196f3; color: white; }
        .btn-back { background: #6c757d; color: white; }
        
        /* HIDE BUTTONS WHEN PRINTING/EXPORTING */
        @media print {
            .actions { display: none; }
            .btn { display: none; }
        }
        
        /* FOR IMAGE CONVERSION - HIDE BUTTONS */
        .for-image .actions,
        .for-image .btn {
            display: none !important;
        }
    </style>
</head>
<body>
    <!-- RECEIPT CONTENT -->
    <div class="receipt-wrapper" id="receiptContent">
        <!-- Header -->
        <div class="header">
            <h1>MACINTERNAL WELFARE SHOP</h1>
            <h2>Official Receipt #<?= $order_id ?></h2>
            <p>Date: <?= date('d/m/Y H:i:s', strtotime($order['created_at'])) ?></p>
        </div>
        
        <!-- Customer Info -->
        <div class="order-info">
            <div class="info-line">
                <span class="info-label">Customer ID:</span>
                <span><?= htmlspecialchars($order['username']) ?></span>
            </div>
            <div class="info-line">
                <span class="info-label">Customer Name:</span>
                <span><?= htmlspecialchars($order['full_name'] ?: 'Not Provided') ?></span>
            </div>
            <div class="info-line">
                <span class="info-label">Email:</span>
                <span><?= htmlspecialchars($order['email'] ?: 'Not Provided') ?></span>
            </div>
        </div>
        
        <!-- Items Table -->
        <h3>Order Items:</h3>
        <div class="items-container">
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-no">#</th>
                        <th class="col-item">Item Description</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-store">Store Price</th>
                        <th class="col-mac">MAC Price</th>
                        <th class="col-save">You Save</th>
                        <th class="col-total">Item Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $row = 1; foreach ($order_items as $item): ?>
                    <?php 
                        $item_total = $item['mac_price'] * $item['quantity'];
                        $item_save = $item['profit'] * $item['quantity'];
                    ?>
                    <tr>
                        <td class="col-no"><?= $row ?></td>
                        <td class="col-item"><?= htmlspecialchars($item['item_name']) ?></td>
                        <td class="col-qty"><?= $item['quantity'] ?></td>
                        <td class="col-store">LKR <?= number_format($item['store_price'], 2) ?></td>
                        <td class="col-mac">LKR <?= number_format($item['mac_price'], 2) ?></td>
                        <td class="col-save">LKR <?= number_format($item['profit'], 2) ?></td>
                        <td class="col-total">LKR <?= number_format($item_total, 2) ?></td>
                    </tr>
                    <?php $row++; endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Totals -->
        <div class="totals">
            <h3 style="text-align: center; color: #187661; margin-top: 0;">Order Summary</h3>
            
            <div class="total-line">
                <span>Total Store Price:</span>
                <span style="font-weight: bold;">LKR <?= number_format($total_store_price, 2) ?></span>
            </div>
            
            <div class="total-line">
                <span>Total MAC Price:</span>
                <span style="font-weight: bold;">LKR <?= number_format($total_mac_price, 2) ?></span>
            </div>
            
            <div class="total-line" style="color: #2e7d32; font-weight: bold;">
                <span>Total Savings:</span>
                <span>LKR <?= number_format($total_profit, 2) ?></span>
            </div>
            
            <div class="amount-paid">
                AMOUNT PAID: LKR <?= number_format($order['total'], 2) ?>
            </div>
        </div>
        
        <!-- Stamp -->
        <div class="stamp">
            <h3>APPROVED</h3>
            <p>MACINTERNAL</p>
            <p><?= date('d/m/Y') ?></p>
        </div>
        <div style="clear: both;"></div>
        
        <!-- Footer -->
        <div class="footer">
            <p>Thank you for shopping with MACINTERNAL Welfare Shop!</p>
            <p>This is a computer generated receipt. No signature required.</p>
            <p>Generated on: <?= date('d/m/Y H:i:s') ?></p>
        </div>
    </div>
    
    <!-- ACTION BUTTONS (Separate from receipt) -->
    <div class="actions">
        <button onclick="window.print()" class="btn btn-print">🖨️ Print</button>
        <button onclick="downloadImage()" class="btn btn-img">🖼️ Image</button>
        <a href="welfare.php" class="btn btn-back">↩️ Back</a>
    </div>
    
    <!-- SCRIPTS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    
    <script>
        // Function to download as PDF
        function downloadPDF() {
            const element = document.getElementById('receiptContent');
            const btn = event.target;
            const originalText = btn.innerHTML;
            
            // Show loading
            btn.innerHTML = '⏳ Creating PDF...';
            btn.disabled = true;
            
            // PDF options
            const opt = {
                margin:       10,
                filename:     'MAC_Receipt_<?= $order_id ?>.pdf',
                image:        { type: 'jpeg', quality: 1 },
                html2canvas:  { 
                    scale: 2,
                    useCORS: true,
                    logging: false
                },
                jsPDF:        { 
                    unit: 'mm', 
                    format: 'a4', 
                    orientation: 'portrait'
                }
            };
            
            // Generate PDF
            html2pdf().set(opt).from(element).save()
                .then(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                })
                .catch(err => {
                    console.error(err);
                    alert('Error creating PDF');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }
        
        // Function to download as Image
        function downloadImage() {
            const element = document.getElementById('receiptContent');
            const btn = event.target;
            const originalText = btn.innerHTML;
            
            // Show loading
            btn.innerHTML = '⏳ Creating Image...';
            btn.disabled = true;
            
            // Create canvas from element
            html2canvas(element, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false
            })
            .then(canvas => {
                // Ask for format
                const usePNG = confirm('Choose format:\n\nOK = PNG (Better Quality)\nCancel = JPEG (Smaller File)');
                
                // Create download link
                const link = document.createElement('a');
                const timestamp = '<?= date('Ymd_His') ?>';
                
                if (usePNG) {
                    link.download = `Receipt_<?= $order_id ?>_${timestamp}.png`;
                    link.href = canvas.toDataURL('image/png');
                } else {
                    link.download = `Receipt_<?= $order_id ?>_${timestamp}.jpg`;
                    link.href = canvas.toDataURL('image/jpeg', 0.9);
                }
                
                // Download
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Restore button
                btn.innerHTML = originalText;
                btn.disabled = false;
            })
            .catch(err => {
                console.error(err);
                alert('Error creating image');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }
        
        // Auto scroll to top
        window.onload = function() {
            window.scrollTo(0, 0);
        };
    </script>
</body>
</html>