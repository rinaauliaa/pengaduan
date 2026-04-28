<?php
include "../config/koneksi.php";

$nis = $_POST['nis'];
$nama = $_POST['nama'];
$kelas = $_POST['kelas'];

$conn->query("INSERT INTO siswa (nis, nama, kelas) VALUES ('$nis', '$nama','$kelas')");
header("location: ../siswa/index.php");
?>
