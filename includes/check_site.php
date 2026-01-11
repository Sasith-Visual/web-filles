<?php
// includes/check_site.php
// require $db and session to be available before including this file
require_once __DIR__ . '/site_control.php';
$status = get_site_status($db);
$site_closed = (bool)$status['is_closed'];
$site_close_reason = $status['reason'] ?? 'Site is temporarily closed.';

function deny_if_site_closed($is_admin_allowed = false) {
    global $site_closed, $site_close_reason;
    // allow admin preview if $is_admin_allowed and user is admin
    if (!$site_closed) return;
    if ($is_admin_allowed && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        return; // admin may still see pages
    }
    // For pages where users may still see the dashboard view, we want to
    // show the dashboard but disable actions instead — so instead of exit here,
    // set a global flag. However in processing endpoints we must exit immediately.
    // So this function is primarily used in processing scripts.
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(503); // Service Unavailable
    echo json_encode(['success' => false, 'error' => 'site_closed', 'message' => $site_close_reason]);
    exit;
}
