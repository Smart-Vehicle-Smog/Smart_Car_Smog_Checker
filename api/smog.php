<?php
// ============================================
// API: smog.php  (save reading / get history)
// ============================================

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action  = $_POST['action'] ?? $_GET['action'] ?? '';
$user    = getCurrentUser();
$user_id = $user['id'];

// ---------- SAVE READING ----------
if ($action === 'save') {
    $value = floatval($_POST['value'] ?? 0);

    $db   = getDB();
    $stmt = $db->prepare("INSERT INTO smog_readings (user_id, value) VALUES (?, ?)");
    $stmt->bind_param('id', $user_id, $value);
    $stmt->execute();

    // Auto-create alert if high
    if ($value > 150) {
        $msg    = "High Smog Alert! Value: {$value} μg/m³";
        $astmt  = $db->prepare("INSERT INTO alerts (user_id, smog_value, message) VALUES (?, ?, ?)");
        $astmt->bind_param('ids', $user_id, $value, $msg);
        $astmt->execute();
        $astmt->close();
    }

    $stmt->close();
    $db->close();
    echo json_encode(['success' => true]);
    exit();
}

// ---------- GET HISTORY (last 20) ----------
if ($action === 'history') {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT value, DATE_FORMAT(recorded_at, '%H:%i:%s') AS time
         FROM smog_readings WHERE user_id = ?
         ORDER BY recorded_at DESC LIMIT 20"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows   = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    $db->close();
    echo json_encode(['success' => true, 'data' => $rows]);
    exit();
}

// ---------- GET ALERTS ----------
if ($action === 'alerts') {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT smog_value AS value, message,
                DATE_FORMAT(triggered_at, '%H:%i:%s') AS time
         FROM alerts WHERE user_id = ?
         ORDER BY triggered_at DESC LIMIT 50"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows   = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    $db->close();
    echo json_encode(['success' => true, 'data' => $rows]);
    exit();
}

// ---------- STATS ----------
if ($action === 'stats') {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT
            ROUND(AVG(value),1) AS avg_smog,
            ROUND(MAX(value),1) AS max_smog,
            COUNT(*) AS total_readings
         FROM smog_readings WHERE user_id = ?"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats  = $result->fetch_assoc();

    $astmt = $db->prepare("SELECT COUNT(*) AS alert_count FROM alerts WHERE user_id = ?");
    $astmt->bind_param('i', $user_id);
    $astmt->execute();
    $aresult = $astmt->get_result();
    $arow    = $aresult->fetch_assoc();

    $astmt->close();
    $stmt->close();
    $db->close();

    echo json_encode([
        'success'        => true,
        'avg_smog'       => $stats['avg_smog']       ?? 0,
        'max_smog'       => $stats['max_smog']       ?? 0,
        'total_readings' => $stats['total_readings'] ?? 0,
        'alert_count'    => $arow['alert_count']     ?? 0,
    ]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
