<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
header('Content-Type: application/json');
requireRole('admin');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db  = getDB();
$uid = $_SESSION['user_id'];

// ── OVERVIEW ──
if ($action === 'overview') {
    $d = [];
    $d['total_users']    = $db->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];
    $d['total_vehicles'] = $db->query("SELECT COUNT(*) c FROM vehicles")->fetch_assoc()['c'];
    $d['total_alerts']   = $db->query("SELECT COUNT(*) c FROM alerts")->fetch_assoc()['c'];
    $d['total_readings'] = $db->query("SELECT COUNT(*) c FROM smog_readings")->fetch_assoc()['c'];
    $d['total_reports']  = $db->query("SELECT COUNT(*) c FROM reports")->fetch_assoc()['c'];
    $d['count_admins']   = $db->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch_assoc()['c'];
    $d['count_managers'] = $db->query("SELECT COUNT(*) c FROM users WHERE role='manager'")->fetch_assoc()['c'];
    $d['count_users']    = $db->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
    $d['assigned']       = $db->query("SELECT COUNT(*) c FROM vehicles WHERE assigned_user_id IS NOT NULL")->fetch_assoc()['c'];
    $d['unassigned']     = $db->query("SELECT COUNT(*) c FROM vehicles WHERE assigned_user_id IS NULL")->fetch_assoc()['c'];
    // Recent readings feed
    $rows = $db->query("SELECT u.username, s.value, DATE_FORMAT(s.recorded_at,'%H:%i:%s') as recorded_at FROM smog_readings s JOIN users u ON s.user_id=u.id ORDER BY s.recorded_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
    $d['recent_readings'] = $rows;
    echo json_encode(['success'=>true,'data'=>$d]);
    $db->close(); exit();
}

// ── ALL READINGS ──
if ($action === 'all_readings') {
    $rows = $db->query("SELECT u.username, s.value, DATE_FORMAT(s.recorded_at,'%b %d %H:%i') as recorded_at FROM smog_readings s JOIN users u ON s.user_id=u.id ORDER BY s.recorded_at DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ── ALL ALERTS ──
if ($action === 'all_alerts') {
    $rows = $db->query("SELECT u.username, a.smog_value, a.message, DATE_FORMAT(a.triggered_at,'%b %d %H:%i') as triggered_at FROM alerts a JOIN users u ON a.user_id=u.id ORDER BY a.triggered_at DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ── ALL USERS ──
if ($action === 'users') {
    $rows = $db->query("SELECT id, username, full_name, role, DATE_FORMAT(created_at,'%b %d, %Y') as created_at FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    $db->close(); exit();
}

// ── ADD USER (any role) ──
if ($action === 'add_user') {
    $fn = trim($_POST['full_name'] ?? '');
    $un = trim($_POST['username']  ?? '');
    $pw = $_POST['password'] ?? '';
    $rl = $_POST['role']     ?? 'user';
    if (!in_array($rl, ['admin','manager','user'])) $rl = 'user';
    if (!$un || !$pw) { echo json_encode(['success'=>false,'message'=>'Username and password required.']); $db->close(); exit(); }
    $hashed = password_hash($pw, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password, role, full_name) VALUES (?,?,?,?)");
    $stmt->bind_param('ssss', $un, $hashed, $rl, $fn);
    if ($stmt->execute()) { echo json_encode(['success'=>true,'message'=>'Account created.']); }
    else { echo json_encode(['success'=>false,'message'=>'Username may already exist.']); }
    $stmt->close(); $db->close(); exit();
}

// ── DELETE USER ──
if ($action === 'delete_user') {
    $id = intval($_POST['id'] ?? 0);
    if ($id === $uid) { echo json_encode(['success'=>false,'message'=>'Cannot delete yourself.']); $db->close(); exit(); }
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]) ;
    echo json_encode(['success'=>true]);
    $db->close(); exit();
}

// ── AUDIT LOG (combined feed) ──
if ($action === 'audit') {
    $rows = [];
    $r1 = $db->query("SELECT 'Reading' as type, u.username, CONCAT(s.value,' μg/m³') as detail, DATE_FORMAT(s.recorded_at,'%b %d %H:%i') as time FROM smog_readings s JOIN users u ON s.user_id=u.id ORDER BY s.recorded_at DESC LIMIT 30");
    while($r=$r1->fetch_assoc()) $rows[]=$r;
    $r2 = $db->query("SELECT 'Alert' as type, u.username, CONCAT('Smog ',a.smog_value,' μg/m³') as detail, DATE_FORMAT(a.triggered_at,'%b %d %H:%i') as time FROM alerts a JOIN users u ON a.user_id=u.id ORDER BY a.triggered_at DESC LIMIT 20");
    while($r=$r2->fetch_assoc()) $rows[]=$r;
    $r3 = $db->query("SELECT 'Register' as type, username, CONCAT(role,' account created') as detail, DATE_FORMAT(created_at,'%b %d %H:%i') as time FROM users ORDER BY created_at DESC LIMIT 10");
    while($r=$r3->fetch_assoc()) $rows[]=$r;
    usort($rows, fn($a,$b)=>strcmp($b['time'],$a['time']));
    echo json_encode(['success'=>true,'data'=>array_slice($rows,0,50)]);
    $db->close(); exit();
}

// ── CHANGE PASSWORD ──
if ($action === 'change_password') {
    $old = $_POST['old'] ?? ''; $new = $_POST['new'] ?? '';
    if (strlen($new) < 6) { echo json_encode(['success'=>false,'message'=>'Too short.']); $db->close(); exit(); }
    $stmt = $db->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param('i', $uid); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row || !password_verify($old, $row['password'])) { echo json_encode(['success'=>false,'message'=>'Current password incorrect.']); $db->close(); exit(); }
    $h = password_hash($new, PASSWORD_DEFAULT);
    $u = $db->prepare("UPDATE users SET password=? WHERE id=?"); $u->bind_param('si',$h,$uid); $u->execute(); $u->close();
    echo json_encode(['success'=>true,'message'=>'Password updated.']);
    $db->close(); exit();
}

echo json_encode(['success'=>false,'message'=>'Unknown action.']);
$db->close();
