<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
requireAnyRole(['manager','admin']);

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();
$uid = $_SESSION['user_id'];

// ---- LIST VEHICLES ----
if ($action === 'vehicles') {
    $stmt = $db->query("SELECT v.id, v.plate_number, v.owner_name, v.vehicle_type, u.username AS assigned_username, DATE_FORMAT(v.created_at,'%b %d, %Y') as created_at FROM vehicles v LEFT JOIN users u ON v.assigned_user_id = u.id ORDER BY v.created_at DESC");
    $rows = $stmt->fetch_all( MYSQLI_ASSOC );
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ---- ADD VEHICLE ----
if ($action === 'add_vehicle') {
    $plate         = trim($_POST['plate']    ?? '');
    $owner         = trim($_POST['owner']    ?? '');
    $type          = trim($_POST['type']     ?? '');
    $username_in   = trim($_POST['username'] ?? '');   // typed username
    $assigned_uid  = null;


    if (!$plate || !$owner) { echo json_encode(['success'=>false,'message'=>'Plate and owner are required.']); $db->close(); exit(); }

    // Look up user by username if provided
    if ($username_in !== '') {
        $chk = $db->prepare("SELECT id FROM users WHERE username=? AND role='user'");
        $chk->bind_param('s', $username_in);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();
        if (!$row) {
            echo json_encode(['success'=>false,'message'=>"User \"$username_in\" not found or is not a regular user."]);
            $db->close(); exit();
        }
        $assigned_uid = $row['id'];
    }

    $stmt = $db->prepare("INSERT INTO vehicles (plate_number, owner_name, vehicle_type, assigned_user_id, created_by) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sssii', $plate, $owner, $type, $assigned_uid, $uid);
    if ($stmt->execute()) {
        $msg = $assigned_uid ? "Vehicle added and linked to @$username_in." : 'Vehicle added successfully.';
        echo json_encode(['success'=>true,'message'=>$msg]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Plate number may already exist.']);
    }
    $stmt->close(); $db->close(); exit();
}

// ---- SEARCH USERS ----
if ($action === 'search_users') {
    $q = trim($_GET['q'] ?? '');
    if (!$q) { echo json_encode(['success'=>true,'data'=>[]]); $db->close(); exit(); }
    $like = '%' . $db->real_escape_string($q) . '%';
    $stmt = $db->prepare("SELECT id, username, full_name FROM users WHERE role='user' AND (username LIKE ? OR full_name LIKE ?) ORDER BY username LIMIT 8");
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ---- ASSIGN VEHICLE TO USER ----
if ($action === 'assign_vehicle') {
    $id           = intval($_POST['id']       ?? 0);
    $username_in  = trim($_POST['username']   ?? '');
    $assigned_uid = null;

    if ($username_in !== '') {
        $chk = $db->prepare("SELECT id FROM users WHERE username=? AND role='user'");
        $chk->bind_param('s', $username_in);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();
        if (!$row) {
            echo json_encode(['success'=>false,'message'=>"User \"$username_in\" not found or is not a regular user."]);
            $db->close(); exit();
        }
        $assigned_uid = $row['id'];
    }

    $stmt = $db->prepare("UPDATE vehicles SET assigned_user_id=? WHERE id=?");
    $stmt->bind_param('ii', $assigned_uid, $id);
    $stmt->execute(); $stmt->close();
    $msg = $assigned_uid ? "Vehicle assigned to @$username_in." : 'Assignment removed.';
    echo json_encode(['success'=>true,'message'=>$msg]);
    $db->close(); exit();
}

// ---- DELETE VEHICLE ----
if ($action === 'delete_vehicle') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM vehicles WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode(['success'=>true]);
    $stmt->close(); $db->close(); exit();
}

// ---- LIST USERS ----
if ($action === 'users') {
    $stmt = $db->query("SELECT id, username, full_name, role, DATE_FORMAT(created_at,'%b %d, %Y') as created_at FROM users ORDER BY created_at DESC");
    $rows = $stmt->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ---- LIST REPORTS ----
if ($action === 'reports') {
    $stmt = $db->prepare("SELECT r.id, r.title, r.content, DATE_FORMAT(r.created_at,'%b %d, %Y %H:%i') as created_at, u.username FROM reports r JOIN users u ON r.created_by=u.id ORDER BY r.created_at DESC");
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $stmt->close(); $db->close(); exit();
}

// ---- LIST USER COMPLAINTS ----
if ($action === 'complaints') {
    $check = $db->query("SHOW TABLES LIKE 'complaints'");
    if (!$check || $check->num_rows === 0) {
        echo json_encode(['success'=>true,'data'=>[]]);
        $db->close(); exit();
    }
    $rows = $db->query("SELECT c.id, c.plate_number, c.location, c.type, c.details, c.status, DATE_FORMAT(c.created_at,'%b %d, %Y %H:%i') as created_at, u.username FROM complaints c JOIN users u ON c.user_id=u.id ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ---- UPDATE COMPLAINT STATUS ----
if ($action === 'update_complaint') {
    $id     = intval($_POST['id']     ?? 0);
    $status = $_POST['status'] ?? 'Pending Review';
    if (!in_array($status, ['Pending Review','In Progress','Resolved'])) $status='Pending Review';
    $stmt = $db->prepare("UPDATE complaints SET status=? WHERE id=?");
    $stmt->bind_param('si', $status, $id);
    $stmt->execute(); $stmt->close();
    echo json_encode(['success'=>true]);
    $db->close(); exit();
}

// ---- ADD REPORT ----
if ($action === 'add_report') {
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!$title) { echo json_encode(['success'=>false,'message'=>'Title required.']); $db->close(); exit(); }
    $stmt = $db->prepare("INSERT INTO reports (created_by, title, content) VALUES (?,?,?)");
    $stmt->bind_param('iss', $uid, $title, $content);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Report saved.']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Failed to save report.']);
    }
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
    $upd->execute();
    $upd->close();
    echo json_encode(['success'=>true,'message'=>'Password updated successfully.']);
    $db->close(); exit();
}

echo json_encode(['success'=>false,'message'=>'Unknown action.']);
$db->close();
