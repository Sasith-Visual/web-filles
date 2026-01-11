<?php
// p2p_history_sent.php
require_once __DIR__.'/../includes/config.php';
session_start();

// පරිශීලකයා ලොග් වී ඇත්දැයි පරීක්ෂා කරන්න
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$q = $db->prepare("SELECT p.*, u.full_name as recipient_name FROM p2p_requests p LEFT JOIN users u ON u.id=p.recipient_id WHERE sender_id = ? ORDER BY created_at DESC");
$q->bind_param('i', $uid); 
$q->execute(); 
$res = $q->get_result();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>P2P යැවූ ඉතිහාසය - MACINTERNAL</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            animation: slideDown 0.6s ease-out;
        }

        .back-btn {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }

        .back-btn:active {
            transform: translateY(0);
        }

        .page-title {
            color: white;
            font-size: 2.5em;
            font-weight: 700;
            text-align: center;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .history-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            animation: fadeInUp 0.8s ease-out;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
        }

        .history-table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 16px;
        }

        .history-table td {
            padding: 16px 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .history-table tr {
            transition: all 0.3s ease;
        }

        .history-table tr:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }

        .history-table tr:last-child td {
            border-bottom: none;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            animation: pulse 2s infinite;
        }

        .status-approved {
            background: #d1edff;
            color: #0c5460;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .amount {
            font-weight: 700;
            font-size: 16px;
            color: #2c3e50;
        }

        .recipient-name {
            color: #34495e;
            font-weight: 600;
        }

        .date {
            color: #7f8c8d;
            font-size: 14px;
        }

        .no-history {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
            font-size: 18px;
        }

        .no-history i {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
            color: #bdc3c7;
        }

        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(255, 193, 7, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .page-title {
                font-size: 2em;
            }

            .history-card {
                padding: 20px;
            }

            .history-table th,
            .history-table td {
                padding: 12px 8px;
                font-size: 14px;
            }

            .back-btn {
                padding: 10px 20px;
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .page-title {
                font-size: 1.8em;
            }

            .history-table {
                font-size: 12px;
            }

            .status {
                font-size: 10px;
                padding: 4px 8px;
            }
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Row animations */
        .table-row {
            animation: slideInRight 0.5s ease-out;
        }

        .table-row:nth-child(even) {
            animation-delay: 0.1s;
        }

        .table-row:nth-child(odd) {
            animation-delay: 0.2s;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="services/p2p.php" class="back-btn">
                <span>←</span> P2P වෙත ආපසු
            </a>
            <h1 class="page-title">P2P යැවූ ඉතිහාසය</h1>
            <div style="width: 100px;"></div> <!-- Spacer for alignment -->
        </div>

        <div class="history-card">
            <?php if ($res->num_rows > 0): ?>
                <div class="table-container">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>ලබන්නා</th>
                                <th>මුදල</th>
                                <th>දිනය</th>
                                <th>තත්වය</th>
                                <th>යොමු කේතය</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $res->fetch_assoc()): ?>
                                <tr class="table-row">
                                    <td>
                                        <div class="recipient-name">
                                            <?php echo htmlspecialchars($row['recipient_name'] ?? 'N/A'); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d;">
                                            යො.: <?php echo htmlspecialchars($row['recipient_referral']); ?>
                                        </div>
                                    </td>
                                    <td class="amount">
                                        රු. <?php echo number_format($row['amount'], 2); ?>
                                    </td>
                                    <td class="date">
                                        <?php echo date('M j, Y g:i A', strtotime($row['created_at'])); ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($row['status']) {
                                            case 'pending':
                                                $status_class = 'status-pending';
                                                break;
                                            case 'approved':
                                                $status_class = 'status-approved';
                                                break;
                                            case 'rejected':
                                                $status_class = 'status-rejected';
                                                break;
                                        }
                                        ?>
                                        <span class="status <?php echo $status_class; ?>">
                                            <?php 
                                            $sinhala_status = [
                                                'pending' => 'සම්පූර්ණ වෙමින්',
                                                'approved' => 'අනුමතයි',
                                                'rejected' => 'ප්‍රතික්ෂේපිත'
                                            ];
                                            echo $sinhala_status[$row['status']] ?? ucfirst($row['status']);
                                            ?>
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; font-size: 12px; color: #7f8c8d;">
                                        #<?php echo $row['id']; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-history">
                    <i>📤</i>
                    <h3>P2P ගනුදෙනු කිසිවක් හමු නොවිණි</h3>
                    <p>ඔබතුමා තවම P2P ගනුදෙනු කිසිවක් යවා නොමැත.</p>
                    <a href="services/p2p.php" class="back-btn" style="margin-top: 20px;">
                        පළමු P2P ගනුදෙනුව යවන්න
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // අන්තර්ක්‍රියාකාරී අනිමේෂණ එකතු කරන්න
        document.addEventListener('DOMContentLoaded', function() {
            // අනිමේෂණ පේළිවලට hover බලපෑම් එකතු කරන්න
            const tableRows = document.querySelectorAll('.history-table tr');
            
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // පිටුව පූරණය වන විට loading අනිමේෂණය එකතු කරන්න
            const tableBody = document.querySelector('.history-table tbody');
            if (tableBody) {
                tableBody.style.opacity = '0';
                setTimeout(() => {
                    tableBody.style.transition = 'opacity 0.5s ease';
                    tableBody.style.opacity = '1';
                }, 300);
            }

            // ආපසු බොත්තමට ක්ලික් අනිමේෂණය එකතු කරන්න
            const backBtn = document.querySelector('.back-btn');
            if (backBtn) {
                backBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        window.location.href = this.href;
                    }, 150);
                });
            }

            // අනිමේෂණ පේළි සඳහා පියවරෙන් පියවර අනිමේෂණය එකතු කරන්න
            const tableRowElements = document.querySelectorAll('.table-row');
            tableRowElements.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // පිටු මාරුවීමේ බලපෑම එකතු කරන්න
        window.addEventListener('beforeunload', function() {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease';
        });
    </script>
</body>
</html>