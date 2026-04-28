<?php
include "../config/koneksi.php";
$id = $_GET['id'];
$d = $conn->query("SELECT * FROM aspirasi WHERE id_aspirasi='$id'")->fetch_assoc();
?>
<h3>Detail Aspirasi</h3>
<p>Status: <?= $d['status'] ?></p>
<p>Feedback: <?= $d['feedback'] ?></p>
