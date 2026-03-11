<?php
// ============================================
// API: auth.php  (login / register / logout)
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
