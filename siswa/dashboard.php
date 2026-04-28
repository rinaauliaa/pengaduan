<?php
session_start();
include "../config/koneksi.php";

// =====================================================
// 1. PROTEKSI LOGIN - HANYA SISWA YANG BISA AKSES
// =====================================================
if (!isset($_SESSION['siswa'])) {
    header("Location: ../index.php");
    exit;
}

$success = "";
$error = "";
$nama  = $_SESSION['siswa']['nama'];
$nis   = $_SESSION['siswa']['nis'];
$kelas = $_SESSION['siswa']['kelas'];

// =====================================================
// 2. PAGINATION
// =====================================================
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

$total_query = $conn->prepare("SELECT COUNT(*) AS total FROM input_aspirasi WHERE nis = ?");
$total_query->bind_param("i", $nis);
$total_query->execute();
$total_data = $total_query->get_result()->fetch_assoc()['total'];
$total_page = ceil($total_data / $limit);
$total_query->close();

// =====================================================
// 3. PROSES PERSETUJUAN FEEDBACK DARI ADMIN
// =====================================================
if (isset($_POST['setuju_feedback'])) {
    $id_aspirasi = (int)$_POST['id_aspirasi'];
    
    // Validasi: Pastikan aspirasi ini milik siswa yang login
    $check_owner = $conn->prepare("SELECT id_pelaporan FROM input_aspirasi WHERE id_pelaporan = ? AND nis = ?");
    $check_owner->bind_param("ii", $id_aspirasi, $nis);
    $check_owner->execute();
    
    if ($check_owner->get_result()->num_rows > 0) {
        // Update persetujuan jadi "Setuju" DAN status otomatis jadi "Selesai"
        $persetujuan = 'Setuju';
        $status = 'Selesai';
        
        // Update dengan timestamp
        $stmt_setuju = $conn->prepare("UPDATE aspirasi SET persetujuan_siswa = ?, status = ?, tanggal_persetujuan = NOW() WHERE id_aspirasi = ?");
        $stmt_setuju->bind_param("ssi", $persetujuan, $status, $id_aspirasi);
        
        if ($stmt_setuju->execute()) {
            $_SESSION['temp_success'] = "Terima kasih! Anda telah menyetujui feedback dari admin. Status otomatis diubah menjadi Selesai.";
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Gagal memproses persetujuan: " . $conn->error;
        }
        $stmt_setuju->close();
    } else {
        $error = "Data tidak valid!";
    }
    $check_owner->close();
}

// =====================================================
// 3B. PROSES TIDAK SETUJU FEEDBACK DARI ADMIN
// =====================================================
if (isset($_POST['tidak_setuju_feedback'])) {
    $id_aspirasi = (int)$_POST['id_aspirasi'];
    $catatan_siswa = isset($_POST['catatan_siswa']) ? htmlspecialchars(trim($_POST['catatan_siswa'])) : '';
    
    // Validasi: Catatan wajib diisi
    if (empty($catatan_siswa)) {
        $_SESSION['temp_error'] = "Alasan tidak setuju wajib diisi! Mohon jelaskan mengapa Anda tidak setuju dengan feedback.";
        header("Location: dashboard.php");
        exit;
    }
    
    // Validasi minimal karakter
    if (strlen($catatan_siswa) < 5) {
        $_SESSION['temp_error'] = "Alasan terlalu singkat! Mohon jelaskan dengan lebih detail (minimal 5 karakter).";
        header("Location: dashboard.php");
        exit;
    }
    
    // Validasi: Pastikan aspirasi ini milik siswa yang login
    $check_owner = $conn->prepare("SELECT id_pelaporan FROM input_aspirasi WHERE id_pelaporan = ? AND nis = ?");
    $check_owner->bind_param("ii", $id_aspirasi, $nis);
    $check_owner->execute();
    
    if ($check_owner->get_result()->num_rows > 0) {
        // Update persetujuan jadi "Tidak Setuju" DAN status tetap "Proses"
        // Feedback dikembalikan ke admin untuk revisi
        $persetujuan = 'Tidak Setuju';
        $status = 'Proses';
        
        // Update dengan catatan siswa dan timestamp
        $stmt_tidak_setuju = $conn->prepare("UPDATE aspirasi SET persetujuan_siswa = ?, status = ?, catatan_siswa = ?, tanggal_persetujuan = NOW() WHERE id_aspirasi = ?");
        $stmt_tidak_setuju->bind_param("sssi", $persetujuan, $status, $catatan_siswa, $id_aspirasi);
        
        if ($stmt_tidak_setuju->execute()) {
            $_SESSION['temp_success'] = "Alasan Anda telah dikirim. Admin akan menerima notifikasi dan memberikan feedback baru yang lebih sesuai.";
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Gagal memproses: " . $conn->error;
        }
        $stmt_tidak_setuju->close();
    } else {
        $error = "Data tidak valid!";
    }
    $check_owner->close();
}

// =====================================================
// 4. PROSES KIRIM ASPIRASI BARU
// =====================================================
if (isset($_POST['kirim_aspirasi'])) {
    $id_kategori = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : 0;
    $lokasi = isset($_POST['lokasi']) ? htmlspecialchars(trim($_POST['lokasi'])) : '';
    $ket = isset($_POST['ket']) ? htmlspecialchars(trim($_POST['ket'])) : '';

    // Validasi input
    if (empty($id_kategori) || empty($lokasi) || empty($ket)) {
        $error = "Semua field wajib diisi!";
    } else {
        // Validasi kategori ada di database
        $check_kategori = $conn->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ?");
        $check_kategori->bind_param("i", $id_kategori);
        $check_kategori->execute();
        
        if ($check_kategori->get_result()->num_rows == 0) {
            $error = "Kategori tidak valid!";
        } else {
            // Mulai transaksi database
            $conn->begin_transaction();
            
            try {
                // STEP 1: Insert ke tabel input_aspirasi
                $stmt = $conn->prepare("INSERT INTO input_aspirasi (nis, id_kategori, lokasi, ket, tanggal) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("iiss", $nis, $id_kategori, $lokasi, $ket);
                
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menyimpan data: " . $stmt->error);
                }
                
                // Ambil ID yang baru di-insert
                $id_pelaporan_baru = $stmt->insert_id;
                $stmt->close();
                
                // STEP 2: Insert ke tabel aspirasi
                $persetujuan_default = 'Belum';
                $status_default = 'Menunggu';
                $feedback_default = 'Menunggu konfirmasi admin';
                
                $stmt_asp = $conn->prepare("INSERT INTO aspirasi (id_aspirasi, status, id_kategori, feedback, persetujuan_siswa) VALUES (?, ?, ?, ?, ?)");
                $stmt_asp->bind_param("isiss", $id_pelaporan_baru, $status_default, $id_kategori, $feedback_default, $persetujuan_default);
                
                if (!$stmt_asp->execute()) {
                    throw new Exception("Gagal membuat status aspirasi: " . $stmt_asp->error);
                }
                $stmt_asp->close();
                
                // Commit - Semua berhasil!
                $conn->commit();
                
                // Set pesan sukses dan refresh halaman
                $_SESSION['temp_success'] = "Aspirasi berhasil dikirim dengan ID: " . $id_pelaporan_baru;
                header("Location: dashboard.php");
                exit;
                
            } catch (Exception $e) {
                // Rollback jika ada error
                $conn->rollback();
                $error = $e->getMessage();
                error_log("Error insert aspirasi: " . $e->getMessage());
            }
        }
        $check_kategori->close();
    }
}

// Ambil pesan sukses/error dari session (jika ada redirect)
if (isset($_SESSION['temp_success'])) {
    $success = $_SESSION['temp_success'];
    unset($_SESSION['temp_success']);
}

if (isset($_SESSION['temp_error'])) {
    $error = $_SESSION['temp_error'];
    unset($_SESSION['temp_error']);
}

// =====================================================
// 5. AMBIL DATA KATEGORI UNTUK DROPDOWN
// =====================================================
$kategori_query = $conn->query("SELECT * FROM kategori ORDER BY ket_kategori ASC");

// =====================================================
// 6. AMBIL RIWAYAT ASPIRASI SISWA
// =====================================================
$query_riwayat = "
    SELECT 
        ia.id_pelaporan, 
        k.ket_kategori, 
        ia.lokasi, 
        ia.ket AS deskripsi, 
        ia.tanggal, 
        COALESCE(a.status, 'Menunggu') AS status, 
        COALESCE(a.feedback, '-') AS feedback, 
        COALESCE(a.persetujuan_siswa, 'Belum') AS persetujuan_siswa,
        a.catatan_siswa,
        a.tanggal_persetujuan
    FROM input_aspirasi ia 
    LEFT JOIN kategori k ON k.id_kategori = ia.id_kategori 
    LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi 
    WHERE ia.nis = ? 
    ORDER BY ia.id_pelaporan DESC 
    LIMIT ? OFFSET ?
";

$stmt_riwayat = $conn->prepare($query_riwayat);
$stmt_riwayat->bind_param("iii", $nis, $limit, $offset);
$stmt_riwayat->execute();
$result_riwayat = $stmt_riwayat->get_result();

// =====================================================
// 7. STATISTIK PERSONAL
// =====================================================
$stats_query = "
    SELECT 
        COUNT(*) as total, 
        SUM(CASE WHEN COALESCE(a.status, 'Menunggu') = 'Menunggu' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN a.status = 'Proses' THEN 1 ELSE 0 END) as proses,
        SUM(CASE WHEN a.status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
        SUM(CASE WHEN a.feedback IS NOT NULL 
                 AND a.feedback != '-' 
                 AND a.feedback != 'Menunggu konfirmasi admin' 
                 AND a.feedback != ''
                 AND a.persetujuan_siswa = 'Belum' THEN 1 ELSE 0 END) as butuh_persetujuan,
        SUM(CASE WHEN a.persetujuan_siswa = 'Tidak Setuju' THEN 1 ELSE 0 END) as tidak_disetujui
    FROM input_aspirasi ia 
    LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi 
    WHERE ia.nis = ?
";

$stmt_stats = $conn->prepare($stats_query);
$stmt_stats->bind_param("i", $nis);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
$stmt_stats->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - SiAspirasi</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        /* Modal Overlay - FULL SCREEN FIXED */
        .modal-overlay {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(5px);
        }
        
        .modal-overlay.show {
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Modal Content Box */
        .modal-box {
            background-color: #ffffff;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
        }
        
        .modal-header {
            padding: 24px 28px;
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            position: relative;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-close {
            position: absolute;
            right: 20px;
            top: 20px;
            color: white;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.3s;
            line-height: 1;
        }
        
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 28px;
        }
        
        .info-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            color: #78350f;
            line-height: 1.6;
        }
        
        .modal-body textarea {
            width: 100%;
            min-height: 140px;
            padding: 14px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.6;
            resize: vertical;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .modal-body textarea:focus {
            outline: none;
            border-color: #dc2626;
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }
        
        .char-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            gap: 12px;
        }
        
        .char-info small {
            font-size: 12px;
            color: #6b7280;
        }
        
        .char-count {
            font-weight: 700;
            font-size: 13px;
            padding: 4px 10px;
            border-radius: 6px;
            background: #f3f4f6;
            color: #374151;
        }
        
        .char-count.warning {
            color: #f59e0b;
            background: #fef3c7;
        }
        
        .char-count.danger {
            color: #dc2626;
            background: #fee2e2;
        }
        
        .char-count.success {
            color: #059669;
            background: #d1fae5;
        }
        
        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding: 0 28px 28px;
        }
        
        .modal-footer .btn {
            padding: 11px 24px;
            font-size: 14.5px;
            font-weight: 600;
        }
        
        /* Prevent body scroll when modal open */
        body.modal-open {
            overflow: hidden;
        }
    </style>
</head>
<body>

<div class="container fade-in" style="padding-top: 24px; padding-bottom: 40px;">
    
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div>
            <p class="welcome-message">Selamat datang,</p>
            <h1><?= htmlspecialchars($nama) ?></h1>
            <p><?= htmlspecialchars($kelas) ?> • NIS: <?= htmlspecialchars($nis) ?></p>
        </div>
        <a href="../auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <!-- Alert Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success">
            <span>✅</span>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <span>❌</span>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if (isset($stats['butuh_persetujuan']) && $stats['butuh_persetujuan'] > 0): ?>
        <div class="alert alert-warning">
            <span>⚠️</span>
            <span><strong>Notifikasi:</strong> Ada <?= $stats['butuh_persetujuan'] ?> feedback dari admin yang menunggu persetujuan Anda!</span>
        </div>
    <?php endif; ?>

    <?php if (isset($stats['tidak_disetujui']) && $stats['tidak_disetujui'] > 0): ?>
        <div class="alert alert-info">
            <span>ℹ️</span>
            <span><strong>Info:</strong> Ada <?= $stats['tidak_disetujui'] ?> aspirasi yang Anda tidak setujui feedbacknya. Menunggu feedback baru dari admin.</span>
        </div>
    <?php endif; ?>

    <!-- Personal Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📄</div>
            <div class="stat-number"><?= $stats['total'] ?></div>
            <div class="stat-label">Total Aspirasi</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #fff7ed; color: #c2410c;">⏳</div>
            <div class="stat-number text-warning"><?= $stats['menunggu'] ?></div>
            <div class="stat-label">Menunggu</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #eff6ff; color: #1d4ed8;">🔄</div>
            <div class="stat-number text-primary"><?= $stats['proses'] ?></div>
            <div class="stat-label">Diproses</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #ecfdf5; color: #047857;">✅</div>
            <div class="stat-number text-success"><?= $stats['selesai'] ?></div>
            <div class="stat-label">Selesai</div>
        </div>
    </div>

    <!-- Form Kirim Aspirasi Baru -->
    <div class="card">
        <h3 class="card-title">📝 Kirim Aspirasi Baru</h3>
        
        <form method="POST" action="" id="form-aspirasi">
            <div class="grid grid-cols-3">
                <div class="form-group">
                    <label for="id_kategori" class="form-label">Kategori</label>
                    <select name="id_kategori" id="id_kategori" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php 
                        if ($kategori_query && $kategori_query->num_rows > 0):
                            while($k = $kategori_query->fetch_assoc()): 
                        ?>
                            <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['ket_kategori']) ?></option>
                        <?php 
                            endwhile;
                        endif;
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="lokasi" class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" id="lokasi" class="form-input" required 
                           placeholder="Contoh: Kantin, Ruang Kelas X-1" maxlength="50">
                </div>
                
                <div class="form-group">
                    <label for="ket" class="form-label">Deskripsi</label>
                    <input type="text" name="ket" id="ket" class="form-input" required 
                           placeholder="Jelaskan masalah Anda..." maxlength="50">
                </div>
            </div>
            
            <button type="submit" name="kirim_aspirasi" class="btn btn-primary">📤 Kirim Aspirasi</button>
        </form>
    </div>

    <!-- Tabel Riwayat Aspirasi -->
    <div class="card">
        <div class="d-flex justify-between align-center mb-3">
            <h3 class="card-title" style="margin: 0; padding: 0; border: none;">📋 Riwayat Aspirasi Saya</h3>
            <div class="search-box" style="max-width: 300px;">
                <input type="text" id="search-input" class="form-input" placeholder="Cari aspirasi...">
            </div>
        </div>

        <div class="table-container">
            <table id="aspirasi-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Deskripsi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Feedback</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_riwayat->num_rows > 0): ?>
                        <?php while ($row = $result_riwayat->fetch_assoc()): ?>
                            <?php 
                                // Cek apakah ada feedback ASLI dari admin (bukan feedback default)
                                $feedback_default = array('-', 'Menunggu konfirmasi admin', '');
                                $feedback_dari_admin = !in_array($row['feedback'], $feedback_default);
                                
                                // Tombol Setuju/Tidak Setuju hanya muncul jika:
                                // 1. Ada feedback ASLI dari admin (bukan default)
                                // 2. Belum disetujui oleh siswa
                                $ada_feedback_baru = ($feedback_dari_admin && $row['persetujuan_siswa'] == 'Belum');
                                
                                // Highlight row jika ada feedback baru
                                $row_style = $ada_feedback_baru ? 'style="background-color: #fff7ed;"' : '';
                            ?>
                            <tr <?= $row_style ?>>
                                <!-- Kolom ID -->
                                <td><?= $row['id_pelaporan'] ?></td>
                                
                                <!-- Kolom Kategori -->
                                <td>
                                    <span class="badge badge-info">
                                        <?= htmlspecialchars($row['ket_kategori']) ?>
                                    </span>
                                </td>
                                
                                <!-- Kolom Lokasi -->
                                <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                
                                <!-- Kolom Deskripsi -->
                                <td><?= htmlspecialchars($row['deskripsi']) ?></td>
                                
                                <!-- Kolom Tanggal -->
                                <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                                
                                <!-- Kolom Status -->
                                <td>
                                    <span class="badge badge-<?= strtolower($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                
                                <!-- Kolom Feedback -->
                                <td>
                                    <?= htmlspecialchars($row['feedback']) ?>
                                    <?php if ($row['persetujuan_siswa'] == 'Tidak Setuju' && !empty($row['catatan_siswa'])): ?>
                                        <br><small style="color: #dc2626;"><strong>Catatan Anda:</strong> <?= htmlspecialchars($row['catatan_siswa']) ?></small>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Kolom Aksi -->
                                <td>
                                    <?php if ($ada_feedback_baru): ?>
                                        <!-- Ada feedback baru yang belum disetujui → Tampilkan tombol Setuju & Tidak Setuju -->
                                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="id_aspirasi" value="<?= $row['id_pelaporan'] ?>">
                                                <button type="submit" name="setuju_feedback" class="btn btn-success btn-sm" 
                                                        onclick="return confirm('Apakah Anda setuju dengan feedback yang diberikan admin?')">
                                                    ✓ Setuju
                                                </button>
                                            </form>
                                            
                                            <button type="button" class="btn btn-danger btn-sm" 
                                                    onclick="openModal(<?= $row['id_pelaporan'] ?>)">
                                                ✗ Tidak Setuju
                                            </button>
                                        </div>
                                        
                                    <?php elseif ($row['persetujuan_siswa'] == 'Setuju'): ?>
                                        <!-- Sudah disetujui → Tampilkan badge "Telah Disetujui" -->
                                        <span class="badge badge-success">✓ Telah Disetujui</span>
                                        <?php if ($row['tanggal_persetujuan']): ?>
                                            <br><small style="color: #6b7280;"><?= date('d/m/Y H:i', strtotime($row['tanggal_persetujuan'])) ?></small>
                                        <?php endif; ?>
                                        
                                    <?php elseif ($row['persetujuan_siswa'] == 'Tidak Setuju'): ?>
                                        <!-- Tidak disetujui → Tampilkan badge "Tidak Disetujui" -->
                                        <span class="badge badge-danger">✗ Tidak Disetujui</span>
                                        <?php if ($row['tanggal_persetujuan']): ?>
                                            <br><small style="color: #6b7280;"><?= date('d/m/Y H:i', strtotime($row['tanggal_persetujuan'])) ?></small>
                                        <?php endif; ?>
                                        
                                    <?php else: ?>
                                        <!-- Belum ada feedback atau tidak perlu aksi → Tampilkan tanda strip -->
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-state-icon">📭</div>
                                    <h3>Belum ada aspirasi</h3>
                                    <p>Anda belum pernah mengirim aspirasi. Kirim aspirasi pertama Anda sekarang!</p>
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
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>">« Prev</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_page; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_page): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>">Next »</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Tidak Setuju (FIXED VERSION) -->
<div id="modalReject" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3>❌ Tidak Setuju dengan Feedback</h3>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        
        <form method="POST" action="" id="formReject">
            <div class="modal-body">
                <div class="info-box">
                    <strong>⚠️ Penting:</strong> Admin akan menerima notifikasi dan memberikan feedback baru. Berikan alasan yang jelas!
                </div>
                
                <div class="form-group">
                    <label for="catatanSiswa" class="form-label">
                        Alasan Tidak Setuju <span style="color: red;">*</span>
                    </label>
                    <textarea name="catatan_siswa" id="catatanSiswa" 
                              required
                              placeholder="Jelaskan mengapa Anda tidak setuju..."
                              maxlength="500"></textarea>
                    <div class="char-info">
                        <small>💡 <strong>Minimal 5 karakter</strong> untuk memastikan alasan Anda jelas.</small>
                        <span id="charCount" class="char-count">0/500</span>
                    </div>
                </div>
                
                <input type="hidden" name="id_aspirasi" id="modalIdAspirasi">
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    Batal
                </button>
                <button type="submit" name="tidak_setuju_feedback" class="btn btn-danger" id="btnSubmit">
                    Kirim Alasan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal Functions
function openModal(id) {
    document.getElementById('modalIdAspirasi').value = id;
    document.getElementById('catatanSiswa').value = '';
    document.getElementById('charCount').textContent = '0/500';
    document.getElementById('charCount').className = 'char-count';
    document.getElementById('btnSubmit').disabled = true;
    document.getElementById('modalReject').classList.add('show');
    document.body.classList.add('modal-open');
}

function closeModal() {
    document.getElementById('modalReject').classList.remove('show');
    document.body.classList.remove('modal-open');
    document.getElementById('catatanSiswa').value = '';
}

// Close when clicking outside modal box
document.getElementById('modalReject').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Character counter with validation
document.getElementById('catatanSiswa').addEventListener('input', function() {
    const length = this.value.length;
    const counter = document.getElementById('charCount');
    const submitBtn = document.getElementById('btnSubmit');
    
    counter.textContent = length + '/500';
    counter.className = 'char-count';
    
    if (length === 0) {
        submitBtn.disabled = true;
    } else if (length < 5) {
        counter.classList.add('danger');
        submitBtn.disabled = true;
    } else if (length >= 450) {
        counter.classList.add('warning');
        submitBtn.disabled = false;
    } else {
        counter.classList.add('success');
        submitBtn.disabled = false;
    }
});

// Form validation
document.getElementById('formReject').addEventListener('submit', function(e) {
    const catatan = document.getElementById('catatanSiswa').value.trim();
    
    if (catatan.length === 0) {
        e.preventDefault();
        alert('❌ Alasan tidak setuju wajib diisi!');
        return false;
    }
    
    if (catatan.length < 5) {
        e.preventDefault();
        alert('❌ Alasan terlalu singkat! Mohon jelaskan dengan lebih detail (minimal 5 karakter).');
        return false;
    }
    
    if (!confirm('Apakah Anda yakin tidak setuju dengan feedback ini?\n\nAlasan Anda akan dikirim ke admin.')) {
        e.preventDefault();
        return false;
    }
});

// Live Search
document.getElementById('search-input').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const table = document.getElementById('aspirasi-table');
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});

// Form Validation
document.getElementById('form-aspirasi').addEventListener('submit', function(e) {
    const kategori = document.getElementById('id_kategori').value;
    const lokasi = document.getElementById('lokasi').value.trim();
    const ket = document.getElementById('ket').value.trim();
    
    if (!kategori || !lokasi || !ket) {
        e.preventDefault();
        alert('Semua field wajib diisi!');
        return false;
    }
});

// Auto hide alerts
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

</body>
</html>
<?php
$stmt_riwayat->close();
$conn->close();
?>