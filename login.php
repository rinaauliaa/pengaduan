<?php
session_start();

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config/koneksi.php";

$debug_output = "";
$error = "";
$login_success = false;
$redirect_url = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input1 = trim($_POST['input1'] ?? '');
    $input2 = trim($_POST['input2'] ?? '');
    
    // Validasi basic
    if (empty($input1) || empty($input2)) {
        $error = "Semua field wajib diisi!";
    } else {
        // --- LOGIC 1: TEST ADMIN ---
        $stmt_admin = $conn->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt_admin->bind_param("s", $input1);
        $stmt_admin->execute();
        $result_admin = $stmt_admin->get_result();

        if ($result_admin->num_rows === 1) {
            $admin = $result_admin->fetch_assoc();
            if (password_verify($input2, $admin['password'])) {
                $_SESSION['admin'] = $admin['username'];
                $login_success = true;
                $redirect_url = "admin/dashboard.php";
            } else {
                $error = "Password Admin salah!";
                // Debug info for error only
                $debug_output .= "<div class='debug-box error'>❌ Password Admin mismatch</div>";
            }
        } else {
            // --- LOGIC 2: TEST SISWA ---
            $nis = (int) $input2;
            $stmt_siswa = $conn->prepare("SELECT * FROM siswa WHERE nis = ?");
            $stmt_siswa->bind_param("i", $nis);
            $stmt_siswa->execute();
            $result_siswa = $stmt_siswa->get_result();

            if ($result_siswa->num_rows === 1) {
                $siswa = $result_siswa->fetch_assoc();
                $nama_db = strtolower(trim($siswa['nama']));
                $nama_input = strtolower(trim($input1));

                if ($nama_db === $nama_input) {
                    $_SESSION['siswa'] = [
                        'nis' => $siswa['nis'],
                        'nama' => trim($siswa['nama']),
                        'kelas' => $siswa['kelas']
                    ];
                    $login_success = true;
                    $redirect_url = "siswa/dashboard.php";
                } else {
                    $error = "NIS ditemukan tapi Nama tidak cocok!";
                    $debug_output .= "<div class='debug-box error'>❌ Name Mismatch: DB($nama_db) vs Input($nama_input)</div>";
                }
            } else {
                $error = "Data tidak ditemukan di Admin maupun Siswa!";
                $debug_output .= "<div class='debug-box error'>❌ Data not found for user/NIS</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login - SiAspirasi</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f0fdfa 0%, #e0f2fe 100%);
            padding: 20px;
        }
        .login-container {
            width: 100%;
            max-width: 440px;
            animation: fadeIn 0.5s ease;
            position: relative;
            z-index: 10;
        }
        
        .logo-circle {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary) 0%, #0f766e 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 2.5rem;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.3);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
        }
        .divider::before {
            content: '';
            position: absolute;
            top: 50%; left: 0; right: 0;
            height: 1px;
            background: #e2e8f0;
        }
        .divider span {
            background: white;
            padding: 0 16px;
            position: relative;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #e2e8f0;
            border-top-color: #0d9488;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .loading-text {
            color: #0d9488;
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }

        /* Debug Box for Errors */
        .debug-box {
            width: 100%;
            max-width: 440px;
            background: #ffe4e6;
            color: #be123c;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fecdd3;
            font-family: monospace;
            font-size: 0.85rem;
            text-align: center;
        }
    </style>
</head>
<body>

<?php if ($login_success): ?>
    <div class="loading-overlay">
        <div class="spinner"></div>
        <div class="loading-text">Berhasil Masuk...</div>
    </div>
<?php endif; ?>

<?php if (!empty($debug_output) && !$login_success): ?>
    <!-- Only show debug output if failed -->
    <?= $debug_output ?>
<?php endif; ?>

<div class="card login-container" <?php if($login_success) echo 'style="opacity:0;"'; ?>>
    <div class="text-center">
        <div class="logo-circle">📢</div>
        <h2 style="margin-bottom: 8px;">SiAspirasi</h2>
        <p class="text-muted mb-3">Sistem Aspirasi Siswa</p>
    </div>

    <?php if (!empty($error) && empty($debug_output)): // Show normal alert if no deep debug ?>
        <div class="alert alert-error">
            <span>⚠️</span>
            <span><?= $error ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="login-form">
        <div class="form-group">
            <label class="form-label">👤 Username / Nama Lengkap</label>
            <input type="text" name="input1" class="form-input" placeholder="Masukkan Username atau Nama Lengkap" required value="<?= isset($_POST['input1']) ? htmlspecialchars($_POST['input1']) : '' ?>">
        </div>

        <div class="form-group">
            <label class="form-label">🔐 Password / NIS</label>
            <input type="password" name="input2" class="form-input" placeholder="Masukkan Password atau NIS" required>
        </div>

        <!-- Hidden input fix for button disabled issue -->
        <input type="hidden" name="login" value="true">
        <button type="submit" class="btn btn-primary w-100 btn-lg">Masuk Sekarang</button>
    </form>

    <div class="alert alert-info mt-3" style="font-size: 0.85rem;">
        <span>💡</span>
        <div>
            <strong>Info Login:</strong><br>
            • Siswa: Gunakan <strong>Nama & NIS</strong><br>
            • Admin: Gunakan <strong>Username & Password</strong>
        </div>
    </div>

    <div class="divider">
        <span>Belum punya akun?</span>
    </div>

    <div class="text-center">
        <a href="register.php" class="btn btn-secondary w-100">Daftar Akun Siswa</a>
    </div>

    <div class="text-center mt-3">
        <a href="index.php" class="text-muted" style="font-size: 0.9rem;">← Kembali ke Beranda</a>
    </div>
</div>

<script src="assets/app.js"></script>
<script>
// Auto redirect if success
<?php if ($login_success): ?>
    setTimeout(function() {
        window.location.href = '<?= $redirect_url ?>';
    }, 1500); // 1.5 seconds loading time
<?php endif; ?>
</script>

</body>
</html>