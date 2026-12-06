<?php
require "koneksi.php";
cek_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$nik = trim($_POST['nik'] ?? '');
$nama = trim($_POST['nama'] ?? '');
$jabatan = trim($_POST['jabatan'] ?? '');
$gaji = filter_var($_POST['gaji_pokok'] ?? null, FILTER_VALIDATE_FLOAT);
$tunjangan = filter_var($_POST['tunjangan'] ?? null, FILTER_VALIDATE_FLOAT);

if ($nik === '' || $nama === '' || $jabatan === '' ||
    $gaji === false || $tunjangan === false ||
    $gaji < 0 || $tunjangan < 0) {
    echo "<script>alert('Data karyawan tidak valid!'); window.location.href='index.php';</script>";
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO karyawan (nik, nama, jabatan, gaji_pokok, tunjangan) VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssdd", $nik, $nama, $jabatan, $gaji, $tunjangan);

if ($stmt->execute()) {
    header("Location: index.php");
    exit;
} else {
    if ($conn->errno == 1062) {
        echo "<script>alert('Gagal! NIK $nik sudah terdaftar.'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('Error: " . $conn->error . "'); window.location.href='index.php';</script>";
    }
    exit;
}
?>