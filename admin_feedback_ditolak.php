<?php
session_start();
include "../config/koneksi.php";

// Proteksi login admin
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

// =====================================================
// QUERY UNTUK MELIHAT ASPIRASI YANG DITOLAK SISWA
// =====================================================
$query_ditolak = "
    SELECT 
        ia.id_pelaporan,
        s.nama,
        s.nis,
        s.kelas,
        k.ket_kategori,
        ia.lokasi,
        ia.ket AS deskripsi,
        ia.tanggal AS tanggal_lapor,
        a.feedback AS feedback_lama,
        a.catatan_siswa,
        a.tanggal_persetujuan AS tanggal_ditolak
    FROM input_aspirasi ia
    INNER JOIN siswa s ON ia.nis = s.nis
    INNER JOIN kategori k ON ia.id_kategori = k.id_kategori
    INNER JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
    WHERE a.persetujuan_siswa = 'Tidak Setuju'
    ORDER BY a.tanggal_persetujuan DESC
";

$result_ditolak = $conn->query($query_ditolak);

// =====================================================
// PROSES UPDATE FEEDBACK BARU DARI ADMIN
// =====================================================
if (isset($_POST['update_feedback'])) {
    $id_aspirasi = (int)$_POST['id_aspirasi'];
    $feedback_baru = htmlspecialchars(trim($_POST['feedback_baru']));
    
    if (!empty($feedback_baru)) {
        // Reset persetujuan ke 'Belum' agar siswa bisa menyetujui lagi
        $persetujuan_reset = 'Belum';
        $status_update = 'Proses';
        
        $stmt_update = $conn->prepare("UPDATE aspirasi SET feedback = ?, persetujuan_siswa = ?, status = ?, catatan_siswa = NULL, tanggal_persetujuan = NULL WHERE id_aspirasi = ?");
        $stmt_update->bind_param("sssi", $feedback_baru, $persetujuan_reset, $status_update, $id_aspirasi);
        
        if ($stmt_update->execute()) {
            $_SESSION['temp_success'] = "Feedback berhasil diperbarui! Menunggu persetujuan siswa.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = "Gagal update: " . $conn->error;
        }
        $stmt_update->close();
    }
}

$success = "";
if (isset($_SESSION['temp_success'])) {
    $success = $_SESSION['temp_success'];
    unset($_SESSION['temp_success']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Feedback Ditolak</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .reject-notice {
            background-color: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        
        .student-note {
            background-color: #fff7ed;
            padding: 12px;
            border-radius: 6px;
            margin-top: 10px;
            font-size: 14px;
            border-left: 3px solid #f59e0b;
        }
        
        .feedback-form {
            background-color: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        .old-feedback {
            background-color: #fee;
            padding: 10px;
            border-radius: 6px;
            text-decoration: line-through;
            color: #666;
        }
    </style>
</head>
<body>

<div class="container fade-in" style="padding-top: 24px; padding-bottom: 40px;">
    
    <div class="dashboard-header">
        <div>
            <h1>🚨 Feedback yang Ditolak Siswa</h1>
            <p>Aspirasi yang memerlukan feedback baru dari Anda</p>
        </div>
        <a href="dashboard.php" class="logout-btn">← Kembali</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <span>✅</span>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <span>❌</span>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <div class="card">
        <?php if ($result_ditolak && $result_ditolak->num_rows > 0): ?>
            <?php while ($row = $result_ditolak->fetch_assoc()): ?>
                <div class="reject-notice">
                    <!-- Header Info -->
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div>
                            <h3 style="margin: 0; color: #dc2626;">
                                🔴 ID Aspirasi #<?= $row['id_pelaporan'] ?>
                            </h3>
                            <p style="margin: 5px 0 0 0; color: #6b7280;">
                                <strong><?= htmlspecialchars($row['nama']) ?></strong> 
                                (<?= htmlspecialchars($row['kelas']) ?> • NIS: <?= $row['nis'] ?>)
                            </p>
                        </div>
                        <span class="badge badge-danger">
                            Ditolak: <?= date('d/m/Y H:i', strtotime($row['tanggal_ditolak'])) ?>
                        </span>
                    </div>

                    <!-- Detail Aspirasi -->
                    <div style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 15px;">
                        <table style="width: 100%; font-size: 14px;">
                            <tr>
                                <td width="120"><strong>Kategori:</strong></td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($row['ket_kategori']) ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Lokasi:</strong></td>
                                <td><?= htmlspecialchars($row['lokasi']) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Deskripsi:</strong></td>
                                <td><?= htmlspecialchars($row['deskripsi']) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Lapor:</strong></td>
                                <td><?= date('d/m/Y H:i', strtotime($row['tanggal_lapor'])) ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- Feedback Lama yang Ditolak -->
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #dc2626;">❌ Feedback Anda yang Ditolak:</strong>
                        <div class="old-feedback">
                            <?= htmlspecialchars($row['feedback_lama']) ?>
                        </div>
                    </div>

                    <!-- Catatan Siswa (jika ada) -->
                    <?php if (!empty($row['catatan_siswa'])): ?>
                        <div class="student-note">
                            <strong>💬 Alasan Siswa Tidak Setuju:</strong>
                            <p style="margin: 5px 0 0 0; font-style: italic;">
                                "<?= htmlspecialchars($row['catatan_siswa']) ?>"
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Form Feedback Baru -->
                    <div class="feedback-form">
                        <form method="POST" action="">
                            <input type="hidden" name="id_aspirasi" value="<?= $row['id_pelaporan'] ?>">
                            
                            <label class="form-label" style="margin-bottom: 8px; display: block;">
                                <strong>✍️ Tulis Feedback Baru:</strong>
                            </label>
                            
                            <textarea name="feedback_baru" class="form-input" 
                                      style="min-height: 80px; width: 100%;" 
                                      required 
                                      placeholder="Berikan feedback yang lebih sesuai dengan masalah siswa..."></textarea>
                            
                            <button type="submit" name="update_feedback" class="btn btn-primary" style="margin-top: 10px;">
                                📤 Kirim Feedback Baru
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">✅</div>
                <h3>Tidak Ada Feedback yang Ditolak</h3>
                <p>Semua feedback Anda telah disetujui oleh siswa!</p>
            </div>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
<?php $conn->close(); ?>