<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_materi = trim($_POST['judul_materi'] ?? '');
    $nama_tutor = trim($_POST['nama_tutor'] ?? '');
    $tanggal_waktu = $_POST['tanggal_waktu'] ?? '';
    $catatan_logistik = trim($_POST['catatan_logistik'] ?? '');
    
    if (empty($judul_materi) || empty($nama_tutor) || empty($tanggal_waktu)) {
        echo json_encode(['status' => 'error', 'message' => 'Judul, nama tutor, dan tanggal wajib diisi.']);
        exit;
    }

    $filename = null;
    if (isset($_FILES['bahan_ajar_file']) && $_FILES['bahan_ajar_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['bahan_ajar_file']['name']);
        if (!move_uploaded_file($_FILES['bahan_ajar_file']['tmp_name'], $uploadDir . $filename)) {
            $filename = null;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO mentoring (judul_materi, nama_tutor, tanggal_waktu, catatan_logistik, bahan_ajar_file, status, created_by) VALUES (?, ?, ?, ?, ?, 'terjadwal', ?)");
        $stmt->execute([$judul_materi, $nama_tutor, $tanggal_waktu, $catatan_logistik, $filename, $_SESSION['user_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Sesi mentoring berhasil dijadwalkan!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
