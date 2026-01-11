<?php
// includes/check-site-status.php
require 'config.php';
require 'site_control.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

try {
    $status = get_site_status($db);
    
    // Return the status
    echo json_encode([
        'is_closed' => (int)$status['is_closed'],
        'reason' => $status['reason'] ?? '',
        'timestamp' => time(),
        'message' => $status['is_closed'] ? 'Site is closed' : 'Site is open'
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'is_closed' => 0,
        'reason' => 'Error checking status',
        'timestamp' => time(),
        'error' => $e->getMessage()
    ]);
}
?>