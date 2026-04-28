<?php
session_start();
require_once "../config/koneksi.php";

// Check admin login - sesuaikan dengan session yang baru
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

// Get username from session
$admin_username = $_SESSION['admin'];

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

$total_query = $conn->query("SELECT COUNT(*) AS total FROM input_aspirasi");
$total_data = $total_query->fetch_assoc()['total'];
$total_page = ceil($total_data / $limit);

// Get aspirations data
$query = "
SELECT 
    ia.id_pelaporan,
    s.nis,
    s.nama,
    s.kelas,
    k.ket_kategori,
    ia.lokasi,
    ia.ket AS deskripsi,
    ia.tanggal,
    COALESCE(a.status,'Menunggu') AS status,
    COALESCE(a.feedback,'-') AS feedback,
    COALESCE(a.persetujuan_siswa, 'Belum') AS persetujuan_siswa,
    a.id_aspirasi
FROM input_aspirasi ia
LEFT JOIN siswa s ON s.nis = ia.nis
LEFT JOIN kategori k ON k.id_kategori = ia.id_kategori
LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
ORDER BY ia.id_pelaporan DESC
LIMIT $limit OFFSET $offset
";

$result = $conn->query($query);

if (!$result) {
    die("Error dalam eksekusi query: " . $conn->error);
}

// Statistics
$total_aspirasi = $total_data;
$total_menunggu = 0;
$total_proses = 0;
$total_selesai = 0;
$total_belum_disetujui = 0;

$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN COALESCE(a.status, 'Menunggu') = 'Menunggu' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN a.status = 'Proses' THEN 1 ELSE 0 END) as proses,
        SUM(CASE WHEN a.status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
        SUM(CASE WHEN a.feedback != '-' AND a.feedback IS NOT NULL AND a.persetujuan_siswa = 'Belum' THEN 1 ELSE 0 END) as belum_disetujui,
        SUM(CASE WHEN a.persetujuan_siswa = 'Tidak Setuju' THEN 1 ELSE 0 END) as ditolak
    FROM input_aspirasi ia
    LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$total_menunggu = $stats['menunggu'];
$total_proses = $stats['proses'];
$total_selesai = $stats['selesai'];
$total_belum_disetujui = $stats['belum_disetujui'];
$total_ditolak = $stats['ditolak']; // NEW: Total feedback yang ditolak
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SiAspirasi</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container fade-in" style="padding-top: 24px; padding-bottom: 40px;">
    
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div>
            <h1>📊 Dashboard Admin</h1>
            <p>Sistem Manajemen Aspirasi dan Keluhan Siswa</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if ($total_ditolak > 0): ?>
                <a href="" class="btn btn-danger" style="position: relative;">
                    🚨 Feedback Ditolak
                    <span style="position: absolute; top: -8px; right: -8px; background: #dc2626; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">
                        <?= $total_ditolak ?>
                    </span>
                </a>
            <?php endif; ?>
            <a href="../auth/logout.php" class="logout-btn">🚪 Logout</a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📄</div>
            <div class="stat-number"><?= $total_aspirasi ?></div>
            <div class="stat-label">Total Aspirasi</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff7ed; color:#c2410c;">⏳</div>
            <div class="stat-number text-warning"><?= $total_menunggu ?></div>
            <div class="stat-label">Menunggu</div>
            <?php if ($total_menunggu > 0): ?>
                <div class="stat-trend up">🔺 Perlu Ditindaklanjuti</div>
            <?php endif; ?>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#eff6ff; color:#1d4ed8;">🔄</div>
            <div class="stat-number text-primary"><?= $total_proses ?></div>
            <div class="stat-label">Sedang Diproses</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#ecfdf5; color:#047857;">✅</div>
            <div class="stat-number text-success"><?= $total_selesai ?></div>
            <div class="stat-label">Selesai</div>
        </div>
        <?php if ($total_belum_disetujui > 0): ?>
        <div class="stat-card" style="border-left: 4px solid var(--warning);">
            <div class="stat-icon" style="background:#fef2f2; color:#f59e0b;">🔔</div>
            <div class="stat-number text-warning"><?= $total_belum_disetujui ?></div>
            <div class="stat-label">Menunggu Persetujuan</div>
        </div>
        <?php endif; ?>
        
        <!-- NEW: Card untuk Feedback Ditolak -->
        <?php if ($total_ditolak > 0): ?>
        <div class="stat-card" style="border-left: 4px solid var(--danger); cursor: pointer;">
            <div class="stat-icon" style="background:#fef2f2; color:#dc2626;">🚨</div>
            <div class="stat-number text-danger"><?= $total_ditolak ?></div>
            <div class="stat-label">Feedback Ditolak</div>
            <div class="stat-trend up" style="color: #dc2626;">⚠️ Perlu Tindakan Segera</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Alert Notifications -->
    <?php if ($total_belum_disetujui > 0): ?>
    <div class="alert alert-warning">
        <span>⚠️</span>
        <span><strong>Perhatian:</strong> Ada <?= $total_belum_disetujui ?> feedback yang sudah dikirim namun belum disetujui oleh siswa.</span>
    </div>
    <?php endif; ?>
    
    

    <!-- Table Section -->
    <div class="card">
        <div class="d-flex justify-between align-center mb-3">
            <h3 class="card-title" style="margin: 0; padding: 0; border: none;">📋 Daftar Aspirasi Siswa</h3>
            <div class="search-box" style="max-width: 350px;">
                <input type="text" id="search-input" class="form-input" placeholder="Cari berdasarkan nama, kelas, kategori...">
            </div>
        </div>

        <div class="table-container">
            <table id="aspirasi-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th style="width: 100px;">Tanggal</th>
                        <th style="width: 150px;">Nama Siswa</th>
                        <th style="width: 120px;">Kelas</th>
                        <th style="width: 120px;">Kategori</th>
                        <th style="width: 110px;">Status</th>
                        <th style="width: 130px;">Persetujuan</th>
                        <th style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php $no = $total_data - ($page - 1) * $limit;?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php 
                            // Highlight untuk feedback yang ditolak (merah)
                            if ($row['persetujuan_siswa'] == 'Tidak Setuju') {
                                $row_style = 'style="background-color: #fef2f2; border-left: 3px solid #dc2626;"';
                            }
                            // Highlight untuk menunggu persetujuan (kuning)
                            elseif ($row['feedback'] != '-' && $row['persetujuan_siswa'] == 'Belum') {
                                $row_style = 'style="background-color: #fff7ed;"';
                            }
                            else {
                                $row_style = '';
                            }
                        ?>
                        <tr <?= $row_style ?>>
                            <td><?= $no--; ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                            <td><strong><?= htmlspecialchars($row['nama'] ?? '-') ?></strong></td>
                            <td><?= htmlspecialchars($row['kelas'] ?? '-') ?></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($row['ket_kategori'] ?? '-') ?></span></td>
                            <td>
                                <span class="badge badge-<?= strtolower($row['status'] == 'Diproses' ? 'proses' : $row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if($row['persetujuan_siswa'] == 'Setuju'): ?>
                                    <span class="badge badge-success">✓ Setuju</span>
                                <?php elseif($row['persetujuan_siswa'] == 'Tidak Setuju'): ?>
                                    <span class="badge badge-danger">✗ Ditolak</span>
                                <?php elseif($row['feedback'] != '-'): ?>
                                    <span class="badge badge-warning">⏳ Menunggu</span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['persetujuan_siswa'] == 'Tidak Setuju'): ?>
                                    <a href="detail_aspirasi.php?id_pelaporan=<?= $row['id_pelaporan'] ?>" class="btn btn-danger btn-sm">
                                        🚨 Perbaiki
                                    </a>
                                <?php else: ?>
                                    <a href="detail_aspirasi.php?id_pelaporan=<?= $row['id_pelaporan'] ?>" class="btn btn-primary btn-sm">
                                        📝 Proses
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon">📭</div>
                                <h3>Belum ada data aspirasi</h3>
                                <p>Silakan tunggu aspirasi dari siswa.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_page > 1): ?>
            <div class="pagination-wrapper">
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $total_page; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

</div>

<script src="../assets/app.js"></script>
<script>
// Live Search
document.getElementById('search-input').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const table = document.getElementById('aspirasi-table');
    const rows = table.querySelectorAll('tbody tr');
    
    let visibleCount = 0;
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const isVisible = text.includes(filter);
        row.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
    });
    
    // Show message if no results
    if (visibleCount === 0 && filter !== '') {
        rows.forEach(row => row.style.display = '');
        if (typeof Toast !== 'undefined') {
            Toast.show('Tidak ada hasil yang cocok dengan pencarian "' + filter + '"', 'info', 2000);
        }
    }
});
</script>

</body>
</html>