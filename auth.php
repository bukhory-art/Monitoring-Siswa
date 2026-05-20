<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password_input = $_POST['password'] ?? '';

    // Ambil data user beserta password (hash)
    $stmt = $pdo->prepare("SELECT id, username, password, full_name, role, is_active FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Verifikasi hash password (bcrypt)
    if ($user && $user['is_active'] == 1 && password_verify($password_input, $user['password'])) {
        // Set Data Session asli
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        if ($user['role'] == 'super_admin' || $user['role'] == 'super admin') {
            $_SESSION['role'] = 'Super Admin';
        } else {
            $_SESSION['role'] = ucwords($user['role']);
        }
        $_SESSION['user_name'] = $user['full_name'];
        
        header("Location: index.php");
        exit;
    } else {
        // Kembali ke form login jika gagal
        header("Location: login.php?error=1");
        exit;
    }
} else {
    // Jika auth diakses tidak menggunakan metode POST
    header("Location: login.php");
    exit;
}
