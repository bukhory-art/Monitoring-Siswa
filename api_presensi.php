<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_kegiatan = $_POST['jenis_kegiatan'] ?? '';
    $kegiatan_id = $_POST['kegiatan_id'] ?? 1; // Fallback dummy ID untuk demo.
    
    // Array assoc dimana key adalah ID siswa yang dicentang
    $presensi = $_POST['presensi'] ?? []; 
    $recorded_by = $_SESSION['user_id'] ?? null;

    if(empty($jenis_kegiatan)){
        echo json_encode(['status' => 'error', 'message' => 'Jenis kegiatan tidak valid.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        // Ambil semua daftar siswa sehingga kita bisa tahu siapa saja yang Alpha
        $stmtSiswa = $pdo->query("SELECT id FROM siswa WHERE is_active=1");
        $all_siswa = $stmtSiswa->fetchAll(PDO::FETCH_COLUMN);

        foreach ($all_siswa as $siswa_id) {
            // Jika ID siswa ada di dalam post presensi, artinya Hadir. Sebaliknya Alpha.
            $status = isset($presensi[$siswa_id]) ? 'hadir' : 'alpha';
            
            // Lakukan Upsert SQL: Tambah baru, atau update jika sudah pernah di-record
            $stmt = $pdo->prepare("
                INSERT INTO presensi (jenis_kegiatan, kegiatan_id, siswa_id, status, recorded_by) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), recorded_by = VALUES(recorded_by)
            ");
            $stmt->execute([$jenis_kegiatan, $kegiatan_id, $siswa_id, $status, $recorded_by]);
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Presensi berhasil disimpan ke Database!']);
        exit;
    } catch (\Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'DB Fail: ' . $e->getMessage()]);
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'Invalid request verb']);
?>
