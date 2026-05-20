<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
require_once 'config.php';

header('Content-Type: application/json');

$notifications = [];

try {
    // 1. Cek Alat Rusak / Butuh Perbaikan
    $stmt = $pdo->query("SELECT nama_alat, kondisi FROM pemeliharaan_alat WHERE kondisi != 'layak' ORDER BY checked_at DESC LIMIT 5");
    while ($row = $stmt->fetch()) {
        $status = $row['kondisi'] === 'butuh_perbaikan' ? 'Butuh Perbaikan' : 'Tidak Layak';
        $notifications[] = [
            'type' => 'warning',
            'title' => 'Alat Rusak/Perbaikan',
            'message' => $row['nama_alat'] . ' (' . $status . ')',
            'time' => 'Baru saja'
        ];
    }

    // 2. Cek Jadwal Terdekat (Rabuan)
    $stmt = $pdo->query("SELECT judul_rapat, tanggal_waktu FROM rabuan WHERE status = 'terjadwal' AND tanggal_waktu >= NOW() ORDER BY tanggal_waktu ASC LIMIT 2");
    while ($row = $stmt->fetch()) {
        $notifications[] = [
            'type' => 'info',
            'title' => 'Jadwal Rabuan Mendatang',
            'message' => $row['judul_rapat'] . ' pada ' . date('d M Y H:i', strtotime($row['tanggal_waktu'])),
            'time' => 'Akan datang'
        ];
    }

    // 3. Cek Jadwal Terdekat (Mentoring)
    $stmt = $pdo->query("SELECT judul_materi, tanggal_waktu FROM mentoring WHERE status = 'terjadwal' AND tanggal_waktu >= NOW() ORDER BY tanggal_waktu ASC LIMIT 2");
    while ($row = $stmt->fetch()) {
        $notifications[] = [
            'type' => 'info',
            'title' => 'Mentoring Mendatang',
            'message' => $row['judul_materi'] . ' pada ' . date('d M Y H:i', strtotime($row['tanggal_waktu'])),
            'time' => 'Akan datang'
        ];
    }

    echo json_encode(['status' => 'success', 'data' => $notifications, 'count' => count($notifications)]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
