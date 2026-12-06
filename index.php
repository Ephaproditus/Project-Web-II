<?php
require 'koneksi.php';

$query = $koneksi->query(
    "SELECT * FROM barang ORDER BY id_barang DESC"
);
$barang = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kasir Minimarket</title>
<style>
* {
    box-sizing: border-box;
}
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: radial-gradient(circle at top left, #eef6ff 0%, #f7f8fc 45%, #fff3f5 100%);
    min-height: 100vh;
    margin: 0;
    padding: 36px 24px;
    color: #1f2937;
}
.container {
    max-width: 1020px;
    margin: auto;
    background: #ffffff;
    padding: 34px 38px;
    border-radius: 22px;
    box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
}
.header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}
h2 {
    margin: 0;
    font-size: 30px;
    font-weight: 700;
    color: #b91c1c;
    letter-spacing: -0.3px;
}
.badge-dash {
    background: #fff1f2;
    color: #e11d48;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1px solid #ffe4e6;
}
.actions {
    display: flex;
    gap: 12px;
    margin-bottom: 26px;
}
.btn {
    display: inline-block;
    background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    padding: 12px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    box-shadow: 0 6px 14px rgba(37, 99, 235, 0.25);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.32);
}
.table-wrap {
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    overflow: hidden;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #ffffff;
}
th {
    background: #c4161c;
    color: #ffffff;
    text-align: left;
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    padding: 15px 18px;
}
td {
    padding: 15px 18px;
    border-bottom: 1px solid #edf0f5;
    font-size: 14.5px;
    color: #374151;
}
tbody tr:nth-child(even) td {
    background: #fafbfc;
}
tbody tr:last-child td {
    border-bottom: none;
}
</style>
</head>
<body>
<div class="container">
    <div class="header-row">
        <h2>Sistem Kasir Minimarket</h2>
        <span class="badge-dash">DASHBOARD</span>
    </div>

    <div class="actions">
        <a href="tambah_barang.php" class="btn">Tambah Barang</a>
        <a href="transaksi.php" class="btn">Transaksi Kasir</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>NAMA BARANG</th>
                    <th>HARGA</th>
                    <th>STOK</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($barang as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['kode_barang']) ?></td>
                    <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                    <td>Rp <?= number_format($b['harga'],0,',','.') ?></td>
                    <td><?= (int)$b['stok'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>