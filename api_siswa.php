<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once 'config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'add') {
        $nis = trim($_POST['nis'] ?? '');
        $fullname = trim($_POST['full_name'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $regu = trim($_POST['regu'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!$nis || !$fullname) {
            echo json_encode(['status' => 'error', 'message' => 'NIS dan Nama Lengkap wajib diisi']);
            exit;
        }

        // Cek NIS unik
        $stmt_check = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
        $stmt_check->execute([$nis]);
        if ($stmt_check->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'NIS sudah terdaftar!']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO siswa (nis, full_name, angkatan, regu, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$nis, $fullname, $angkatan, $regu, $phone]);
        
        $new_id = $pdo->lastInsertId();
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'Siswa berhasil ditambahkan',
            'siswa' => [
                'id' => $new_id,
                'nis' => htmlspecialchars($nis),
                'full_name' => htmlspecialchars($fullname),
                'angkatan' => htmlspecialchars($angkatan),
                'regu' => htmlspecialchars($regu),
                'phone' => htmlspecialchars($phone),
                'is_active' => 1
            ]
        ]);
    } 
    elseif ($action === 'edit') {
        $id = $_POST['id'] ?? null;
        $nis = trim($_POST['nis'] ?? '');
        $fullname = trim($_POST['full_name'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $regu = trim($_POST['regu'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!$id || !$nis || !$fullname) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE siswa SET nis=?, full_name=?, angkatan=?, regu=?, phone=? WHERE id=?");
        $stmt->execute([$nis, $fullname, $angkatan, $regu, $phone, $id]);

        echo json_encode([
            'status' => 'success', 
            'message' => 'Data siswa diperbarui',
            'siswa' => [
                'id' => $id,
                'nis' => htmlspecialchars($nis),
                'full_name' => htmlspecialchars($fullname),
                'angkatan' => htmlspecialchars($angkatan),
                'regu' => htmlspecialchars($regu),
                'phone' => htmlspecialchars($phone),
                'is_active' => 1
            ]
        ]);
    }
    elseif ($action === 'toggle_active') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT is_active, full_name FROM siswa WHERE id = ?");
        $stmt->execute([$id]);
        $siswa = $stmt->fetch();
        
        if (!$siswa) {
            echo json_encode(['status' => 'error', 'message' => 'Siswa tidak ditemukan']);
            exit;
        }

        $new_status = $siswa['is_active'] ? 0 : 1;
        $stmt_upd = $pdo->prepare("UPDATE siswa SET is_active = ? WHERE id = ?");
        $stmt_upd->execute([$new_status, $id]);

        echo json_encode([
            'status' => 'success', 
            'message' => 'Status ' . $siswa['full_name'] . ' diubah', 
            'is_active' => $new_status,
            'id' => $id
        ]);
    }
    elseif ($action === 'profile') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
            exit;
        }

        // Data Siswa
        $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
        $stmt->execute([$id]);
        $siswa = $stmt->fetch(PDO::FETCH_ASSOC);

        // Rekap Kehadiran
        $stmt_att = $pdo->prepare("
            SELECT 
                COUNT(*) as total_kegiatan,
                SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as total_hadir
            FROM presensi WHERE siswa_id = ?
        ");
        $stmt_att->execute([$id]);
        $att = $stmt_att->fetch();
        $persen_hadir = $att['total_kegiatan'] > 0 ? round(($att['total_hadir'] / $att['total_kegiatan']) * 100, 1) : 0;

        // Histori Binjas
        $stmt_binjas = $pdo->prepare("
            SELECT s.judul_sesi, s.tanggal, b.nama_item, n.nilai 
            FROM binjas_nilai n
            JOIN binjas_sesi s ON n.sesi_id = s.id
            JOIN binjas_standar b ON n.item_id = b.id
            WHERE n.siswa_id = ?
            ORDER BY s.tanggal ASC
        ");
        $stmt_binjas->execute([$id]);
        $binjas_raw = $stmt_binjas->fetchAll();
        
        $binjas_history = [];
        foreach($binjas_raw as $row) {
             $sesi = $row['judul_sesi'] . " (" . $row['tanggal'] . ")";
             if(!isset($binjas_history[$sesi])) {
                 $binjas_history[$sesi] = [];
             }
             $binjas_history[$sesi][$row['nama_item']] = $row['nilai'];
        }

        echo json_encode([
            'status' => 'success',
            'data' => [
                'siswa' => $siswa,
                'kehadiran' => [
                    'total' => $att['total_kegiatan'],
                    'hadir' => $att['total_hadir'],
                    'persentase' => $persen_hadir
                ],
                'binjas' => $binjas_history
            ]
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
