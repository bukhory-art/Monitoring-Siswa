<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['Super Admin', 'Web Dev'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = $_POST['user_id'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $role = $_POST['role'] ?? 'admin';
        $password = $_POST['password'] ?? '';

        if (empty($user_id) || empty($full_name) || empty($username)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama dan username wajib diisi.']);
            exit;
        }

        // Jangan izinkan mengedit akun sendiri
        if ($user_id == $_SESSION['user_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak bisa mengedit akun Anda sendiri dari sini.']);
            exit;
        }

        // Cek apakah username sudah dipakai user lain
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt_check->execute([$username, $user_id]);
        if ($stmt_check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Username sudah digunakan oleh akun lain.']);
            exit;
        }

        // Update data
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, role = ?, password = ? WHERE id = ?");
            $stmt->execute([$full_name, $username, $role, $hash, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?");
            $stmt->execute([$full_name, $username, $role, $user_id]);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Akun "' . $full_name . '" berhasil diperbarui!',
            'user' => [
                'id' => $user_id,
                'full_name' => $full_name,
                'username' => $username,
                'role' => $role
            ]
        ]);

    } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = $_POST['user_id'] ?? '';

        if (empty($user_id)) {
            echo json_encode(['status' => 'error', 'message' => 'ID user tidak valid.']);
            exit;
        }

        // Jangan izinkan menghapus akun sendiri
        if ($user_id == $_SESSION['user_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak bisa menghapus akun Anda sendiri!']);
            exit;
        }

        // Cek apakah user ada
        $stmt_check = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt_check->execute([$user_id]);
        $target = $stmt_check->fetch();
        
        if (!$target) {
            echo json_encode(['status' => 'error', 'message' => 'Akun tidak ditemukan.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        // Hitung ulang
        $stmt_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $new_admin = $stmt_count->fetchColumn();
        $stmt_count2 = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'");
        $new_super = $stmt_count2->fetchColumn();

        echo json_encode([
            'status' => 'success',
            'message' => 'Akun "' . $target['full_name'] . '" berhasil dihapus.',
            'total_admin' => $new_admin,
            'total_super' => $new_super
        ]);

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action or method.']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
