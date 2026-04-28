<!DOCTYPE html>
<html>
<head>
    <title>Debug Login - SiAspirasi</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .debug-box { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        h2 { color: #0d9488; border-bottom: 2px solid #0d9488; padding-bottom: 10px; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 4px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background-color: #0d9488; color: white; }
        .btn { display: inline-block; padding: 10px 20px; margin: 5px; background: #0d9488; color: white; text-decoration: none; border-radius: 4px; }
        .btn:hover { background: #0f766e; }
    </style>
</head>
<body>

<h1>🔍 Debug Login - SiAspirasi</h1>

<?php
session_start();
include "config/koneksi.php";

echo "<div class='debug-box'>";
echo "<h2>1️⃣ Test Koneksi Database</h2>";
if ($conn->connect_error) {
    echo "<p class='error'>❌ Koneksi GAGAL: " . $conn->connect_error . "</p>";
    die();
} else {
    echo "<p class='success'>✅ Koneksi database berhasil!</p>";
}
echo "</div>";

// Session Info
echo "<div class='debug-box'>";
echo "<h2>2️⃣ Session Information</h2>";
echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>Session Status:</strong> " . (session_status() == PHP_SESSION_ACTIVE ? '✅ Active' : '❌ Inactive') . "</p>";
echo "<p><strong>Session Data:</strong></p>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";
echo "</div>";

// Admin Data
echo "<div class='debug-box'>";
echo "<h2>3️⃣ Data Admin</h2>";
$result_admin = $conn->query("SELECT username FROM admin");
if ($result_admin && $result_admin->num_rows > 0) {
    echo "<p class='success'>✅ Ditemukan " . $result_admin->num_rows . " admin</p>";
    echo "<table>";
    echo "<tr><th>Username</th></tr>";
    while ($row = $result_admin->fetch_assoc()) {
        echo "<tr><td>" . htmlspecialchars($row['username']) . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Tidak ada data admin!</p>";
}
echo "</div>";

// Siswa Data
echo "<div class='debug-box'>";
echo "<h2>4️⃣ Data Siswa</h2>";
$result_siswa = $conn->query("SELECT nis, nama, kelas FROM siswa ORDER BY nis");
if ($result_siswa && $result_siswa->num_rows > 0) {
    echo "<p class='success'>✅ Ditemukan " . $result_siswa->num_rows . " siswa</p>";
    echo "<table>";
    echo "<tr><th>NIS</th><th>Nama (with quotes)</th><th>Length</th><th>Kelas</th></tr>";
    while ($row = $result_siswa->fetch_assoc()) {
        $nama = $row['nama'];
        $nama_display = $nama === null ? '<em>NULL</em>' : "'" . htmlspecialchars($nama) . "'";
        $nama_length = $nama === null ? 'NULL' : strlen($nama);
        echo "<tr>";
        echo "<td>" . $row['nis'] . "</td>";
        echo "<td>" . $nama_display . "</td>";
        echo "<td>" . $nama_length . "</td>";
        echo "<td>" . htmlspecialchars($row['kelas']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Tidak ada data siswa!</p>";
}
echo "</div>";

// Test Password Admin
echo "<div class='debug-box'>";
echo "<h2>5️⃣ Test Password Admin</h2>";
$stmt = $conn->prepare("SELECT username, password FROM admin WHERE username = ?");
$test_username = 'admin';
$stmt->bind_param("s", $test_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "<p><strong>Username:</strong> " . htmlspecialchars($admin['username']) . "</p>";
    echo "<p><strong>Password hash:</strong> " . htmlspecialchars(substr($admin['password'], 0, 30)) . "...</p>";
    
    $test_password = 'password';
    if (password_verify($test_password, $admin['password'])) {
        echo "<p class='success'>✅ Password 'password' COCOK!</p>";
        
        // Simulate login
        $_SESSION['admin'] = ['username' => $admin['username']];
        echo "<p class='success'>✅ Session admin telah di-set!</p>";
        echo "<pre>" . print_r($_SESSION['admin'], true) . "</pre>";
    } else {
        echo "<p class='error'>❌ Password 'password' TIDAK cocok!</p>";
    }
} else {
    echo "<p class='error'>❌ Admin username 'admin' tidak ditemukan!</p>";
}
echo "</div>";

// Test Login Siswa
echo "<div class='debug-box'>";
echo "<h2>6️⃣ Test Login Siswa (NIS 111)</h2>";
$nis_test = 111;
$nama_test = 'rina';

$stmt_siswa = $conn->prepare("SELECT * FROM siswa WHERE nis = ?");
$stmt_siswa->bind_param("i", $nis_test);
$stmt_siswa->execute();
$result_siswa = $stmt_siswa->get_result();

if ($result_siswa->num_rows === 1) {
    $siswa = $result_siswa->fetch_assoc();
    echo "<p class='success'>✅ Siswa ditemukan!</p>";
    echo "<p><strong>NIS:</strong> " . $siswa['nis'] . "</p>";
    echo "<p><strong>Nama di DB:</strong> '" . htmlspecialchars($siswa['nama']) . "'</p>";
    echo "<p><strong>Nama length:</strong> " . strlen($siswa['nama']) . "</p>";
    echo "<p><strong>Kelas:</strong> " . htmlspecialchars($siswa['kelas']) . "</p>";
    
    // Test comparison
    $nama_db = strtolower(trim($siswa['nama']));
    $nama_input = strtolower(trim($nama_test));
    
    echo "<p><strong>Nama DB (trimmed, lowercase):</strong> '" . htmlspecialchars($nama_db) . "'</p>";
    echo "<p><strong>Nama input (trimmed, lowercase):</strong> '" . htmlspecialchars($nama_input) . "'</p>";
    
    if ($nama_db === $nama_input) {
        echo "<p class='success'>✅ Nama COCOK! Login akan berhasil.</p>";
    } else {
        echo "<p class='error'>❌ Nama TIDAK cocok!</p>";
        echo "<p>Panjang nama DB: " . strlen($nama_db) . "</p>";
        echo "<p>Panjang nama input: " . strlen($nama_input) . "</p>";
    }
} else {
    echo "<p class='error'>❌ Siswa dengan NIS $nis_test tidak ditemukan!</p>";
}
echo "</div>";

// PHP Info
echo "<div class='debug-box'>";
echo "<h2>7️⃣ PHP Configuration</h2>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Session Save Path:</strong> " . session_save_path() . "</p>";
echo "<p><strong>Session Cookie Params:</strong></p>";
echo "<pre>" . print_r(session_get_cookie_params(), true) . "</pre>";
echo "</div>";

?>

<div class="debug-box">
    <h2>📝 Action</h2>
    <a href="index.php" class="btn">🚪 Kembali ke Login</a>
    <?php if (isset($_SESSION['admin'])): ?>
        <a href="admin/dashboard.php" class="btn">📊 Cek Dashboard Admin</a>
    <?php endif; ?>
    <?php if (isset($_SESSION['siswa'])): ?>
        <a href="siswa/dashboard.php" class="btn">👤 Cek Dashboard Siswa</a>
    <?php endif; ?>
</div>

</body>
</html>
