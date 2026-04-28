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
    <title>Detail Aspirasi - Admin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .message-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .message-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e2e8f0;
        }
        .message-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
        }
        .message-info h4 {
            margin: 0 0 4px 0;
            color: #1e293b;
            font-size: 1.1rem;
        }
        .message-info p {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
        }
        .message-content {
            background: white;
            padding: 16px;
            border-radius: 6px;
            border-left: 4px solid #3b82f6;
            line-height: 1.6;
            color: #334155;
            font-size: 0.95rem;
        }
        .message-meta {
            display: flex;
            gap: 16px;
            margin-top: 12px;
            font-size: 0.85rem;
            color: #64748b;
        }
        .message-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .reply-section {
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 20px;
        }
        .reply-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            color: #475569;
        }
    </style>
</head>
<body>

<div class="container" style="padding-top: 24px; padding-bottom: 40px;">
    
    <!-- Header -->
    <div class="dashboard-header">
        <div>
            <h1>📝 Detail & Proses Aspirasi</h1>
            <p>ID Pelaporan: #<?= htmlspecialchars($data['id_pelaporan']) ?></p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <!-- Detail Informasi Siswa -->
    <div class="card">
        <h3 class="card-title">👤 Informasi Pelapor</h3>
        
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
        </div>

        <?php if ($data['status_sekarang']): ?>
            <div style="margin-top: 20px; padding: 15px; background: #fff7ed; border-left: 4px solid #f59e0b; border-radius: 5px;">
                <p><strong>⚠️ Status Saat Ini:</strong></p>
                <p>Status: <span class="badge badge-<?= strtolower($data['status_sekarang']) ?>"><?= htmlspecialchars($data['status_sekarang']) ?></span></p>
                <?php if ($data['persetujuan_siswa'] == 'Setuju'): ?>
                    <p>✅ <strong>Siswa telah menyetujui feedback</strong></p>
                <?php elseif ($data['persetujuan_siswa'] == 'Belum' && $data['feedback_sekarang'] != '-' && $data['feedback_sekarang'] != 'Menunggu konfirmasi admin'): ?>
                    <p>⏳ <strong>Menunggu persetujuan siswa</strong></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Form Feedback dengan Pesan Siswa di Atas -->
    <div class="card">
        <h3 class="card-title">💬 Balas Aspirasi Siswa</h3>
        
        <!-- PESAN DARI SISWA (DI ATAS) -->
        <div class="message-box">
            <div class="message-header">
                <div class="message-avatar">👤</div>
                <div class="message-info">
                    <h4><?= htmlspecialchars($data['nama_siswa'] ?? 'Siswa') ?></h4>
                    <p><?= htmlspecialchars($data['kelas'] ?? '-') ?> • NIS: <?= htmlspecialchars($data['nis']) ?></p>
                </div>
            </div>
            
            <div class="message-content">
                <?= nl2br(htmlspecialchars($data['ket'])) ?>
            </div>
            
            <div class="message-meta">
                <div class="message-meta-item">
                    <span>📍</span>
                    <span><?= htmlspecialchars($data['lokasi']) ?></span>
                </div>
                <div class="message-meta-item">
                    <span>🏷️</span>
                    <span><?= htmlspecialchars($data['ket_kategori']) ?></span>
                </div>
                <div class="message-meta-item">
                    <span>🕒</span>
                    <span><?= date('d/m/Y H:i', strtotime($data['tanggal'])) ?></span>
                </div>
            </div>
        </div>

        <!-- INFO BOX -->
        <div style="padding: 15px; background: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 5px; margin-bottom: 20px;">
            <p style="margin: 0; color: #1e40af;">
                <strong>ℹ️ Informasi:</strong> Status akan otomatis berubah menjadi <strong>"PROSES"</strong> setelah Anda memberikan feedback. 
                Status akan menjadi <strong>"SELESAI"</strong> setelah siswa menyetujui feedback Anda.
            </p>
        </div>

        <!-- FORM BALASAN (DI BAWAH) -->
        <div class="reply-section">
            <div class="reply-header">
                <span style="font-size: 1.2rem;">📝</span>
                <h4 style="margin: 0;">Tulis Balasan Anda</h4>
            </div>

            <form method="POST" action="" id="form-proses">
                <div class="form-group">
                    <label for="feedback" class="form-label">Feedback / Tanggapan <span style="color:red;">*</span></label>
                    <textarea name="feedback" id="feedback" class="form-input" rows="6" required
                              placeholder="Tulis tanggapan atau solusi untuk aspirasi siswa ini..."></textarea>
                    <small style="color: #666; display: block; margin-top: 8px;">
                        💡 <strong>Tips:</strong> Berikan feedback yang konstruktif dan solusi yang jelas untuk membantu siswa.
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

        <!-- Feedback Sebelumnya (jika ada) -->
        <?php if ($data['feedback_sekarang'] && $data['feedback_sekarang'] != '-' && $data['feedback_sekarang'] != 'Menunggu konfirmasi admin'): ?>
            <div style="margin-top: 20px; padding: 15px; background: #f0fdf4; border-left: 4px solid #22c55e; border-radius: 5px;">
                <p><strong>📋 Feedback Sebelumnya:</strong></p>
                <p><?= nl2br(htmlspecialchars($data['feedback_sekarang'])) ?></p>
                <small style="color: #666;">
                    <?php if ($data['persetujuan_siswa'] == 'Setuju'): ?>
                        ✅ Disetujui siswa
                    <?php else: ?>
                        ⏳ Menunggu persetujuan siswa
                    <?php endif; ?>
                </small>
            </div>
        <?php endif; ?>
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
    const confirmMsg = `Apakah Anda yakin ingin ${action} feedback ini?\n\nFeedback: ${feedback}\n\n✅ Status akan otomatis diubah menjadi PROSES.`;
    
    if (!confirm(confirmMsg)) {
        e.preventDefault();
        return false;
    }
});

// Character counter
document.getElementById('feedback').addEventListener('input', function() {
    const maxLength = 500;
    const currentLength = this.value.length;
    
    // Buat atau update counter
    let counter = document.querySelector('.char-counter');
    if (!counter) {
        counter = document.createElement('small');
        counter.className = 'char-counter';
        counter.style.cssText = 'display: block; text-align: right; margin-top: 5px; color: #666;';
        this.parentNode.appendChild(counter);
    }
    
    counter.textContent = `${currentLength}/500 karakter`;
    
    if (currentLength > maxLength) {
        counter.style.color = 'red';
    } else {
        counter.style.color = '#666';
    }
});
</script>

</body>
</html>
<?php
$conn->close();
?>