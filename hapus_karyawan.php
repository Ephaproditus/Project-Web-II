<?php
require "koneksi.php";
cek_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$nik = trim($_POST['nik'] ?? '');

if ($nik === '') {
    echo "<script>alert('NIK tidak valid.'); window.location.href='index.php';</script>";
    exit;
}

$stmt = $conn->prepare("DELETE FROM karyawan WHERE nik = ?");
$stmt->bind_param("s", $nik);

if ($stmt->execute()) {
    header("Location: index.php");
    exit;
} else {
    if ($conn->errno == 1451) {
        echo "<script>alert('Karyawan tidak dapat dihapus karena sudah memiliki riwayat penggajian.'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data.'); window.location.href='index.php';</script>";
    }
    exit;
}
?>