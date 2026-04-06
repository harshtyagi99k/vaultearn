<?php
// admin/auth.php  —  Include this at the top of every admin page
require_once __DIR__ . '/../config.php';

// Separate session for admin
if (session_status() === PHP_SESSION_NONE) {
    session_name('ve_admin_sess');
    session_start();
}

function isAdmin(): bool {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: login.php');
        exit;
    }
}

function adminName(): string {
    return $_SESSION['admin_username'] ?? 'Admin';
}