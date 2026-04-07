<?php
// ============================================
// api/user.php — User-only operations
// ============================================
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
requireRole('user');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db  = getDB();
$uid = $_SESSION['user_id'];

// ---- MY VEHICLES ----
if ($action === 'my_vehicles') {
    $stmt = $db->prepare("SELECT id, plate_number, owner_name, vehicle_type, DATE_FORMAT(created_at,'%b %d, %Y') as created_at FROM vehicles WHERE assigned_user_id=? ORDER BY created_at DESC");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $stmt->close(); $db->close(); exit();
}

// ---- MY READINGS ----
if ($action === 'my_readings') {
    $stmt = $db->prepare("SELECT value, DATE_FORMAT(recorded_at,'%b %d %H:%i') as recorded_at FROM smog_readings WHERE user_id=? ORDER BY recorded_at DESC LIMIT 50");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $stmt->close(); $db->close(); exit();
}

// ---- SUBMIT COMPLAINT ----
if ($action === 'submit_complaint') {
    $plate    = trim($_POST['plate']    ?? '');
    $location = trim($_POST['location'] ?? '');
    $type     = trim($_POST['type']     ?? '');
    $details  = trim($_POST['details']  ?? '');

    if (!$type || !$details) {
        echo json_encode(['success'=>false,'message'=>'Type and details are required.']);
        $db->close(); exit();
    }

    // Create table if not exists
    $db->query("CREATE TABLE IF NOT EXISTS complaints (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        plate_number VARCHAR(30) DEFAULT NULL,
        location VARCHAR(150) DEFAULT NULL,
        type VARCHAR(80) NOT NULL,
        details TEXT NOT NULL,
        status ENUM('Pending Review','In Progress','Resolved') DEFAULT 'Pending Review',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $stmt = $db->prepare("INSERT INTO complaints (user_id, plate_number, location, type, details) VALUES (?,?,?,?,?)");
    $stmt->bind_param('issss', $uid, $plate, $location, $type, $details);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Report submitted successfully.']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Failed to submit report.']);
    }
    $stmt->close(); $db->close(); exit();
}

// ---- MY COMPLAINTS ----
if ($action === 'my_complaints') {
    // Return empty if table doesn't exist yet
    $check = $db->query("SHOW TABLES LIKE 'complaints'");
    if (!$check || $check->num_rows === 0) {
        echo json_encode(['success'=>true,'data'=>[]]);
        $db->close(); exit();
    }
    $stmt = $db->prepare("SELECT type, plate_number as plate, location, details, status, DATE_FORMAT(created_at,'%b %d, %Y %H:%i') as created_at FROM complaints WHERE user_id=? ORDER BY created_at DESC");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $stmt->close(); $db->close(); exit();
}

// ---- CHANGE PASSWORD ----
if ($action === 'change_password') {
    $old = $_POST['old'] ?? '';
    $new = $_POST['new'] ?? '';
    if (strlen($new) < 6) { echo json_encode(['success'=>false,'message'=>'New password too short.']); $db->close(); exit(); }
    $stmt = $db->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row || !password_verify($old, $row['password'])) {
        echo json_encode(['success'=>false,'message'=>'Current password is incorrect.']);
        $db->close(); exit();
    }
    $hashed = password_hash($new, PASSWORD_DEFAULT);
    $upd = $db->prepare("UPDATE users SET password=? WHERE id=?");
    $upd->bind_param('si', $hashed, $uid);
    $upd->execute(); $upd->close();
    echo json_encode(['success'=>true,'message'=>'Password updated successfully.']);
    $db->close(); exit();
}

echo json_encode(['success'=>false,'message'=>'Unknown action.']);
$db->close();
