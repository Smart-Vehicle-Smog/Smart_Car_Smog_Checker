<?php
// ============================================
// api/auth.php — Login / Register / Logout
// ============================================
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ---------- LOGOUT ----------
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit();
}

// ---------- LOGIN ----------
if ($action === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_req = $_POST['role'] ?? '';   // expected role (manager/user/admin)

    if (!$username || !$password) {
        echo json_encode(['success'=>false,'message'=>'Please fill all fields.']);
        exit();
    }

    $db   = getDB();
    $stmt = $db->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $db->close();

    if ($user && password_verify($password, $user['password'])) {
        // If a role was specified in the form, enforce it
        if ($role_req && $user['role'] !== $role_req) {
            echo json_encode(['success'=>false,'message'=>'Access denied for this portal.']);
            exit();
        }
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        // Build absolute path: go up from /smog_final/api/ to /smog_final/
        $redirect = dashboardUrl($user['role']);

        echo json_encode(['success'=>true,'role'=>$user['role'],'redirect'=>$redirect]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Invalid username or password.']);
    }
    exit();
}

// ---------- REGISTER (user only) ----------
if ($action === 'register') {
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');

    if (!$username || !$password) {
        echo json_encode(['success'=>false,'message'=>'Please fill all fields.']);
        exit();
    }
    if (strlen($password) < 6) {
        echo json_encode(['success'=>false,'message'=>'Password must be at least 6 characters.']);
        exit();
    }

    $db    = getDB();
    $check = $db->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param('s', $username);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(['success'=>false,'message'=>'Username already taken.']);
        $check->close(); $db->close(); exit();
    }
    $check->close();

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt   = $db->prepare("INSERT INTO users (username, password, role, full_name) VALUES (?, ?, 'user', ?)");
    $stmt->bind_param('sss', $username, $hashed, $full_name);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Account created! Please log in.']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Registration failed.']);
    }
    $stmt->close(); $db->close();
    exit();
}

echo json_encode(['success'=>false,'message'=>'Unknown action.']);
