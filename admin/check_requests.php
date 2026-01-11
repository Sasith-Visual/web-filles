<?php
include '../includes/config.php'; // Connect to database

// Fetch latest pending transaction
$sql = "SELECT * FROM transactions WHERE status = 'pending' ORDER BY id DESC LIMIT 1";
$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

// Prepare response
$response = [
    'latestId' => $data ? $data['id'] : 0,
    'html' => ''
];

// Fetch last 10 pending transactions
$sql_all = "SELECT * FROM transactions WHERE status = 'pending' ORDER BY id DESC LIMIT 10";
$result_all = mysqli_query($conn, $sql_all);

$html = '';
while ($row = mysqli_fetch_assoc($result_all)) {
    $html .= '<div class="box">';
    $html .= '<strong>User ID:</strong> ' . htmlspecialchars($row['user_id']) . '<br>';
    $html .= '<strong>Mobile Number:</strong> ' . htmlspecialchars($row['mobile_number']) . '<br>';
    $html .= '<strong>Amount:</strong> Rs. ' . htmlspecialchars($row['amount']) . '<br>';
    $html .= '<strong>Status:</strong> ' . htmlspecialchars($row['status']) . '<br>';
    $html .= '<strong>Requested At:</strong> ' . htmlspecialchars($row['created_at']);
    $html .= '</div>';
}

$response['html'] = $html;

// Send response
header('Content-Type: application/json');
echo json_encode($response);
?>
