<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_rapat = trim($_POST['judul_rapat'] ?? '');
    $tanggal_waktu = $_POST['tanggal_waktu'] ?? '';
    
    if (empty($judul_rapat) || empty($tanggal_waktu)) {
        echo json_encode(['status' => 'error', 'message' => 'Judul rapat dan tanggal wajib diisi.']);
        exit;
    }

    $filename = null;
    if (isset($_FILES['notulensi_file']) && $_FILES['notulensi_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['notulensi_file']['name']);
        if (!move_uploaded_file($_FILES['notulensi_file']['tmp_name'], $uploadDir . $filename)) {
            $filename = null;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO rabuan (judul_rapat, tanggal_waktu, notulensi_file, status, created_by) VALUES (?, ?, ?, 'terjadwal', ?)");
        $stmt->execute([$judul_rapat, $tanggal_waktu, $filename, $_SESSION['user_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Jadwal Rabuan berhasil dibuat!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
