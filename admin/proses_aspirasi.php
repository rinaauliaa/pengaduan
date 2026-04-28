<?php
session_start();
include "../config/koneksi.php";

// =====================================================
// PROTEKSI: Pastikan yang akses adalah ADMIN
// =====================================================
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

// =====================================================
// AMBIL ID PELAPORAN DARI URL
// =====================================================
$id_pelaporan = isset($_GET['id_pelaporan']) ? (int)$_GET['id_pelaporan'] : 0;

if ($id_pelaporan <= 0) {
    echo "<script>alert('ID Pelaporan tidak valid!'); window.location.href='dashboard.php';</script>";
    exit;
}

// =====================================================
// AMBIL DATA ASPIRASI DARI DATABASE
// =====================================================
$sql = "
    SELECT 
        ia.*, 
        s.nama AS nama_siswa,
        s.kelas, 
        k.ket_kategori,
        a.status AS status_sekarang,
        a.feedback AS feedback_sekarang,
        a.persetujuan_siswa
    FROM input_aspirasi ia
    LEFT JOIN siswa s ON s.nis = ia.nis
    LEFT JOIN kategori k ON k.id_kategori = ia.id_kategori
    LEFT JOIN aspirasi a ON a.id_aspirasi = ia.id_pelaporan
    WHERE ia.id_pelaporan = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_pelaporan);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Laporan tidak ditemukan!'); window.location.href='dashboard.php';</script>";
    exit;
}

$data = $result->fetch_assoc();
$stmt->close();

// =====================================================
// PROSES SUBMIT FORM (INSERT atau UPDATE)
// =====================================================
if (isset($_POST['submit'])) {
    $feedback = trim($_POST['feedback']);
    $id_kategori = $data['id_kategori'];

    // Validasi feedback tidak boleh kosong
    if (empty($feedback)) {
        echo "<script>alert('Feedback wajib diisi!'); history.back();</script>";
        exit;
    }

    // LOGIKA STATUS OTOMATIS:
    // Admin hanya kasih feedback, status otomatis jadi "Proses"
    $status_otomatis = 'Proses';

    // CEK: Apakah data sudah ada di tabel aspirasi?
    $check_sql = "SELECT id_aspirasi FROM aspirasi WHERE id_aspirasi = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id_pelaporan);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $check_stmt->close();

    if ($check_result->num_rows > 0) {
        // ==========================================
        // DATA SUDAH ADA → UPDATE
        // ==========================================
        $update_sql = "
            UPDATE aspirasi 
            SET 
                status = ?, 
                feedback = ?, 
                id_kategori = ?,
                persetujuan_siswa = 'Belum'
            WHERE id_aspirasi = ?
        ";
        
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssii", $status_otomatis, $feedback, $id_kategori, $id_pelaporan);
        
        if ($update_stmt->execute()) {
            echo "<script>
                alert('Feedback berhasil disimpan! Status otomatis diubah menjadi PROSES.');
                window.location.href = 'dashboard.php';
            </script>";
            exit;
        } else {
            echo "<script>
                alert('Gagal update data: " . $conn->error . "');
                history.back();
            </script>";
            exit;
        }
        $update_stmt->close();
        
    } else {
        // ==========================================
        // DATA BELUM ADA → INSERT
        // ==========================================
        $insert_sql = "
            INSERT INTO aspirasi (id_aspirasi, id_kategori, status, feedback, persetujuan_siswa) 
            VALUES (?, ?, ?, ?, 'Belum')
        ";
        
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iiss", $id_pelaporan, $id_kategori, $status_otomatis, $feedback);
        
        if ($insert_stmt->execute()) {
            echo "<script>
                alert('Feedback berhasil disimpan! Status otomatis diubah menjadi PROSES.');
                window.location.href = 'dashboard.php';
            </script>";
            exit;
        } else {
            echo "<script>
                alert('Gagal menyimpan data: " . $conn->error . "');
                history.back();
            </script>";
            exit;
        }
        $insert_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Aspirasi - Admin</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container" style="padding-top: 24px; padding-bottom: 40px;">
    
    <!-- Header -->
    <div class="dashboard-header">
        <div>
            <h1>📝 Proses Aspirasi</h1>
            <p>ID Pelaporan: #<?= htmlspecialchars($data['id_pelaporan']) ?></p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <!-- Detail Aspirasi -->
    <div class="card">
        <h3 class="card-title">📋 Detail Laporan</h3>
        
        <div class="grid grid-cols-2" style="gap: 20px;">
            <div>
                <p><strong>Nama Siswa:</strong></p>
                <p><?= htmlspecialchars($data['nama_siswa'] ?? '-') ?></p>
            </div>
            <div>
                <p><strong>NIS:</strong></p>
                <p><?= htmlspecialchars($data['nis']) ?></p>
            </div>
            <div>
                <p><strong>Kelas:</strong></p>
                <p><?= htmlspecialchars($data['kelas'] ?? '-') ?></p>
            </div>
            <div>
                <p><strong>Kategori:</strong></p>
                <p><span class="badge badge-info"><?= htmlspecialchars($data['ket_kategori']) ?></span></p>
            </div>
            <div>
                <p><strong>Lokasi:</strong></p>
                <p><?= htmlspecialchars($data['lokasi']) ?></p>
            </div>
            <div>
                <p><strong>Tanggal Laporan:</strong></p>
                <p><?= date('d/m/Y H:i', strtotime($data['tanggal'])) ?></p>
            </div>
            <div style="grid-column: span 2;">
                <p><strong>Deskripsi Masalah:</strong></p>
                <p style="padding: 10px; background: #f5f5f5; border-radius: 5px;">
                    <?= nl2br(htmlspecialchars($data['ket'])) ?>
                </p>
            </div>
        </div>

        <?php if ($data['status_sekarang']): ?>
            <div style="margin-top: 20px; padding: 15px; background: #fff7ed; border-left: 4px solid #f59e0b; border-radius: 5px;">
                <p><strong>⚠️ Status Saat Ini:</strong></p>
                <p>Status: <span class="badge badge-<?= strtolower($data['status_sekarang']) ?>"><?= htmlspecialchars($data['status_sekarang']) ?></span></p>
                <p>Feedback: <?= htmlspecialchars($data['feedback_sekarang']) ?></p>
                <?php if ($data['persetujuan_siswa'] == 'Setuju'): ?>
                    <p>✅ <strong>Siswa telah menyetujui feedback ini</strong></p>
                <?php elseif ($data['persetujuan_siswa'] == 'Belum' && $data['feedback_sekarang'] != '-'): ?>
                    <p>⏳ <strong>Menunggu persetujuan siswa</strong></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Form Proses -->
    <div class="card">
        <h3 class="card-title">✏️ Beri Feedback ke Siswa</h3>
        
        <div style="padding: 15px; background: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 5px; margin-bottom: 20px;">
            <p style="margin: 0; color: #1e40af;">
                <strong>ℹ️ Informasi:</strong> Status akan otomatis berubah menjadi <strong>"PROSES"</strong> setelah Anda memberikan feedback. 
                Status akan menjadi <strong>"SELESAI"</strong> setelah siswa menyetujui feedback Anda.
            </p>
        </div>
        
        <form method="POST" action="" id="form-proses">
            <div class="form-group">
                <label for="feedback" class="form-label">Feedback / Keterangan <span style="color:red;">*</span></label>
                <textarea name="feedback" id="feedback" class="form-input" rows="6" required
                          placeholder="Berikan feedback atau keterangan terkait aspirasi siswa ini..."><?= htmlspecialchars($data['feedback_sekarang'] ?? '') ?></textarea>
                <small style="color: #666;">
                    Contoh: "AC sudah diperbaiki", "Sedang dalam proses pengadaan", "Masalah sudah teratasi"
                </small>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="submit" class="btn btn-primary">
                    💾 <?= $data['status_sekarang'] ? 'Update Feedback' : 'Kirim Feedback' ?>
                </button>
                <a href="dashboard.php" class="btn btn-secondary">❌ Batal</a>
            </div>
        </form>
    </div>

</div>

<script>
// Konfirmasi sebelum submit
document.getElementById('form-proses').addEventListener('submit', function(e) {
    const feedback = document.getElementById('feedback').value.trim();
    
    if (!feedback) {
        e.preventDefault();
        alert('Feedback wajib diisi!');
        return false;
    }
    
    const action = <?= $data['status_sekarang'] ? '"UPDATE"' : '"KIRIM"' ?>;
    const confirmMsg = `Apakah Anda yakin ingin ${action} feedback ini?\n\nFeedback: ${feedback}\n\nStatus akan otomatis diubah menjadi PROSES.`;
    
    if (!confirm(confirmMsg)) {
        e.preventDefault();
        return false;
    }
});
</script>

</body>
</html>
<?php
$conn->close();
?>