<?php
require 'koneksi.php';

$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode']);
    $nama = trim($_POST['nama']);
    $harga = filter_var($_POST['harga'], FILTER_VALIDATE_INT);
    $stok = filter_var($_POST['stok'], FILTER_VALIDATE_INT);

    if ($kode === '' || $nama === '' ||
        $harga === false || $harga < 0 ||
        $stok === false || $stok < 0) {
        $pesan = "Data barang tidak valid.";
    } else {
        try {
            $sql = "INSERT INTO barang
                    (kode_barang,nama_barang,harga,stok)
                    VALUES (?,?,?,?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->execute([$kode,$nama,$harga,$stok]);
            $pesan = "Barang berhasil disimpan.";
        } catch (PDOException $e) {
            $pesan = "Gagal menyimpan. Periksa kode barang.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Barang Minimarket</title>
<style>
* {
    box-sizing: border-box;
}
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: radial-gradient(circle at top left, #eef6ff 0%, #f7f8fc 50%, #fff3f5 100%);
    min-height: 100vh;
    margin: 0;
    padding: 36px 24px;
    color: #1f2937;
}
.card {
    max-width: 780px;
    margin: auto;
    background: #ffffff;
    padding: 36px 40px;
    border-radius: 22px;
    box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
}
h2 {
    margin: 0 0 18px 0;
    font-size: 28px;
    font-weight: 700;
    color: #b91c1c;
}
.pesan-box {
    min-height: 36px;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    color: #1e40af;
    border-radius: 10px;
    padding: 8px 14px;
    margin-bottom: 22px;
    font-size: 14px;
    font-weight: 500;
    display: flex;
    align-items: center;
}
.form-group {
    margin-bottom: 18px;
}
label {
    display: block;
    font-size: 14px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
}
input {
    width: 100%;
    padding: 13px 16px;
    font-size: 15px;
    color: #111827;
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 12px;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.btn-submit {
    width: 100%;
    margin-top: 8px;
    padding: 13px 20px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(180deg, #229944 0%, #197b35 100%);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 14px rgba(25, 123, 53, 0.22);
}
.btn-submit:hover {
    filter: brightness(1.04);
}
.btn-back {
    display: inline-block;
    margin-top: 16px;
    padding: 11px 22px;
    border-radius: 12px;
    background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    box-shadow: 0 6px 14px rgba(37, 99, 235, 0.24);
}
.btn-back:hover {
    filter: brightness(1.04);
}
</style>
</head>
<body>
<div class="card">
    <h2>Tambah Barang Minimarket</h2>
    <div class="pesan-box"><?= htmlspecialchars($pesan) ?></div>

    <form method="POST">
        <div class="form-group">
            <label for="kode">Kode Barang</label>
            <input id="kode" name="kode" required>
        </div>

        <div class="form-group">
            <label for="nama">Nama Barang</label>
            <input id="nama" name="nama" required>
        </div>

        <div class="form-group">
            <label for="harga">Harga</label>
            <input id="harga" type="number" name="harga" min="0" required>
        </div>

        <div class="form-group">
            <label for="stok">Stok</label>
            <input id="stok" type="number" name="stok" min="0" required>
        </div>

        <button type="submit" class="btn-submit">Simpan Barang</button>
    </form>

    <a href="index.php" class="btn-back">Kembali</a>
</div>
</body>
</html>