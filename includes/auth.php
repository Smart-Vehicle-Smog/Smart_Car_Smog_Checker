<?php
// ============================================
// includes/auth.php — Session & Role Auth
// ============================================
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function getCurrentUser() {
    return [
        'id'        => $_SESSION['user_id']   ?? null,
        'username'  => $_SESSION['username']  ?? null,
        'role'      => $_SESSION['role']      ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
    ];
}

// Returns the absolute web path to smog_final/ regardless of which subfolder we're in.
// e.g. /smog_final  or  /smog_checker  — whatever folder the project lives in.
function appBase() {
    // Walk up from the current script until we find the project root
    // (the folder that contains index.php, includes/, api/, etc.)
    $dir = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
    // Keep going up until we're in the folder that has 'includes' as a direct child
    while ($dir && !is_dir($dir . '/includes') && $dir !== dirname($dir)) {
        $dir = dirname($dir);
    }
    // Convert filesystem path back to a URL path
    $docroot = realpath($_SERVER['DOCUMENT_ROOT']);
    $rel = str_replace('\\', '/', substr($dir, strlen($docroot)));
    return rtrim($rel, '/');   // e.g.  /smog_final
}

function dashboardUrl(string $role): string {
    $base = appBase();
    $map = [
        'admin'   => $base . '/dashboard.php',
        'manager' => $base . '/manager/dashboard.php',
        'user'    => $base . '/user/dashboard.php',
    ];
    return $map[$role] ?? ($base . '/index.php');
}

function loginUrl(): string {
    return appBase() . '/index.php';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . loginUrl());
        exit();
    }
}

function requireRole(string $role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . dashboardUrl($_SESSION['role']));
        exit();
    }
}

function requireAnyRole(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) {
        header('Location: ' . loginUrl());
        exit();
    }
}

function redirectByRole() {
    $role = $_SESSION['role'] ?? '';
    header('Location: ' . dashboardUrl($role));
    exit();
}
