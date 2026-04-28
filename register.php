<?php
session_start();

// Debug mode - set ke false setelah selesai testing
$debug_mode = false;

if ($debug_mode) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Cek file koneksi
if (!file_exists("config/koneksi.php")) {
    die("❌ ERROR: File config/koneksi.php tidak ditemukan! Pastikan file ada di folder yang benar.");
}

include "config/koneksi.php";

// Cek koneksi database
if (!$conn) {
    die("❌ ERROR: Koneksi database gagal!");
}

$error = "";
$success = "";

// =====================================================
// PROSES REGISTER
// =====================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    
    // Debug: Tampilkan data POST yang diterima
    if ($debug_mode) {
        echo "<!-- DEBUG DATA POST: ";
        print_r($_POST);
        echo " -->";
    }
    
    // Ambil dan sanitasi input
    $nama = isset($_POST['nama']) ? htmlspecialchars(trim($_POST['nama'])) : '';
    $nis = isset($_POST['nis']) ? htmlspecialchars(trim($_POST['nis'])) : '';
    $kelas = isset($_POST['kelas']) ? htmlspecialchars(trim($_POST['kelas'])) : '';

    // Debug: Cek nilai variable
    if ($debug_mode) {
        echo "<!-- DEBUG VARIABLES: nama=$nama, nis=$nis, kelas=$kelas -->";
    }

    // Validasi input kosong
    if (empty($nama) || empty($nis) || empty($kelas)) {
        $error = "Semua field wajib diisi!";
    } 
    // Validasi NIS hanya angka
    elseif (!preg_match('/^[0-9]+$/', $nis)) {
        $error = "NIS hanya boleh berisi angka!";
    }
    // Validasi panjang NIS
    elseif (strlen($nis) < 4) {
        $error = "NIS minimal 4 digit!";
    }
    else {
        // Cek apakah NIS sudah terdaftar
        // Cast ke INT karena kolom nis bertipe INT
        $nis_int = (int)$nis;
        $stmt_cek = $conn->prepare("SELECT nis FROM siswa WHERE nis = ?");
        
        if (!$stmt_cek) {
            $error = "Error prepare statement: " . $conn->error;
            if ($debug_mode) {
                echo "<!-- DEBUG SQL ERROR: " . $conn->error . " -->";
            }
        } else {
            $stmt_cek->bind_param("i", $nis_int);
            $stmt_cek->execute();
            $result = $stmt_cek->get_result();
            
            if ($result->num_rows > 0) {
                $error = "NIS $nis sudah terdaftar! Gunakan NIS lain atau login jika Anda sudah punya akun.";
            } else {
                // Insert data siswa baru
                // PENTING: nis bertipe INT, jadi gunakan "i" untuk integer
                $stmt_insert = $conn->prepare("INSERT INTO siswa (nis, nama, kelas) VALUES (?, ?, ?)");
                
                if (!$stmt_insert) {
                    $error = "Error prepare insert: " . $conn->error;
                    if ($debug_mode) {
                        echo "<!-- DEBUG INSERT ERROR: " . $conn->error . " -->";
                    }
                } else {
                    // Cast NIS ke integer
                    $nis_int = (int)$nis;
                    $stmt_insert->bind_param("iss", $nis_int, $nama, $kelas);
                    
                    if ($stmt_insert->execute()) {
                        $success = "Registrasi berhasil! Akun Anda telah dibuat.";
                        
                        // Debug: Cek data yang tersimpan
                        if ($debug_mode) {
                            echo "<!-- DEBUG: Data berhasil disimpan dengan NIS = " . $nis_int . " -->";
                        }
                        
                        // Reset form values
                        $nama = '';
                        $nis = '';
                        $kelas = '';
                    } else {
                        $error = "Gagal menyimpan data: " . $stmt_insert->error;
                        if ($debug_mode) {
                            echo "<!-- DEBUG EXECUTE ERROR: " . $stmt_insert->error . " -->";
                            echo "<!-- NIS value: " . $nis_int . ", Type: " . gettype($nis_int) . " -->";
                        }
                    }
                    $stmt_insert->close();
                }
            }
            $stmt_cek->close();
        }
    }
}

// Cek struktur tabel (hanya untuk debugging)
if ($debug_mode && isset($_GET['check_table'])) {
    echo "<pre>";
    echo "Struktur tabel siswa:\n";
    $result = $conn->query("DESCRIBE siswa");
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
    echo "\n\nData di tabel siswa:\n";
    $result = $conn->query("SELECT * FROM siswa");
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
    echo "</pre>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Siswa - SiAspirasi</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f0fdfa 0%, #e0f2fe 100%);
        }
        .register-container {
            width: 100%;
            max-width: 500px;
            animation: fadeIn 0.5s ease;
        }
        .logo-circle {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #14b8a6 0%, #0f766e 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
            color: white;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.3);
        }
        .form-helper {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 4px;
        }
        .debug-box {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-family: monospace;
            font-size: 0.9rem;
        }
        select.form-input {
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="card register-container">
    <div class="text-center">
        <div class="logo-circle">👤</div>
        <h2 style="margin-bottom: 8px;">Daftar Akun Siswa</h2>
        <p class="text-muted mb-3">Buat akun untuk mulai menyampaikan aspirasi</p>
    </div>

    <?php if ($debug_mode): ?>
        <div class="debug-box">
            🔍 <strong>DEBUG MODE ON</strong><br>
            - Server: <?= $_SERVER['SERVER_NAME'] ?><br>
            - Method: <?= $_SERVER['REQUEST_METHOD'] ?><br>
            - Database: <?= $conn ? '✅ Connected' : '❌ Not Connected' ?><br>
            <a href="?check_table=1" target="_blank" style="color: #f59e0b; text-decoration: underline;">Cek Struktur Tabel</a>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <span>❌</span> 
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <span>✅</span> 
            <div>
                <strong><?= htmlspecialchars($success) ?></strong><br>
                <a href="index.php" class="text-success" style="text-decoration: underline; margin-top: 8px; display: inline-block;">
                    → Klik di sini untuk login
                </a>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="register-form">
        <div class="form-group">
            <label class="form-label">Nama Lengkap <span style="color:red;">*</span></label>
            <input type="text" name="nama" class="form-input" 
                   placeholder="Masukkan nama lengkap" 
                   value="<?= htmlspecialchars($nama ?? '') ?>"
                   required autofocus>
            <div class="form-helper">Sesuai dengan nama di data sekolah</div>
        </div>

        <div class="form-group">
            <label class="form-label">NIS (Nomor Induk Siswa) <span style="color:red;">*</span></label>
            <input type="text" name="nis" class="form-input" 
                   placeholder="Masukkan NIS" 
                   value="<?= htmlspecialchars($nis ?? '') ?>"
                   required 
                   pattern="[0-9]+" 
                   title="NIS hanya boleh berisi angka"
                   minlength="4">
            <div class="form-helper">Hanya angka, minimal 4 digit</div>
        </div>

        <div class="form-group">
            <label class="form-label">Kelas <span style="color:red;">*</span></label>
            <select name="kelas" class="form-input" required>
                <option value="">-- Pilih Kelas --</option>
                <optgroup label="Kelas X">
                    <option value="X IPA 1" <?= (isset($kelas) && $kelas == 'X IPA 1') ? 'selected' : '' ?>>X IPA 1</option>
                    <option value="X IPA 2" <?= (isset($kelas) && $kelas == 'X IPA 2') ? 'selected' : '' ?>>X IPA 2</option>
                    <option value="X IPA 3" <?= (isset($kelas) && $kelas == 'X IPA 3') ? 'selected' : '' ?>>X IPA 3</option>
                    <option value="X IPS 1" <?= (isset($kelas) && $kelas == 'X IPS 1') ? 'selected' : '' ?>>X IPS 1</option>
                    <option value="X IPS 2" <?= (isset($kelas) && $kelas == 'X IPS 2') ? 'selected' : '' ?>>X IPS 2</option>
                    <option value="X IPS 3" <?= (isset($kelas) && $kelas == 'X IPS 3') ? 'selected' : '' ?>>X IPS 3</option>
                </optgroup>
                <optgroup label="Kelas XI">
                    <option value="XI IPA 1" <?= (isset($kelas) && $kelas == 'XI IPA 1') ? 'selected' : '' ?>>XI IPA 1</option>
                    <option value="XI IPA 2" <?= (isset($kelas) && $kelas == 'XI IPA 2') ? 'selected' : '' ?>>XI IPA 2</option>
                    <option value="XI IPA 3" <?= (isset($kelas) && $kelas == 'XI IPA 3') ? 'selected' : '' ?>>XI IPA 3</option>
                    <option value="XI IPS 1" <?= (isset($kelas) && $kelas == 'XI IPS 1') ? 'selected' : '' ?>>XI IPS 1</option>
                    <option value="XI IPS 2" <?= (isset($kelas) && $kelas == 'XI IPS 2') ? 'selected' : '' ?>>XI IPS 2</option>
                    <option value="XI IPS 3" <?= (isset($kelas) && $kelas == 'XI IPS 3') ? 'selected' : '' ?>>XI IPS 3</option>
                </optgroup>
                <optgroup label="Kelas XII">
                    <option value="XII IPA 1" <?= (isset($kelas) && $kelas == 'XII IPA 1') ? 'selected' : '' ?>>XII IPA 1</option>
                    <option value="XII IPA 2" <?= (isset($kelas) && $kelas == 'XII IPA 2') ? 'selected' : '' ?>>XII IPA 2</option>
                    <option value="XII IPA 3" <?= (isset($kelas) && $kelas == 'XII IPA 3') ? 'selected' : '' ?>>XII IPA 3</option>
                    <option value="XII IPS 1" <?= (isset($kelas) && $kelas == 'XII IPS 1') ? 'selected' : '' ?>>XII IPS 1</option>
                    <option value="XII IPS 2" <?= (isset($kelas) && $kelas == 'XII IPS 2') ? 'selected' : '' ?>>XII IPS 2</option>
                    <option value="XII IPS 3" <?= (isset($kelas) && $kelas == 'XII IPS 3') ? 'selected' : '' ?>>XII IPS 3</option>
                </optgroup>
            </select>
            <div class="form-helper">Pilih kelas Anda dari daftar</div>
        </div>

        <button type="submit" name="register" class="btn btn-primary w-100 btn-lg">
            📝 Daftar Sekarang
        </button>
    </form>

    <div class="text-center mt-3">
        <p class="text-muted">
            Sudah punya akun? 
            <a href="index.php" class="text-primary font-semibold">Login di sini</a>
        </p>
    </div>

    <div class="text-center mt-2">
        <a href="index.php" class="text-muted" style="font-size: 0.9rem;">
            ← Kembali ke Beranda
        </a>
    </div>
</div>

<script>
// Client-side validation
document.getElementById('register-form').addEventListener('submit', function(e) {
    const nama = this.querySelector('[name="nama"]').value.trim();
    const nis = this.querySelector('[name="nis"]').value.trim();
    const kelas = this.querySelector('[name="kelas"]').value;
    
    // Validasi kosong
    if (!nama || !nis || !kelas) {
        e.preventDefault();
        alert('❌ Semua field wajib diisi!');
        return false;
    }
    
    // Validasi NIS angka saja
    if (!/^\d+$/.test(nis)) {
        e.preventDefault();
        alert('❌ NIS hanya boleh berisi angka!');
        return false;
    }
    
    // Validasi panjang NIS
    if (nis.length < 4) {
        e.preventDefault();
        alert('❌ NIS minimal 4 digit!');
        return false;
    }
    
    // Konfirmasi sebelum submit
    const confirmMsg = `Pastikan data Anda benar:\n\nNama: ${nama}\nNIS: ${nis}\nKelas: ${kelas}\n\nLanjutkan pendaftaran?`;
    if (!confirm(confirmMsg)) {
        e.preventDefault();
        return false;
    }
});

<?php if ($success): ?>
    // Auto redirect setelah 3 detik
    setTimeout(function() {
        window.location.href = 'index.php';
    }, 3000);
<?php endif; ?>
</script>

</body>
</html>
<?php
$conn->close();
?>