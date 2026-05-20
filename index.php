<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

// Main entry point for Student Activity Tracker
$role = $_SESSION['role'] ?? 'Super Admin';
$user_name = $_SESSION['user_name'] ?? 'Admin Utama';

// -- MENGAMBIL DATA DASBOR AKTUAL DARI DATABASE --

// 1. Total Siswa Aktif
$stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa WHERE is_active = 1");
$total_siswa = $stmt->fetchColumn() ?: 0;

// 2. Persentase Kehadiran Keseluruhan
$stmt = $pdo->query("SELECT COUNT(CASE WHEN status = 'hadir' THEN 1 END) / NULLIF(COUNT(*), 0) * 100 as percentage FROM presensi");
$attendance_pct = round($stmt->fetchColumn() ?: 0, 1);

// 3. Rata-Rata Nilai Terakhir (Visualisasi Mentah)
$stmt = $pdo->query("SELECT AVG(nilai) FROM binjas_nilai");
$avg_binjas = round($stmt->fetchColumn() ?: 0, 1);

// 4. Hitung Jumlah User
$stmt_admin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$total_admin = $stmt_admin->fetchColumn() ?: 0;

$stmt_super = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'");
$total_super = $stmt_super->fetchColumn() ?: 0;

// -- FETCH MASTER DATA SISWA UNTUK PRESENSI --
$stmt_siswa = $pdo->query("SELECT id, nis, full_name, angkatan FROM siswa WHERE is_active = 1 ORDER BY full_name ASC");
$semua_siswa = $stmt_siswa->fetchAll();

// -- FETCH SEMUA DATA SISWA UNTUK MANAJEMEN MASTER --
$stmt_all_siswa = $pdo->query("SELECT * FROM siswa ORDER BY is_active DESC, angkatan DESC, full_name ASC");
$master_siswa = $stmt_all_siswa->fetchAll();

// 5. Ambil data pencapaian binjas terbaru
$stmt_achievements = $pdo->query("
    SELECT 
        s.full_name,
        MAX(CASE WHEN n.item_id = 1 THEN n.nilai END) as lari,
        MAX(CASE WHEN n.item_id = 2 THEN n.nilai END) as pushup,
        MAX(CASE WHEN n.item_id = 3 THEN n.nilai END) as situp,
        MAX(CASE WHEN n.item_id = 4 THEN n.nilai END) as pullup
    FROM binjas_nilai n
    JOIN siswa s ON n.siswa_id = s.id
    GROUP BY s.id, s.full_name
    ORDER BY MAX(n.created_at) DESC
    LIMIT 10
");
$pencapaian_binjas = $stmt_achievements->fetchAll();

// 6. Ambil semua users untuk manajemen akun
$stmt_users = $pdo->query("SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY role DESC, full_name ASC");
$all_users = $stmt_users->fetchAll();

// 7. Ambil konfigurasi Drive
$stmt_drive = $pdo->query("SELECT modul, folder_id FROM drive_config");
$drive_data = [];
while($row = $stmt_drive->fetch()) {
    $drive_data[$row['modul']] = $row['folder_id'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Aktivitas Siswa</title>
    <!-- Use Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js for data visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- FullCalendar -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">
                <i data-lucide="shield-check" class="logo-icon"></i>
                <span>EduTrack Pro</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav-list">
                <li class="nav-item active" data-target="dashboard">
                    <i data-lucide="layout-dashboard"></i> Dashboard
                </li>
                <li class="nav-item" data-target="siswa">
                    <i data-lucide="user-check"></i> Data Siswa
                </li>
                <li class="nav-item" data-target="rabuan">
                    <i data-lucide="users"></i> Rabuan
                </li>
                <li class="nav-item" data-target="mentoring">
                    <i data-lucide="book-open"></i> Mentoring
                </li>
                <li class="nav-item" data-target="jadwal">
                    <i data-lucide="calendar"></i> Jadwal Terpadu
                </li>
                <li class="nav-item" data-target="lapangan">
                    <i data-lucide="map"></i> Giat Lapangan
                </li>
                <li class="nav-item" data-target="binjas">
                    <i data-lucide="activity"></i> Bina Jasmani
                </li>
                <li class="nav-item" data-target="presensi">
                    <i data-lucide="clipboard-check"></i> Presensi
                </li>
                <?php if($role === 'Super Admin' || $role === 'Web Dev'): ?>
                <li class="nav-item" data-target="settings">
                    <i data-lucide="settings"></i> Pengaturan
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="user-profile">
            <div class="avatar"><?php echo substr($user_name, 0, 1); ?></div>
            <div class="user-info">
                <span class="user-name"><?php echo $user_name; ?></span>
                <span class="user-role"><?php echo $role; ?></span>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header class="top-header">
            <div class="page-title">
                <h1 id="current-page-title">Dasbor Analitik</h1>
                <p id="current-page-subtitle">Ringkasan aktivitas dan performa siswa secara real-time</p>
            </div>
            <div class="header-actions">
                <div class="notification-wrapper">
                    <button class="action-btn" id="notif-btn" title="Notifikasi">
                        <i data-lucide="bell"></i>
                        <span class="badge danger" id="notif-badge" style="display:none; position:absolute; top:-5px; right:-5px; font-size:10px; padding:2px 5px;">0</span>
                    </button>
                    <!-- Dropdown Notifikasi -->
                    <div class="dropdown-menu glass-card" id="notif-dropdown" style="display: none; position: absolute; right: 0; top: 120%; width: 300px; z-index: 100; border-radius: 8px;">
                        <div class="dropdown-header" style="padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
                            <h4 style="margin:0; font-size: 0.95rem;">Notifikasi</h4>
                        </div>
                        <div class="dropdown-body" id="notif-list" style="max-height: 300px; overflow-y: auto;">
                            <div style="padding: 15px; text-align: center; color: var(--text-muted); font-size: 0.85rem;">Memuat...</div>
                        </div>
                    </div>
                </div>
                <a href="logout.php" class="action-btn" title="Keluar" style="text-decoration: none; display: inline-flex;"><i data-lucide="log-out"></i></a>
            </div>
        </header>

        <div class="views-container">
            
            <!-- Dashboard View -->
            <section id="dashboard" class="view-section active">
                <div class="stats-grid">
                    <div class="stat-card glass-card">
                        <div class="stat-icon purple"><i data-lucide="users"></i></div>
                        <div class="stat-data">
                            <h3>Total Siswa</h3>
                            <h2><?php echo $total_siswa; ?></h2>
                            <p class="trend up">Data Real-time DB</p>
                        </div>
                    </div>
                    <div class="stat-card glass-card">
                        <div class="stat-icon green"><i data-lucide="activity"></i></div>
                        <div class="stat-data">
                            <h3>Skor Mentah Binjas</h3>
                            <h2><?php echo $avg_binjas; ?></h2>
                            <p class="trend up">Data Real-time DB</p>
                        </div>
                    </div>
                    <div class="stat-card glass-card">
                        <div class="stat-icon blue"><i data-lucide="calendar-check"></i></div>
                        <div class="stat-data">
                            <h3>Kehadiran Terpadu</h3>
                            <h2><?php echo $attendance_pct; ?>%</h2>
                            <p class="trend up">Data Real-time DB</p>
                        </div>
                    </div>
                </div>

                <div class="charts-grid">
                    <div class="chart-card glass-card">
                        <div class="card-header">
                            <h3>Tren Kehadiran (Bulanan)</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card glass-card">
                        <div class="card-header">
                            <h3>Analisis Bina Jasmani (Radar)</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="binjasRadarChart"></canvas>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Siswa Data View -->
            <section id="siswa" class="view-section">
                <div class="glass-card" style="margin-bottom: 24px;">
                    <div class="flex-between" style="margin-bottom: 18px;">
                        <h2 style="font-size:1.15rem;"><i data-lucide="users" style="width:20px;height:20px;vertical-align:middle;margin-right:10px;"></i>Manajemen Master Data Siswa</h2>
                        <button class="btn btn-secondary" id="btn-add-siswa"><i data-lucide="user-plus"></i> Tambah Siswa</button>
                    </div>
                    <div id="siswa-alert" style="display:none; font-size:0.9rem; padding:10px; margin-bottom:12px;" class="badge success"></div>
                    <div class="table-responsive">
                        <table class="data-table" id="siswa-table">
                            <thead>
                                <tr>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Angkatan</th>
                                    <th>Regu</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($master_siswa as $s): ?>
                                <tr id="siswa-row-<?php echo $s['id']; ?>" style="<?php echo $s['is_active'] ? '' : 'opacity:0.6;'; ?>">
                                    <td><strong>#<?php echo htmlspecialchars($s['nis']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($s['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($s['angkatan']); ?></td>
                                    <td><?php echo htmlspecialchars($s['regu'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $s['is_active'] ? 'success' : 'danger'; ?>" id="siswa-status-<?php echo $s['id']; ?>">
                                            <?php echo $s['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <button class="btn-icon profile-siswa-btn" title="Profil & Progress" data-id="<?php echo $s['id']; ?>">
                                            <i data-lucide="trending-up"></i>
                                        </button>
                                        <button class="btn-icon edit-siswa-btn" title="Edit Data" 
                                            data-id="<?php echo $s['id']; ?>"
                                            data-nis="<?php echo htmlspecialchars($s['nis']); ?>"
                                            data-fullname="<?php echo htmlspecialchars($s['full_name']); ?>"
                                            data-angkatan="<?php echo htmlspecialchars($s['angkatan']); ?>"
                                            data-regu="<?php echo htmlspecialchars($s['regu'] ?? ''); ?>"
                                            data-phone="<?php echo htmlspecialchars($s['phone'] ?? ''); ?>">
                                            <i data-lucide="pencil"></i>
                                        </button>
                                        <button class="btn-icon toggle-siswa-btn" title="Aktif/Nonaktif" data-id="<?php echo $s['id']; ?>">
                                            <i data-lucide="<?php echo $s['is_active'] ? 'power-off' : 'check-circle'; ?>"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Modal Siswa -->
                <div id="siswa-modal" class="modal-overlay" style="display:none;">
                    <div class="modal-box glass-card">
                        <div class="flex-between" style="margin-bottom:18px;">
                            <h3 id="siswa-modal-title">Edit Siswa</h3>
                            <button class="btn-icon close-siswa-modal" title="Tutup"><i data-lucide="x"></i></button>
                        </div>
                        <form id="siswa-form" method="POST">
                            <input type="hidden" name="id" id="form-siswa-id">
                            <input type="hidden" name="action_type" id="form-siswa-action" value="edit">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>NIS</label>
                                    <input type="text" name="nis" id="form-siswa-nis" class="form-control" placeholder="Nomor Induk Siswa" required>
                                </div>
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="full_name" id="form-siswa-fullname" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>Angkatan</label>
                                    <input type="text" name="angkatan" id="form-siswa-angkatan" class="form-control" placeholder="Contoh: Angkatan 2024">
                                </div>
                                <div class="form-group">
                                    <label>Regu / Kelompok</label>
                                    <input type="text" name="regu" id="form-siswa-regu" class="form-control" placeholder="Contoh: Regu Alpha">
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <label>No. HP / Kontak</label>
                                <input type="text" name="phone" id="form-siswa-phone" class="form-control" placeholder="081xxx">
                            </div>
                            <div style="display:flex; gap:10px; justify-content:flex-end; margin-top: 15px;">
                                <button type="button" class="btn close-siswa-modal" style="background:rgba(255,255,255,0.05); color:var(--text-muted);">Batal</button>
                                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Simpan Siswa</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Profil & Histori (Modal) -->
                <div id="profile-siswa-modal" class="modal-overlay" style="display:none;">
                    <div class="modal-box glass-card" style="max-width: 600px;">
                        <div class="flex-between" style="border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom: 12px; margin-bottom:18px;">
                            <h3 id="pro-siswa-name" style="margin:0;">Profil Siswa</h3>
                            <button class="btn-icon" id="close-profile-modal" title="Tutup"><i data-lucide="x"></i></button>
                        </div>
                        <div class="profile-layout" style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div>
                                <h4 style="font-size: 0.9rem; margin-bottom:10px; color:var(--primary);">Status Kehadiran</h4>
                                <div style="display:flex; align-items:center; gap:15px;">
                                    <div style="width:60px; height:60px; border-radius:50%; background:rgba(16,185,129,0.1); border:2px solid #10b981; display:flex; align-items:center; justify-content:center; flex-direction:column;">
                                        <span id="pro-siswa-att-pct" style="color:#10b981; font-weight:bold; font-size:1.1rem;">0%</span>
                                    </div>
                                    <div style="font-size:0.85rem; color:var(--text-muted);">
                                        <strong>Total Hadir:</strong> <span id="pro-siswa-att-hadir">0</span><br>
                                        <strong>Total Kegiatan:</strong> <span id="pro-siswa-att-kegiatan">0</span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; margin-bottom:10px; color:var(--primary);">Informasi Detail</h4>
                                <ul style="list-style:none; padding:0; margin:0; font-size:0.85rem; color:var(--text-muted); line-height:1.6;">
                                    <li><strong>NIS:</strong> <span id="pro-siswa-nis"></span></li>
                                    <li><strong>Angkatan:</strong> <span id="pro-siswa-angkatan"></span></li>
                                    <li><strong>Regu:</strong> <span id="pro-siswa-regu"></span></li>
                                    <li><strong>Kontak:</strong> <span id="pro-siswa-phone"></span></li>
                                </ul>
                            </div>
                        </div>
                        <div style="margin-top: 20px;">
                            <h4 style="font-size: 0.9rem; margin-bottom:10px; color:var(--primary);">Histori Nilai Bina Jasmani</h4>
                            <div style="max-height: 200px; overflow-y:auto; border: 1px solid rgba(255,255,255,0.05); border-radius:6px;">
                                <table class="data-table" style="margin:0; font-size: 0.8rem;">
                                    <thead>
                                        <tr>
                                            <th>Sesi Tes</th>
                                            <th>Lari</th>
                                            <th>Push Up</th>
                                            <th>Sit Up</th>
                                            <th>Pull Up</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pro-siswa-binjas-body">
                                        <!-- Injeksi via JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Rabuan View -->
            <section id="rabuan" class="view-section">
                <div class="form-container glass-card">
                    <div id="rabuan-alert" style="display:none; margin-bottom:15px; font-size:0.9rem; padding:10px;" class="badge success"></div>
                    <h2>Buat Jadwal Rapat Rabuan</h2>
                    <form id="rabuan-form" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Judul Rapat</label>
                            <input type="text" class="form-control" name="judul_rapat" placeholder="Contoh: Rapat Evaluasi Mingguan" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal & Waktu</label>
                            <input type="datetime-local" class="form-control" name="tanggal_waktu" required>
                        </div>
                        <div class="form-group">
                            <label>Upload Notulensi (.pdf)</label>
                            <div class="file-upload-wrap">
                                <i data-lucide="upload-cloud"></i>
                                <span class="upload-text">Pilih atau letakkan file PDF di sini</span>
                                <input type="file" name="notulensi_file" accept=".pdf" class="file-input">
                            </div>
                            <small class="help-text">Akan tersimpan secara lokal dan tercatat di DB.</small>
                        </div>
                        <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Simpan Jadwal</button>
                    </form>
                </div>
            </section>

            <!-- Mentoring View -->
            <section id="mentoring" class="view-section">
                <div class="form-container glass-card">
                    <div id="mentoring-alert" style="display:none; margin-bottom:15px; font-size:0.9rem; padding:10px;" class="badge success"></div>
                    <h2>Manajemen Sesi Mentoring</h2>
                    <form id="mentoring-form" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Judul Materi</label>
                            <input type="text" name="judul_materi" class="form-control" placeholder="Materi yang akan disampaikan" required>
                        </div>
                        <div class="form-group">
                            <label>Pengisi Materi (Tutor/Mentor)</label>
                            <input type="text" name="nama_tutor" class="form-control" placeholder="Nama Tutor" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal & Waktu</label>
                            <input type="datetime-local" name="tanggal_waktu" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Bahan Ajar (.pdf/.docx)</label>
                            <input type="file" name="bahan_ajar_file" class="form-control file-inline">
                        </div>
                        <div class="form-group">
                            <label>Catatan Kebutuhan Logistik</label>
                            <textarea name="catatan_logistik" class="form-control" rows="4" placeholder="Contoh: Proyektor, Papan tulis, Spidol..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-secondary"><i data-lucide="plus-circle"></i> Buat Sesi Baru</button>
                    </form>
                </div>
            </section>

            <!-- Jadwal Terpadu View -->
            <section id="jadwal" class="view-section">
                <div class="calendar-wrapper glass-card">
                    <div class="card-header flex-between">
                        <h3>Kalender Terpadu</h3>
                    </div>
                    <!-- Calendar container -->
                    <div id="integrated-calendar" style="min-height: 450px; padding: 10px; background: rgba(255,255,255,0.02); border-radius: 8px;"></div>
                    <div class="calendar-legend">
                        <div class="legend-item"><span class="legend-dot" style="background:#6366f1;">&nbsp;</span> Rapat Rabuan</div>
                        <div class="legend-item"><span class="legend-dot" style="background:#10b981;">&nbsp;</span> Sesi Mentoring</div>
                        <div class="legend-item"><span class="legend-dot" style="background:#f59e0b;">&nbsp;</span> Giat Lapangan</div>
                    </div>
                </div>
            </section>

            <!-- Kegiatan Lapangan View -->
            <section id="lapangan" class="view-section">
                <div class="tabs-container">
                    <div class="tabs-header">
                        <button class="tab-btn active" data-tab="pra">Pra-Operasional</button>
                        <button class="tab-btn" data-tab="ops">Operasional</button>
                        <button class="tab-btn" data-tab="pasca">Pasca-Operasional</button>
                    </div>
                    <div class="tabs-body glass-card">
                        <!-- Pra-Ops -->
                        <div class="tab-pane active" id="tab-pra">
                            <h3>Form Perencanaan Operasional</h3>
                            <div id="lapangan-pra-alert" style="display:none; font-size:0.9rem;" class="badge success"></div>
                            <form id="lapangan-pra-form" method="POST">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Nama Kegiatan</label>
                                        <input type="text" name="nama_kegiatan" class="form-control" placeholder="Contoh: Diklatsar Lapangan" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Tanggal Mulai</label>
                                        <input type="date" name="tanggal_mulai" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Tanggal Selesai</label>
                                        <input type="date" name="tanggal_selesai" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Daftar Peserta Terlibat</label>
                                        <select class="form-control" name="peserta[]" multiple style="height: 60px;">
                                            <?php foreach($semua_siswa as $siswa): ?>
                                                <option value="<?php echo $siswa['id']; ?>"><?php echo htmlspecialchars($siswa['nis'] . ' - ' . $siswa['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group mt-3">
                                    <label>Kesiapan Perbekalan & Peralatan</label>
                                    <textarea name="catatan_perbekalan" class="form-control" rows="3" placeholder="Rincian perbekalan regu dan pribadi"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary mt-2">Simpan Perencanaan</button>
                            </form>
                        </div>
                        
                        <!-- Ops -->
                        <div class="tab-pane hidden" id="tab-ops">
                            <h3>Status Pelaksanaan</h3>
                            <div id="lapangan-ops-alert" style="display:none; font-size:0.9rem; margin-bottom:10px" class="badge success"></div>
                            <form id="lapangan-ops-form" method="POST" enctype="multipart/form-data">
                                <div class="form-group mt-4">
                                    <label>Upload Laporan Hasil Kegiatan Operasional Terbaru (.pdf)</label>
                                    <div class="file-upload-wrap">
                                        <i data-lucide="file-text"></i>
                                        <span class="upload-text">Unggah laporan akhir di sini</span>
                                        <input type="file" name="laporan_file" accept=".pdf" class="file-input" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary mt-2">Unggah Laporan</button>
                            </form>
                        </div>

                        <!-- Pasca-Ops -->
                        <div class="tab-pane hidden" id="tab-pasca">
                            <h3>Fase Recovery & Pemeliharaan (Checklist)</h3>
                            <div id="lapangan-pasca-alert" style="display:none; font-size:0.9rem;" class="badge success"></div>
                            <form id="lapangan-pasca-form" method="POST">
                                <div class="form-group">
                                    <label>Nama Alat</label>
                                    <input type="text" name="nama_alat" class="form-control" placeholder="Contoh: Tenda Regu 4" required>
                                </div>
                                <div class="form-group">
                                    <label>Kondisi Pasca Operasional</label>
                                    <select name="kondisi" class="form-control" required>
                                        <option value="layak">Layak Pakai</option>
                                        <option value="butuh_perbaikan">Butuh Perbaikan</option>
                                        <option value="tidak_layak">Rusak / Tidak Layak</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Keterangan Tambahan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Detail kerusakan jika ada"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary mt-2">Simpan Log Alat</button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bina Jasmani View -->
            <section id="binjas" class="view-section">
                <div class="glass-card">
                    <div id="binjas-alert" style="display:none; margin-bottom:15px; font-size:0.9rem; padding:10px;" class="badge success"></div>
                    <h2>Input Data Bina Jasmani</h2>
                    <form id="binjas-form" method="POST">
                        <div class="form-group">
                            <label>Siswa</label>
                            <select name="siswa_id" class="form-control" required>
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach($semua_siswa as $siswa): ?>
                                    <option value="<?php echo $siswa['id']; ?>"><?php echo htmlspecialchars($siswa['nis'] . ' - ' . $siswa['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Lari 12 Menit (Meter)</label>
                                <input type="number" name="nilai_lari" class="form-control" placeholder="Contoh: 2400" required>
                                <small>Baseline: 2400m</small>
                            </div>
                            <div class="form-group">
                                <label>Push Up (1 Menit)</label>
                                <input type="number" name="nilai_pushup" class="form-control" placeholder="Contoh: 40" required>
                                <small>Baseline: 40</small>
                            </div>
                            <div class="form-group">
                                <label>Sit Up (1 Menit)</label>
                                <input type="number" name="nilai_situp" class="form-control" placeholder="Contoh: 45" required>
                                <small>Baseline: 40</small>
                            </div>
                            <div class="form-group">
                                <label>Pull Up (1 Menit)</label>
                                <input type="number" name="nilai_pullup" class="form-control" placeholder="Contoh: 8" required>
                                <small>Baseline: 10</small>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3"><i data-lucide="check-circle"></i> Simpan Nilai</button>
                    </form>
                </div>
                <div class="glass-card mt-4">
                    <h3>Daftar Pencapaian Terbaru</h3>
                    <table class="data-table mt-2">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Lari</th>
                                <th>Push Up</th>
                                <th>Sit Up</th>
                                <th>Pull Up</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pencapaian_binjas)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding: 20px;">Belum ada data pencapaian.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach($pencapaian_binjas as $row): 
                                    $is_pass = ($row['lari'] >= 2400 && $row['pushup'] >= 40 && $row['situp'] >= 40 && $row['pullup'] >= 10);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo $row['lari']; ?>m <span class="badge <?php echo $row['lari'] >= 2400 ? 'success' : ($row['lari'] >= 2000 ? 'warning' : 'danger'); ?>"><?php echo $row['lari'] >= 2400 ? 'Pass' : 'Low'; ?></span></td>
                                    <td><?php echo $row['pushup']; ?> <span class="badge <?php echo $row['pushup'] >= 40 ? 'success' : 'danger'; ?>"><?php echo $row['pushup'] >= 40 ? 'Pass' : 'Fail'; ?></span></td>
                                    <td><?php echo $row['situp']; ?> <span class="badge <?php echo $row['situp'] >= 40 ? 'success' : 'danger'; ?>"><?php echo $row['situp'] >= 40 ? 'Pass' : 'Fail'; ?></span></td>
                                    <td><?php echo $row['pullup']; ?> <span class="badge <?php echo $row['pullup'] >= 10 ? 'success' : 'danger'; ?>"><?php echo $row['pullup'] >= 10 ? 'Pass' : 'Fail'; ?></span></td>
                                    <td>
                                        <?php if($is_pass): ?>
                                            <span class="badge success">Lulus Standar</span>
                                        <?php else: ?>
                                            <span class="badge danger">Perlu Pembinaan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Presensi View -->
            <section id="presensi" class="view-section">
                <form id="form-presensi" method="POST">
                <div class="glass-card">
                    <div class="flex-between">
                        <h2>Presensi Terpusat</h2>
                        <select name="jenis_kegiatan" class="form-control" style="width: auto;">
                            <option value="">-- Pilih Kegiatan --</option>
                            <option value="rabuan">Rapat Rabuan</option>
                            <option value="mentoring">Mentoring</option>
                            <option value="binjas">Bina Jasmani</option>
                        </select>
                        <input type="hidden" name="kegiatan_id" value="1"> <!-- ID fallback -->
                    </div>
                    
                    <div id="presensi-alert" style="display:none; margin-top:20px; font-size: 0.9rem;" class="badge success">Berhasil disimpan.</div>

                    <div class="table-responsive mt-4">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Angkatan</th>
                                    <th>Hadir?</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($semua_siswa as $siswa): ?>
                                <tr>
                                    <td>#<?php echo htmlspecialchars($siswa['nis']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['angkatan']); ?></td>
                                    <td>
                                        <div class="toggle-switch">
                                            <input type="checkbox" id="hadir_<?php echo $siswa['id']; ?>" name="presensi[<?php echo $siswa['id']; ?>]" value="hadir">
                                            <label for="hadir_<?php echo $siswa['id']; ?>"></label>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i data-lucide="save"></i> Simpan Rekap Kehadiran</button>
               </div>
               </form>
            </section>

        </div>

            <!-- Settings View (Super Admin & Web Dev Only) -->
            <?php if($role === 'Super Admin' || $role === 'Web Dev'): ?>
            <section id="settings" class="view-section">
                <!-- Daftar Akun Terdaftar -->
                <div class="glass-card" style="margin-bottom: 24px;">
                    <div class="flex-between" style="margin-bottom: 18px;">
                        <h2 style="font-size:1.15rem;"><i data-lucide="users" style="width:20px;height:20px;vertical-align:middle;margin-right:10px;"></i>Daftar Akun Terdaftar</h2>
                        <div>
                            <span class="badge info" id="admin-count-badge"><?php echo $total_admin; ?> Admin</span>
                            <span class="badge success"><?php echo $total_super; ?> Super Admin</span>
                        </div>
                    </div>
                    <div id="user-table-alert" style="display:none; font-size:0.9rem; padding:10px; margin-bottom:12px;" class="badge success"></div>
                    <div class="table-responsive">
                        <table class="data-table" id="users-table">
                            <thead>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th style="text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($all_users as $u): ?>
                                <tr id="user-row-<?php echo $u['id']; ?>">
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><code style="background:rgba(99,102,241,0.1); padding:2px 8px; border-radius:4px; font-size:0.85rem;"><?php echo htmlspecialchars($u['username']); ?></code></td>
                                    <td>
                                        <?php if($u['role'] === 'super_admin' || $u['role'] === 'super admin'): ?>
                                            <span class="badge" style="background:rgba(139,92,246,0.2); color:#c4b5fd;">Super Admin</span>
                                        <?php elseif($u['role'] === 'admin'): ?>
                                            <span class="badge info">Admin</span>
                                        <?php elseif($u['role'] === 'siswa'): ?>
                                            <span class="badge" style="background:rgba(16,185,129,0.2); color:#10b981;">Siswa</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:rgba(245,158,11,0.2); color:#f59e0b;"><?php echo htmlspecialchars($u['role']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($u['is_active']): ?>
                                            <span class="badge success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.82rem; color:var(--text-muted);"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                    <td style="text-align:right;">
                                        <?php if($u['id'] != $_SESSION['user_id']): ?>
                                        <button class="btn-icon edit-user-btn" title="Edit" 
                                            data-id="<?php echo $u['id']; ?>" 
                                            data-fullname="<?php echo htmlspecialchars($u['full_name']); ?>" 
                                            data-username="<?php echo htmlspecialchars($u['username']); ?>" 
                                            data-role="<?php echo $u['role']; ?>">
                                            <i data-lucide="pencil"></i>
                                        </button>
                                        <button class="btn-icon btn-icon-danger delete-user-btn" title="Hapus" data-id="<?php echo $u['id']; ?>" data-name="<?php echo htmlspecialchars($u['full_name']); ?>">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                        <?php else: ?>
                                        <span style="font-size:0.78rem; color:var(--text-muted);">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="settings-grid">
                    <!-- Google Drive Config -->
                    <div class="glass-card settings-card">
                        <div class="card-header">
                            <h3><i data-lucide="hard-drive" style="width:18px;height:18px;vertical-align:middle;margin-right:8px;"></i>Integrasi Google Drive</h3>
                        </div>
                        <div class="card-body">
                            <div id="drive-alert" style="display:none; font-size:0.9rem;" class="badge success"></div>
                            <form id="drive-form" method="POST">
                                <div class="form-group">
                                    <label>Folder Drive Notulensi Rabuan</label>
                                    <input type="text" name="folder_rabuan" class="form-control" value="<?php echo htmlspecialchars($drive_data['rabuan'] ?? ''); ?>" placeholder="ID atau URL Folder Drive">
                                </div>
                                <div class="form-group">
                                    <label>Folder Drive Laporan Lapangan</label>
                                    <input type="text" name="folder_lapangan" class="form-control" value="<?php echo htmlspecialchars($drive_data['lapangan'] ?? ''); ?>" placeholder="ID atau URL Folder Drive">
                                </div>
                                <div class="form-group">
                                    <label>Folder Drive Bahan Mentoring</label>
                                    <input type="text" name="folder_mentoring" class="form-control" value="<?php echo htmlspecialchars($drive_data['mentoring'] ?? ''); ?>" placeholder="ID atau URL Folder Drive">
                                </div>
                                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Simpan Konfigurasi</button>
                            </form>
                        </div>
                    </div>

                    <!-- Tambah Akun Baru -->
                    <div class="glass-card settings-card">
                        <div class="card-header">
                            <h3><i data-lucide="user-plus" style="width:18px;height:18px;vertical-align:middle;margin-right:8px;"></i>Tambah Akun Baru</h3>
                        </div>
                        <div class="card-body">
                            <div id="add-user-alert" style="display:none; margin-bottom:10px; font-size:0.9rem; padding:10px;" class="badge success"></div>
                            <form id="add-user-form" method="POST">
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Nama Admin" required>
                                </div>
                                <div class="form-group">
                                    <label>Username</label>
                                    <input type="text" name="username" class="form-control" placeholder="Username baru" required>
                                </div>
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="password" name="password" class="form-control" placeholder="Buat password" required>
                                </div>
                                <div class="form-group">
                                    <label>Role / Otoritas Akses</label>
                                    <select name="role" class="form-control" required>
                                        <option value="admin">admin</option>
                                        <option value="super admin">super admin</option>
                                        <option value="siswa">siswa</option>
                                        <option value="Web Dev">Web Dev</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-secondary"><i data-lucide="user-plus"></i> Tambah Akun</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modal Edit User -->
                <div id="edit-user-modal" class="modal-overlay" style="display:none;">
                    <div class="modal-box glass-card">
                        <div class="flex-between" style="margin-bottom:18px;">
                            <h3>Edit Akun</h3>
                            <button class="btn-icon" id="close-edit-modal" title="Tutup"><i data-lucide="x"></i></button>
                        </div>
                        <form id="edit-user-form" method="POST">
                            <input type="hidden" name="user_id" id="edit-user-id">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="full_name" id="edit-full-name" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" name="username" id="edit-username" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role" id="edit-role" class="form-control">
                                    <option value="admin">admin</option>
                                    <option value="super admin">super admin</option>
                                    <option value="siswa">siswa</option>
                                    <option value="Web Dev">Web Dev</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Password Baru <small style="color:var(--text-muted);">(kosongkan jika tidak diubah)</small></label>
                                <input type="password" name="password" class="form-control" placeholder="Password baru...">
                            </div>
                            <div style="display:flex; gap:10px; justify-content:flex-end;">
                                <button type="button" class="btn" id="cancel-edit-modal" style="background:rgba(255,255,255,0.05); color:var(--text-muted);">Batal</button>
                                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
            <?php endif; ?>

        </div>
    </main>

    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
