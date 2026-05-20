<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id = $_POST['siswa_id'] ?? '';
    // Expected names from form
    $nilai_lari = $_POST['nilai_lari'] ?? 0;
    $nilai_pushup = $_POST['nilai_pushup'] ?? 0;
    $nilai_situp = $_POST['nilai_situp'] ?? 0;
    $nilai_pullup = $_POST['nilai_pullup'] ?? 0;
    
    if (empty($siswa_id)) {
        echo json_encode(['status' => 'error', 'message' => 'Silakan pilih siswa target.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Cari atau buat sesi hari ini
        $hari_ini = date('Y-m-d');
        $stmt_sesi = $pdo->prepare("SELECT id FROM binjas_sesi WHERE tanggal = ?");
        $stmt_sesi->execute([$hari_ini]);
        $sesi = $stmt_sesi->fetch();
        
        if ($sesi) {
            $sesi_id = $sesi['id'];
        } else {
            $stmt_new_sesi = $pdo->prepare("INSERT INTO binjas_sesi (judul_sesi, tanggal, created_by) VALUES (?, ?, ?)");
            $stmt_new_sesi->execute(['Sesi Ujian Fisik Harian', $hari_ini, $_SESSION['user_id']]);
            $sesi_id = $pdo->lastInsertId();
        }

        // Hapus nilai lama jika sudah ada (Replace) -> On Duplicate Key Update? MySQL tidak punya ON DUPLICATE jika tidak unique, 
        // tapi ada UNIQUE KEY `uq_nilai` (`sesi_id`, `siswa_id`, `item_id`) dalam EDUTRACK.SQL schema
        $stmt_insert = $pdo->prepare("INSERT INTO binjas_nilai (sesi_id, siswa_id, item_id, nilai) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        
        // Item IDs dari DB: 1=Lari, 2=Pushup, 3=Situp, 4=Pullup
        $stmt_insert->execute([$sesi_id, $siswa_id, 1, $nilai_lari]);
        $stmt_insert->execute([$sesi_id, $siswa_id, 2, $nilai_pushup]);
        $stmt_insert->execute([$sesi_id, $siswa_id, 3, $nilai_situp]);
        $stmt_insert->execute([$sesi_id, $siswa_id, 4, $nilai_pullup]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Data Bina Jasmani berhasil disimpan ke database!']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
