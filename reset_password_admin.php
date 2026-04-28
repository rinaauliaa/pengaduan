<?php
// Script untuk reset password admin
include "config/koneksi.php";

// Generate password hash baru
$new_password = 'admin123';
$password_hash = password_hash($new_password, PASSWORD_DEFAULT);

// Update password admin
$stmt = $conn->prepare("UPDATE admin SET password = ? WHERE username = 'admin'");
$stmt->bind_param("s", $password_hash);

if ($stmt->execute()) {
    echo "<h2>✅ Password admin berhasil direset!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password baru:</strong> admin123</p>";
    echo "<p><strong>Password hash:</strong> " . $password_hash . "</p>";
    echo "<br>";
    echo "<a href='index.php' style='padding: 10px 20px; background: #0d9488; color: white; text-decoration: none; border-radius: 4px;'>← Kembali ke Login</a>";
} else {
    echo "<h2>❌ Gagal reset password!</h2>";
    echo "<p>Error: " . $stmt->error . "</p>";
}

$stmt->close();
$conn->close();
?>
