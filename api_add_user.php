<?php
session_start();
require_once 'config.php';

// Cek autentikasi dan otorisasi (Hanya Super Admin)
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['Super Admin', 'Web Dev'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $role = $_POST['role'] ?? 'admin';

    // Validasi input
    if (empty($full_name) || empty($username) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Semua kolom (Nama, Username, Password) wajib diisi.']);
        exit;
    }

    try {
        // Cek apakah username sudah ada
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt_check->execute([$username]);
        if ($stmt_check->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Username sudah digunakan. Silakan pilih username lain.']);
            exit;
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        // Simpan ke database
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hashed_password, $full_name, $role]);
        
        // Hitung total admin terbaru
        $stmt_admin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $total_admin = $stmt_admin->fetchColumn() ?: 0;

        echo json_encode([
            'status' => 'success', 
            'message' => 'Akun admin berhasil ditambahkan!',
            'total_admin' => $total_admin
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
