<?php

function get_site_status($db) {
    // returns associative array: ['is_closed'=>0/1, 'reason'=>string, 'closed_by'=>..., 'closed_at'=>...]
    static $cache = null;
    if ($cache !== null) return $cache; // simple request-local cache

    $sql = "SELECT is_closed, reason, closed_by, closed_at FROM site_status WHERE id = 1 LIMIT 1";
    if ($res = $db->query($sql)) {
        $row = $res->fetch_assoc();
        $cache = [
            'is_closed' => isset($row['is_closed']) ? (int)$row['is_closed'] : 0,
            'reason' => isset($row['reason']) ? $row['reason'] : '',
            'closed_by' => $row['closed_by'] ?? null,
            'closed_at' => $row['closed_at'] ?? null
        ];
        return $cache;
    }
    // default (safe)
    return ['is_closed' => 0, 'reason' => '', 'closed_by' => null, 'closed_at' => null];
}

function set_site_status($db, $is_closed, $reason, $closed_by) {
    $sql = "UPDATE site_status SET is_closed=?, reason=?, closed_by=?, closed_at=NOW() WHERE id=1";
    $stmt = $db->prepare($sql);

    if (!$stmt) {
        die("Prepare failed: " . $db->error);
    }

    $stmt->bind_param("iss", $is_closed, $reason, $closed_by);
    return $stmt->execute();
}