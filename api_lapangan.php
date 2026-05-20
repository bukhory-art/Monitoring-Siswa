<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    if ($action === 'pra') {
        $nama_kegiatan = $_POST['nama_kegiatan'] ?? '';
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? null;
        $catatan_perbekalan = $_POST['catatan_perbekalan'] ?? '';
        $peserta = $_POST['peserta'] ?? [];

        if (empty($nama_kegiatan) || empty($tanggal_mulai)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama kegiatan dan tanggal mulai wajib diisi.']);
            exit;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO operasional (nama_kegiatan, tanggal_mulai, tanggal_selesai, catatan_perbekalan, status, created_by) VALUES (?, ?, ?, ?, 'pra', ?)");
        $stmt->execute([$nama_kegiatan, $tanggal_mulai, $tanggal_selesai, $catatan_perbekalan, $_SESSION['user_id']]);
        
        $ops_id = $pdo->lastInsertId();
        
        $stmt_peserta = $pdo->prepare("INSERT INTO operasional_peserta (operasional_id, siswa_id) VALUES (?, ?)");
        foreach ($peserta as $siswa_id) {
            $stmt_peserta->execute([$ops_id, $siswa_id]);
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Perencanaan Operasional berhasil disimpan!']);
        
    } elseif ($action === 'ops') {
        // Just upload the file to the most recent ongoing/pra ops for simplicity
        $stmt_ops = $pdo->query("SELECT id FROM operasional WHERE status IN ('pra', 'operasional') ORDER BY id DESC LIMIT 1");
        $ops = $stmt_ops->fetch();
        if (!$ops) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada operasional aktif saat ini.']);
            exit;
        }

        if (isset($_FILES['laporan_file']) && $_FILES['laporan_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/assets/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $filename = time() . '_' . basename($_FILES['laporan_file']['name']);
            if (move_uploaded_file($_FILES['laporan_file']['tmp_name'], $uploadDir . $filename)) {
                $stmt = $pdo->prepare("UPDATE operasional SET laporan_file = ?, status = 'selesai' WHERE id = ?");
                $stmt->execute([$filename, $ops['id']]);
                echo json_encode(['status' => 'success', 'message' => 'Laporan berhasil diunggah!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'File tidak ditemukan atau rusak.']);
        }
        
    } elseif ($action === 'pasca') {
        $stmt_ops = $pdo->query("SELECT id FROM operasional ORDER BY id DESC LIMIT 1");
        $ops = $stmt_ops->fetch();
        if (!$ops) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data operasional referensi.']);
            exit;
        }

        $nama_alat = $_POST['nama_alat'] ?? '';
        $kondisi = $_POST['kondisi'] ?? '';
        $keterangan = $_POST['keterangan'] ?? '';

        if (empty($nama_alat) || empty($kondisi)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama alat dan kondisi wajib diisi.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO pemeliharaan_alat (operasional_id, nama_alat, kondisi, keterangan, checked_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ops['id'], $nama_alat, $kondisi, $keterangan, $_SESSION['user_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Log kondisi alat berhasil disimpan!']);
        
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
