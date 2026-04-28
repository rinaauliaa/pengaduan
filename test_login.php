<?php
// Script debug untuk test login
include "config/koneksi.php";

echo "<h2>Test Koneksi Database</h2>";
if ($conn->connect_error) {
    die("❌ Koneksi GAGAL: " . $conn->connect_error);
}
echo "✅ Koneksi database berhasil!<br><br>";

// Test 1: Cek tabel admin
echo "<h3>Test 1: Data Admin</h3>";
$result_admin = $conn->query("SELECT username FROM admin");
if ($result_admin) {
    echo "Jumlah admin: " . $result_admin->num_rows . "<br>";
    while ($row = $result_admin->fetch_assoc()) {
        echo "- Username: <strong>" . htmlspecialchars($row['username']) . "</strong><br>";
    }
} else {
    echo "❌ Error: " . $conn->error;
}
echo "<br>";

// Test 2: Cek tabel siswa
echo "<h3>Test 2: Data Siswa</h3>";
$result_siswa = $conn->query("SELECT nis, nama, kelas FROM siswa ORDER BY nis");
if ($result_siswa) {
    echo "Jumlah siswa: " . $result_siswa->num_rows . "<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>NIS</th><th>Nama (dengan quotes)</th><th>Nama Length</th><th>Kelas</th></tr>";
    while ($row = $result_siswa->fetch_assoc()) {
        $nama = $row['nama'];
        $nama_display = $nama === null ? 'NULL' : "'" . htmlspecialchars($nama) . "'";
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
    echo "❌ Error: " . $conn->error;
}
echo "<br>";

// Test 3: Test password verify
echo "<h3>Test 3: Test Password Admin</h3>";
$stmt = $conn->prepare("SELECT username, password FROM admin WHERE username = ?");
$test_username = 'admin';
$stmt->bind_param("s", $test_username);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "Username: " . htmlspecialchars($admin['username']) . "<br>";
    echo "Password hash: " . htmlspecialchars(substr($admin['password'], 0, 30)) . "...<br>";
    
    // Test password
    $test_password = 'password';
    if (password_verify($test_password, $admin['password'])) {
        echo "✅ Password 'password' cocok!<br>";
    } else {
        echo "❌ Password 'password' TIDAK cocok!<br>";
    }
} else {
    echo "❌ Admin username 'admin' tidak ditemukan!<br>";
}
echo "<br>";

// Test 4: Test login siswa
echo "<h3>Test 4: Test Login Siswa (NIS 111)</h3>";
$nis_test = 111;
$nama_test = 'rina';

$stmt_siswa = $conn->prepare("SELECT * FROM siswa WHERE nis = ?");
$stmt_siswa->bind_param("i", $nis_test);
$stmt_siswa->execute();
$result_siswa = $stmt_siswa->get_result();

if ($result_siswa->num_rows === 1) {
    $siswa = $result_siswa->fetch_assoc();
    echo "✅ Siswa ditemukan!<br>";
    echo "NIS: " . $siswa['nis'] . "<br>";
    echo "Nama di DB: '" . htmlspecialchars($siswa['nama']) . "'<br>";
    echo "Nama length: " . strlen($siswa['nama']) . "<br>";
    echo "Kelas: " . htmlspecialchars($siswa['kelas']) . "<br><br>";
    
    // Test comparison
    $nama_db = strtolower(trim($siswa['nama']));
    $nama_input = strtolower(trim($nama_test));
    
    echo "Nama DB (trimmed, lowercase): '" . htmlspecialchars($nama_db) . "'<br>";
    echo "Nama input (trimmed, lowercase): '" . htmlspecialchars($nama_input) . "'<br>";
    
    if ($nama_db === $nama_input) {
        echo "✅ Nama cocok! Login akan berhasil.<br>";
    } else {
        echo "❌ Nama TIDAK cocok!<br>";
        echo "Panjang nama DB: " . strlen($nama_db) . "<br>";
        echo "Panjang nama input: " . strlen($nama_input) . "<br>";
    }
} else {
    echo "❌ Siswa dengan NIS $nis_test tidak ditemukan!<br>";
}

echo "<br><br>";
echo "<a href='index.php'>← Kembali ke halaman login</a>";
?>
