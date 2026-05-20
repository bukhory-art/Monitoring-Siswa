<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['Super Admin', 'Web Dev'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $folder_rabuan = $_POST['folder_rabuan'] ?? '';
        $folder_lapangan = $_POST['folder_lapangan'] ?? '';
        $folder_mentoring = $_POST['folder_mentoring'] ?? '';

        $stmt = $pdo->prepare("INSERT INTO drive_config (modul, folder_id, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE folder_id = VALUES(folder_id), updated_by = VALUES(updated_by)");
        
        $stmt->execute(['rabuan', $folder_rabuan, $_SESSION['user_id']]);
        $stmt->execute(['lapangan', $folder_lapangan, $_SESSION['user_id']]);
        $stmt->execute(['mentoring', $folder_mentoring, $_SESSION['user_id']]);

        echo json_encode(['status' => 'success', 'message' => 'Konfigurasi Google Drive berhasil disimpan!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
