<?php
// filepath: c:\xampp\htdocs\htdocs\system\get_transaction_history.php
session_start();
require '../includes/config.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) exit;

$history = $db->query("SELECT * FROM transactions WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

if ($history->num_rows > 0): ?>
    <h3>ඔබගේ ගනුදෙනු ඉතිහාසය</h3>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background-color: #187661; color: white;">
                    <th style="padding: 12px 15px; text-align: left;">දිනය</th>
                    <th style="padding: 12px 15px; text-align: left;">දුරකථන අංකය</th>
                    <th style="padding: 12px 15px; text-align: right;">මුදල</th>
                    <th style="padding: 12px 15px; text-align: center;">තත්වය</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($payment = $history->fetch_assoc()): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 12px 15px; text-align: left;"><?php echo date('Y-m-d H:i', strtotime($payment['created_at'])); ?></td>
                        <td style="padding: 12px 15px; text-align: left;"><?php echo htmlspecialchars($payment['mobile_number']); ?></td>
                        <td style="padding: 12px 15px; text-align: right;">LKR <?php echo number_format($payment['amount'], 2); ?></td>
                        <td style="padding: 12px 15px; text-align: center;">
                            <span style="display: inline-block; padding: 5px 10px; border-radius: 20px; 
                                  background-color: <?php 
                                  echo $payment['status'] == 'approved' ? 'rgba(40, 167, 69, 0.2)' : 
                                       ($payment['status'] == 'rejected' ? 'rgba(220, 53, 69, 0.2)' : 'rgba(255, 193, 7, 0.2)'); 
                                  ?>; 
                                  color: <?php 
                                  echo $payment['status'] == 'approved' ? '#3859ff' : 
                                       ($payment['status'] == 'rejected' ? '#dc3545' : '#ffc107'); 
                                  ?>;">
                                <?php 
                                echo $payment['status'] == 'approved' ? 'අනුමත කළා' : 
                                     ($payment['status'] == 'rejected' ? 'ප්‍රතික්ෂේප කළා' : 'පැමිණිලි'); 
                                ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <h3>ඔබගේ ගනුදෙනු ඉතිහාසය</h3>
    <p style="padding: 15px; color: #666; text-align: center;">ඔබගේ ගනුදෙනු ඉතිහාසය හමු නොවීය</p>
<?php endif; ?>