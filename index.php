<?php
require_once('config/koneksi.php');

// 1. Ambil filter dari form
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$filter_kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : '';
$filter_tanggal = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : '';
$filter_nama = isset($_GET['nama']) ? mysqli_real_escape_string($conn, $_GET['nama']) : '';

// 2. Logika Pagination
$limit = 10; // Batas data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// 3. Bangun kondisi WHERE untuk filter (digunakan di 2 query)
$where_clause = " WHERE 1=1";
if (!empty($filter_status))   $where_clause .= " AND COALESCE(a.status, 'Menunggu') = '$filter_status'";
if (!empty($filter_kategori)) $where_clause .= " AND ia.id_kategori = '$filter_kategori'";
if (!empty($filter_tanggal))  $where_clause .= " AND DATE(ia.tanggal) = '$filter_tanggal'";
if (!empty($filter_nama))     $where_clause .= " AND s.nama LIKE '%$filter_nama%'";

// 4. Hitung Total Data (untuk tahu berapa jumlah halaman)
$query_count = "SELECT COUNT(*) AS total 
                FROM input_aspirasi ia 
                LEFT JOIN siswa s ON ia.nis = s.nis 
                LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi 
                $where_clause";
$result_count = mysqli_query($conn, $query_count);
$total_data = mysqli_fetch_assoc($result_count)['total'];
$total_page = ceil($total_data / $limit);

// 5. Query Utama dengan LIMIT dan OFFSET
$query = "SELECT 
            ia.id_pelaporan, ia.tanggal, s.nis, s.nama, s.kelas,
            k.id_kategori, k.ket_kategori, ia.lokasi, ia.ket as keterangan,
            COALESCE(a.status, 'Menunggu') as status, a.feedback, a.persetujuan_siswa
          FROM input_aspirasi ia
          LEFT JOIN siswa s ON ia.nis = s.nis
          LEFT JOIN kategori k ON ia.id_kategori = k.id_kategori
          LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
          $where_clause
          ORDER BY ia.tanggal DESC 
          LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// (Sisanya: Query Kategori, Statistik, dan Fungsi Helper tetap sama seperti kode kamu)
$query_kategori = "SELECT id_kategori, ket_kategori FROM kategori ORDER BY id_kategori ASC";
$result_kategori = mysqli_query($conn, $query_kategori);

$stats_query = "SELECT COUNT(*) as total,
                SUM(CASE WHEN COALESCE(a.status, 'Menunggu') = 'Menunggu' THEN 1 ELSE 0 END) as menunggu,
                SUM(CASE WHEN a.status = 'Proses' THEN 1 ELSE 0 END) as proses,
                SUM(CASE WHEN a.status = 'Selesai' THEN 1 ELSE 0 END) as selesai
                FROM input_aspirasi ia LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

function formatTanggal($tanggal) {
    if (empty($tanggal)) return '-';
    $bulan = array(1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des');
    $timestamp = strtotime($tanggal);
    return date('d', $timestamp) . ' ' . $bulan[date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function truncate($text, $length = 30) {
    if (empty($text)) return '-';
    return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiAspirasi - Sistem Aspirasi Siswa</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <span class="icon">📢</span>
                <span>SiAspirasi</span>
            </a>
            <div class="navbar-menu">
                <a href="login.php" class="btn btn-secondary btn-sm">Masuk</a>
                <a href="register.php" class="btn btn-primary btn-sm">Daftar</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" style="padding: 100px 0; text-align: center; background: linear-gradient(180deg, #f0fdfa 0%, #fff 100%);">
        <div class="container-sm">
            <div class="slide-up">
                <span class="badge badge-primary" style="margin-bottom: 16px;">✨ Platform Aspirasi Modern</span>
                <h1 style="font-size: 3rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 24px;">Suarakan Aspirasimu Untuk Sekolah Lebih Baik</h1>
                <p style="font-size: 1.25rem; color: var(--text-muted); margin-bottom: 40px; line-height: 1.6;">Sampaikan ide, keluhan, dan saranmu dengan mudah, transparan, dan terjamin kerahasiaannya demi kemajuan bersama.</p>
                <div style="display: flex; gap: 16px; justify-content: center;">
                    <a href="login.php" class="btn btn-primary btn-lg">🚀 Mulai Lapor</a>
                    <a href="#statistik" class="btn btn-secondary btn-lg">📊 Lihat Data</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <div class="container" style="margin-top: -40px; margin-bottom: 80px; position: relative; z-index: 10;">
        <div class="grid grid-cols-3">
            <div class="card card-compact text-center hover-card fade-in">
                <div class="stat-icon" style="margin: 0 auto 16px;">📝</div>
                <h3 style="font-size: 1.25rem; margin-bottom: 8px;">Mudah & Cepat</h3>
                <p class="text-muted">Desain simpel memudahkanmu mengirim laporan dalam hitungan detik tanpa ribet.</p>
            </div>
            <div class="card card-compact text-center hover-card fade-in" style="animation-delay: 0.1s;">
                <div class="stat-icon" style="margin: 0 auto 16px; background: #eff6ff; color: #0369a1;">🔒</div>
                <h3 style="font-size: 1.25rem; margin-bottom: 8px;">Aman & Rahasia</h3>
                <p class="text-muted">Data dirimu terlindungi. Sampaikan aspirasi tanpa rasa takut atau khawatir.</p>
            </div>
            <div class="card card-compact text-center hover-card fade-in" style="animation-delay: 0.2s;">
                <div class="stat-icon" style="margin: 0 auto 16px; background: #ecfdf5; color: #047857;">⚡</div>
                <h3 style="font-size: 1.25rem; margin-bottom: 8px;">Respon Kilat</h3>
                <p class="text-muted">Pantau status laporanmu secara real-time dan dapatkan tanggapan secepatnya.</p>
            </div>
        </div>
    </div>

    <!-- Statistics Section -->
    <div id="statistik" class="container" style="margin-bottom: 80px;">
        <div class="text-center" style="margin-bottom: 48px;">
            <p class="text-primary" style="font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">Transparansi Data</p>
            <h2 style="font-size: 2.25rem; font-weight: 700;">Statistik Laporan Terkini</h2>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card fade-in">
                <div class="stat-icon">📨</div>
                <div class="stat-number"><?php echo number_format($stats['total'] ?? 0); ?></div>
                <div class="stat-label">Total Masuk</div>
            </div>
            <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                <div class="stat-icon" style="background: #fff7ed; color: #c2410c;">⏳</div>
                <div class="stat-number text-warning"><?php echo number_format($stats['menunggu'] ?? 0); ?></div>
                <div class="stat-label">Menunggu Verifikasi</div>
            </div>
            <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                <div class="stat-icon" style="background: #eff6ff; color: #1d4ed8;">⚙️</div>
                <div class="stat-number text-primary"><?php echo number_format($stats['proses'] ?? 0); ?></div>
                <div class="stat-label">Sedang Diproses</div>
            </div>
            <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                <div class="stat-icon" style="background: #ecfdf5; color: #047857;">✅</div>
                <div class="stat-number text-success"><?php echo number_format($stats['selesai'] ?? 0); ?></div>
                <div class="stat-label">Telah Selesai</div>
            </div>
        </div>
    </div>

    <!-- Public Aspirations Table -->
    <div class="container" style="margin-bottom: 80px;">
        <div class="card" style="border: none; box-shadow: var(--shadow-xl); overflow: visible;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 4px;">🔍 Cari Aspirasi</h3>
                    <p class="text-muted">Telusuri riwayat aspirasi publik yang telah dikirimkan</p>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section" style="background: #f8fafc; padding: 24px; border-radius: 12px; margin-bottom: 32px; border: 1px solid #e2e8f0;">
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 16px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-size: 0.85rem;">Status Laporan</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="Menunggu" <?php echo $filter_status == 'Menunggu' ? 'selected' : ''; ?>>⏳ Menunggu</option>
                                <option value="Proses" <?php echo $filter_status == 'Proses' ? 'selected' : ''; ?>>⚙️ Diproses</option>
                                <option value="Selesai" <?php echo $filter_status == 'Selesai' ? 'selected' : ''; ?>>✅ Selesai</option>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-size: 0.85rem;">Kategori</label>
                            <select name="kategori" class="form-select">
                                <option value="">Semua Kategori</option>
                                <?php mysqli_data_seek($result_kategori, 0); ?>
                                <?php while($kat = mysqli_fetch_assoc($result_kategori)): ?>
                                    <option value="<?php echo $kat['id_kategori']; ?>" <?php echo $filter_kategori == $kat['id_kategori'] ? 'selected' : ''; ?>>
                                        <?php echo $kat['ket_kategori']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-size: 0.85rem;">Tanggal</label>
                            <input type="date" name="tanggal" class="form-input" value="<?php echo $filter_tanggal; ?>">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-size: 0.85rem;">Nama Siswa</label>
                            <input type="text" name="nama" class="form-input" placeholder="Cari nama..." value="<?php echo htmlspecialchars($filter_nama); ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 12px; justify-content: flex-end;">
                        <a href="landing_page.php" class="btn btn-secondary btn-sm" style="background: white;">🔄 Reset Filter</a>
                        <button type="submit" class="btn btn-primary btn-sm">🔍 Terapkan Filter</button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <table id="aspirasi-table">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 16px 24px; width: 60px;">No</th>
                            <th style="padding: 16px 24px;">Waktu</th>
                            <th style="padding: 16px 24px;">Pelapor</th>
                            <th style="padding: 16px 24px;">Kategori</th>
                            <th style="padding: 16px 24px;">Keterangan</th>
                            <th style="padding: 16px 24px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($result) > 0):
        // Nomor urut dinamis berdasarkan halaman
        $no = $offset + 1; 
        while($row = mysqli_fetch_assoc($result)):
                        ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 16px 24px; color: var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="padding: 16px 24px;">
                                    <div style="font-weight: 500;"><?php echo formatTanggal($row['tanggal']); ?></div>
                                    <div style="font-size: 0.85rem; color: var(--text-light);"><?php echo date('H:i', strtotime($row['tanggal'])); ?> WIB</div>
                                </td>
                                <td style="padding: 16px 24px;">
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($row['nama'] ?? '-'); ?></div>
                                    <div style="font-size: 0.85rem; color: var(--text-muted);">Kelas <?php echo htmlspecialchars($row['kelas'] ?? '-'); ?></div>
                                </td>
                                <td style="padding: 16px 24px;">
                                    <span class="badge badge-info" style="font-weight: 500;"><?php echo truncate($row['ket_kategori']); ?></span>
                                    <div style="font-size: 0.85rem; margin-top: 4px; color: var(--text-light);">📍 <?php echo htmlspecialchars($row['lokasi'] ?? '-'); ?></div>
                                </td>
                                <td style="padding: 16px 24px; max-width: 300px;">
                                    <p style="margin-bottom: 0; line-height: 1.5; color: var(--text-secondary-dark);"><?php echo truncate($row['keterangan'] ?? '-', 60); ?></p>
                                </td>
                                <td style="padding: 16px 24px;">
                                    <span class="badge badge-<?php echo strtolower($row['status']); ?>" style="padding: 6px 12px; font-size: 0.8rem;">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="6" style="padding: 40px; text-align: center;">
                                    <div class="empty-state">
                                        <div style="font-size: 3rem; margin-bottom: 16px;">📭</div>
                                        <h3 style="color: var(--text-main); margin-bottom: 8px;">Belum Ada Data</h3>
                                        <p style="color: var(--text-muted);">Tidak ada aspirasi yang sesuai dengan filter pencarianmu.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_page > 1): ?>
<div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0;">
    <p style="font-size: 0.9rem; color: var(--text-muted);">
        Menampilkan <strong><?= $offset + 1 ?></strong> - <strong><?= min($offset + $limit, $total_data) ?></strong> dari <strong><?= $total_data ?></strong> data
    </p>
    <div style="display: flex; gap: 8px;">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&status=<?= $filter_status ?>&kategori=<?= $filter_kategori ?>&tanggal=<?= $filter_tanggal ?>&nama=<?= $filter_nama ?>" class="btn btn-secondary btn-sm" style="background:white;">« Prev</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_page; $i++): ?>
            <a href="?page=<?= $i ?>&status=<?= $filter_status ?>&kategori=<?= $filter_kategori ?>&tanggal=<?= $filter_tanggal ?>&nama=<?= $filter_nama ?>" 
               class="btn btn-sm <?= ($i == $page) ? 'btn-primary' : 'btn-secondary' ?>" 
               style="<?= ($i != $page) ? 'background:white;' : '' ?>">
               <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($page < $total_page): ?>
            <a href="?page=<?= $page + 1 ?>&status=<?= $filter_status ?>&kategori=<?= $filter_kategori ?>&tanggal=<?= $filter_tanggal ?>&nama=<?= $filter_nama ?>" class="btn btn-secondary btn-sm" style="background:white;">Next »</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer" style="background: white; border-top: 1px solid #e2e8f0; padding: 40px 0; text-align: center;">
        <div class="container">
            <div style="margin-bottom: 16px; font-size: 1.5rem;">📢</div>
            <p style="font-weight: 600; color: var(--text-main); margin-bottom: 8px;">SiAspirasi - Sistem Aspirasi Siswa</p>
            <p style="font-size: 0.9rem; color: var(--text-muted);">&copy; <?php echo date('Y'); ?> All rights reserved. Dibuat dengan ❤️ untuk sekolah yang lebih baik.</p>
        </div>
    </footer>

    <script src="assets/app.js"></script>
</body>
</html>
<?php
mysqli_close($conn);
?>