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
