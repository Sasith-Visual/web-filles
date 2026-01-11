<?php
// /user/receipt.php
require '../includes/config.php';
session_start();

// Enhanced security - require login with session validation
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


$user_id = (int) $_SESSION['user_id'];
$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Validate and sanitize input
$allowed_types = ['transaction', 'bill', 'bank', 'p2p'];
if (!in_array($type, $allowed_types) || $id <= 0) {
    http_response_code(400);
    echo "Invalid request.";
    exit();
}

// fetch data depending on type and enforce permissions
$record = null;
$label = '';
$invoice_no = strtoupper($type) . '-' . $id;

if ($type === 'transaction') {
    $stmt = $db->prepare("SELECT t.*, u.full_name, u.username FROM transactions t LEFT JOIN users u ON t.user_id = u.id WHERE t.id = ? AND t.user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $label = 'Reload Transaction';
} elseif ($type === 'bill') {
    $stmt = $db->prepare("SELECT b.*, u.full_name, u.username FROM bill_payments b LEFT JOIN users u ON b.user_id = u.id WHERE b.id = ? AND b.user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $label = 'Bill Payment';
} elseif ($type === 'bank') {
    $stmt = $db->prepare("SELECT bd.*, u.full_name, u.username FROM bank_deposits bd LEFT JOIN users u ON bd.user_id = u.id WHERE bd.id = ? AND bd.user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $label = 'Bank Deposit';
} elseif ($type === 'p2p') {
    // allow both sender and recipient to view (option 2)
    $stmt = $db->prepare("SELECT p.*, s.full_name AS sender_name, r.full_name AS recipient_name, s.username AS sender_username, r.username AS recipient_username
        FROM p2p_requests p
        LEFT JOIN users s ON p.sender_id = s.id
        LEFT JOIN users r ON p.recipient_id = r.id
        WHERE p.id = ? AND (p.sender_id = ? OR p.recipient_id = ?)");
    $stmt->bind_param("iii", $id, $user_id, $user_id);
    $label = 'P2P Transfer';
} else {
    http_response_code(400);
    echo "Invalid type.";
    exit();
}

$stmt->execute();
$res = $stmt->get_result();
$record = $res->fetch_assoc();
$stmt->close();

if (!$record) {
    http_response_code(403);
    echo "You are not authorized to view this receipt or it does not exist.";
    exit();
}

// Helper formatting
function h($v){ return htmlspecialchars((string)$v); }
$site_logo = '../assets/images/tl.png';
$site_name = 'MACINTERNAL';
$issued_to = h($record['full_name'] ?? ($record['sender_name'] ?? ''));
$username = h($record['username'] ?? ($record['sender_username'] ?? ''));
$date = date('Y-m-d H:i', strtotime($record['created_at'] ?? $record['created_at'] ?? time()));
$amount = isset($record['amount']) ? number_format($record['amount'], 2) : '0.00';
$status = h($record['status'] ?? '');
?>
<!doctype html>
<html lang="si">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt <?php echo h($invoice_no); ?></title>
<link rel="icon" href="<?php echo $site_logo; ?>">
<style>
  * {
    box-sizing: border-box;
    transition: all 0.3s ease;
  }
  
  body {
    font-family: "Helvetica Neue", Arial, Helvetica, sans-serif;
    color: #222;
    margin: 0;
    padding: 18px;
    background: #f4f6f8;
    animation: fadeInBody 0.6s ease-out;
  }
  
  @keyframes fadeInBody {
    from { opacity: 0; background: #fff; }
    to { opacity: 1; background: #f4f6f8; }
  }
  
  .paper {
    max-width: 900px;
    margin: 0 auto;
    background: #fff;
    padding: 32px;
    border-radius: 8px;
    box-shadow: 0 12px 40px rgba(11, 20, 32, 0.1);
    animation: slideUpPaper 0.5s ease-out;
    position: relative;
    overflow: hidden;
  }
  
  @keyframes slideUpPaper {
    from { 
      opacity: 0; 
      transform: translateY(30px) scale(0.98);
    }
    to { 
      opacity: 1; 
      transform: translateY(0) scale(1);
    }
  }
  
  .paper::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #187661, #22a582, #187661);
    animation: shimmer 2s ease-in-out infinite;
  }
  
  @keyframes shimmer {
    0%, 100% { background-position: -200% 0; }
    50% { background-position: 200% 0; }
  }
  
  .head {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 20px;
    animation: fadeInHead 0.7s ease-out 0.2s both;
  }
  
  @keyframes fadeInHead {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  .logo {
    width: 84px;
    height: 84px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #eee;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    animation: logoPulse 2s ease-in-out infinite;
  }
  
  @keyframes logoPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
  }
  
  .logo img {
    max-width: 100%;
    height: auto;
    display: block;
  }
  
  .company {
    font-weight: 700;
    color: #0b3b2e;
    font-size: 24px;
    letter-spacing: -0.5px;
  }
  
  .meta {
    margin-left: auto;
    text-align: right;
  }
  
  .meta .title {
    font-weight: 700;
    font-size: 18px;
    color: #187661;
  }
  
  .meta .sub {
    color: #666;
    font-size: 13px;
  }
  
  hr {
    border: 0;
    border-top: 1px solid #eef2f4;
    margin: 24px 0;
    animation: expandLine 0.8s ease-out 0.4s both;
  }
  
  @keyframes expandLine {
    from { width: 0%; margin-left: 50%; }
    to { width: 100%; margin-left: 0; }
  }
  
  .section {
    display: flex;
    gap: 20px;
    align-items: flex-start;
    animation: fadeInSection 0.6s ease-out 0.5s both;
  }
  
  @keyframes fadeInSection {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  .left, .right {
    flex: 1;
  }
  
  .table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    animation: fadeInTable 0.6s ease-out 0.6s both;
  }
  
  @keyframes fadeInTable {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  .table th, .table td {
    padding: 14px;
    border: 1px solid #eef2f4;
    text-align: left;
    transition: background-color 0.2s ease;
  }
  
  .table th {
    background: #f8fafb;
    font-weight: 600;
    color: #333;
  }
  
  .table tr:hover td {
    background: #f9fdfb;
  }
  
  .total {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
    gap: 12px;
    animation: fadeInTotal 0.6s ease-out 0.7s both;
  }
  
  @keyframes fadeInTotal {
    from { opacity: 0; transform: translateX(20px); }
    to { opacity: 1; transform: translateX(0); }
  }
  
  .label {
    color: #666;
    font-size: 14px;
  }
  
  .value {
    font-weight: 700;
    font-size: 18px;
    color: #187661;
  }
  
  .btns {
    margin-top: 28px;
    display: flex;
    gap: 12px;
    animation: fadeInButtons 0.6s ease-out 0.8s both;
  }
  
  @keyframes fadeInButtons {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  .btn {
    padding: 12px 20px;
    background: #187661;
    color: #fff;
    border-radius: 6px;
    text-decoration: none;
    display: inline-block;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(24, 118, 97, 0.2);
  }
  
  .btn:hover {
    background: #146353;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(24, 118, 97, 0.3);
  }
  
  .outline {
    background: #fff;
    border: 2px solid #187661;
    color: #187661;
    box-shadow: 0 2px 8px rgba(24, 118, 97, 0.1);
  }
  
  .outline:hover {
    background: #187661;
    color: #fff;
    transform: translateY(-2px);
  }
  
  .small {
    font-size: 13px;
    color: #666;
  }
  
  .status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  
  @media print {
    body {
      background: #fff;
      animation: none;
    }
    .btns {
      display: none;
    }
    .paper {
      box-shadow: none;
      border-radius: 0;
      padding: 0;
      animation: none;
    }
    .paper::before {
      display: none;
    }
  }
  
  @media (max-width: 768px) {
    .paper {
      padding: 20px;
    }
    .head {
      flex-direction: column;
      text-align: center;
      gap: 12px;
    }
    .meta {
      margin-left: 0;
      text-align: center;
    }
    .section {
      flex-direction: column;
      gap: 15px;
    }
    .btns {
      flex-direction: column;
    }
  }
</style>
</head>
<body>
  <div class="paper">
    <div class="head">
      <div class="logo"><img src="<?php echo $site_logo;?>" alt="logo"></div>
      <div>
        <div class="company"><?php echo $site_name; ?></div>
        <div class="small">Official Transaction Receipt</div>
      </div>
      <div class="meta">
        <div class="title">Invoice # <?php echo h($invoice_no); ?></div>
        <div class="sub">Date: <?php echo h($date); ?></div>
      </div>
    </div>

    <hr>

    <div class="section">
      <div class="left">
        <div class="small">Issued To</div>
        <div style="font-weight:700;font-size:16px;"><?php echo $issued_to; ?> (<?php echo $username; ?>)</div>
        <div class="small" style="margin-top:6px">User ID: <?php echo (int)($record['user_id'] ?? $record['sender_id'] ?? $user_id); ?></div>
      </div>

      <div class="right">
        <div class="small">Type</div>
        <div style="font-weight:700;font-size:16px;"><?php echo h($label); ?></div>
        <div style="height:8px"></div>
        <div class="small">Status</div>
        <div style="font-weight:700;">
          <span class="status-badge" style="background:<?php echo ($status==='approved'?'#d4edda':($status==='rejected'?'#f8d7da':'#fff3cd')); ?>;color:<?php echo ($status==='approved'?'#155724':($status==='rejected'?'#721c24':'#856404')); ?>">
            <?php echo h(ucfirst($status)); ?>
          </span>
        </div>
      </div>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>Description</th>
          <th style="width:180px">Details</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($type === 'transaction'): ?>
          <tr><td>Reload to mobile</td><td><?php echo h($record['mobile_number']); ?></td></tr>
          <tr><td>Receipt #</td><td><?php echo h($record['receipt_number'] ?? '-'); ?></td></tr>
          <tr><td>Receipt date</td><td><?php echo h($record['receipt_date'] ?? '-'); ?></td></tr>
        <?php elseif ($type === 'bill'): ?>
          <tr><td>Bill Type</td><td><?php echo h($record['bill_type'] ?? '-'); ?></td></tr>
          <tr><td>Account / Reference</td><td><?php echo h($record['account_number'] ?? '-'); ?></td></tr>
        <?php elseif ($type === 'bank'): ?>
          <tr><td>Bank</td><td><?php echo h($record['bank_name'] ?? '-'); ?></td></tr>
          <tr><td>Account</td><td><?php echo h($record['account_number'] ?? '-'); ?></td></tr>
          <tr><td>Updated at</td><td><?php echo h($record['updated_at'] ?? $record['created_at'] ?? '-'); ?></td></tr>
        <?php elseif ($type === 'p2p'): ?>
          <tr><td>Sender</td><td><?php echo h($record['sender_name'] ?? 'ID '.$record['sender_id']); ?></td></tr>
          <tr><td>Recipient</td><td><?php echo h($record['recipient_name'] ?? 'ID '.$record['recipient_id']); ?></td></tr>
          <tr><td>Reference</td><td><?php echo h($record['recipient_referral'] ?? '-'); ?></td></tr>
        <?php endif; ?>

        <tr style="background:#f8fafb;">
          <td><strong>Amount</strong></td>
          <td><strong><?php echo $amount; ?> LKR</strong></td>
        </tr>
      </tbody>
    </table>

    <div class="total">
      <div style="text-align:right">
        <div class="label">Total Amount</div>
        <div class="value"><?php echo $amount; ?> LKR</div>
      </div>
    </div>

    <div style="margin-top:28px;padding:16px;background:#f8fafb;border-radius:6px;" class="small">
      <strong>Note:</strong> This document is a system-generated receipt from <?php echo $site_name; ?>. For any questions, contact support.
    </div>

    <div class="btns">
      <a class="btn" href="javascript:void(0)" onclick="printReceipt()">Print / Save as PDF</a>
      <a class="btn outline" href="javascript:void(0)" onclick="goBack()">Back to Receipt Center</a>
    </div>
  </div>

  <script>
    // Enhanced print functionality
    function printReceipt() {
      const btn = event.target;
      btn.style.transform = 'scale(0.95)';
      btn.style.background = '#146353';
      
      setTimeout(() => {
        window.print();
        setTimeout(() => {
          btn.style.transform = '';
          btn.style.background = '';
        }, 300);
      }, 200);
    }
    
    // Secure back navigation
    function goBack() {
      const btn = event.target;
      btn.style.transform = 'scale(0.95)';
      
      // Add exit animation
      document.querySelector('.paper').style.opacity = '0';
      document.querySelector('.paper').style.transform = 'translateY(20px) scale(0.98)';
      
      setTimeout(() => {
        // Use secure redirect to receipt center
        window.location.href = 'receipt_center.php?type=<?php echo urlencode($type); ?>';
      }, 300);
    }
    
    // Handle browser back button
    window.addEventListener('popstate', function(event) {
      // Redirect to receipt center when back button is pressed
      window.location.href = 'receipt_center.php?type=<?php echo urlencode($type); ?>';
    });
    
    // Add a state to history to detect back button press
    history.pushState({ page: 'receipt', type: '<?php echo $type; ?>', id: <?php echo $id; ?> }, '', window.location.href);
    
    // Add page load completion animation
    window.addEventListener('load', function() {
      document.body.style.animation = 'fadeInBody 0.6s ease-out';
    });
  </script>
</body>
</html>