<?php
include "../config/koneksi.php";
$id = $_GET['id'];
$conn->query("DELETE FROM aspirasi WHERE id_aspirasi='$id'");
header("location: dashboard.php");
?>
