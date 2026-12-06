<?php
require 'koneksi.php';

$pesan = "";
$hasil = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id_barang'] ?? null,
                    FILTER_VALIDATE_INT);
    $jumlah = filter_var($_POST['jumlah'] ?? null,
                        FILTER_VALIDATE_INT);
    $bayar = filter_var($_POST['bayar'] ?? null,
                        FILTER_VALIDATE_INT);

    if (!$id || !$jumlah || $jumlah < 1 ||
        $bayar === false || $bayar < 0) {
        $pesan = "Input transaksi tidak valid.";
    } else {
        try {
            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare(
                "SELECT * FROM barang
                WHERE id_barang = ? FOR UPDATE"
            );
            $stmt->execute([$id]);
            $barang = $stmt->fetch();

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($jumlah > $barang['stok']) {
                throw new Exception("Stok tidak mencukupi.");
            }

            $total = $barang['harga'] * $jumlah;

            if ($bayar < $total) {
                throw new Exception("Uang pembayaran kurang.");
            }

            $kembalian = $bayar - $total;

            $stmt = $koneksi->prepare(
                "INSERT INTO penjualan
                (total,bayar,kembalian)
                VALUES (?,?,?)"
            );
            $stmt->execute([$total,$bayar,$kembalian]);

            $idPenjualan = $koneksi->lastInsertId();

            $stmt = $koneksi->prepare(
                "INSERT INTO detail_penjualan
                (id_penjualan,id_barang,jumlah,harga,subtotal)
                VALUES (?,?,?,?,?)"
            );
            $stmt->execute([
                $idPenjualan,
                $id,
                $jumlah,
                $barang['harga'],
                $total
            ]);

            $stmt = $koneksi->prepare(
                "UPDATE barang SET stok = stok - ?
                WHERE id_barang = ?"
            );
            $stmt->execute([$jumlah,$id]);

            $koneksi->commit();

            $hasil = [
                'barang' => $barang['nama_barang'],
                'jumlah' => $jumlah,
                'total' => $total,
                'bayar' => $bayar,
                'kembalian' => $kembalian
            ];

            $pesan = "Transaksi berhasil disimpan.";
        } catch (Exception $e) {
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }
            $pesan = $e instanceof PDOException
                ? "Terjadi kesalahan database."
                : $e->getMessage();
        }
    }
}

$barangList = $koneksi->query(
    "SELECT * FROM barang WHERE stok > 0
    ORDER BY nama_barang"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaksi Kasir Minimarket</title>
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
select, input {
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
select:focus, input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.btn-proses {
    width: 100%;
    margin-top: 8px;
    padding: 13px 20px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(180deg, #e08600 0%, #c87400 100%);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 14px rgba(200, 116, 0, 0.24);
}
.btn-proses:hover {
    filter: brightness(1.04);
}
.struk {
    margin-top: 26px;
    padding: 20px 22px;
    border-radius: 14px;
    background: #f9fafb;
    border: 1px dashed #cbd5e1;
}
.struk h3 {
    margin: 0 0 12px 0;
    color: #111827;
}
.struk p {
    margin: 6px 0;
    font-size: 14.5px;
}
.btn-print {
    margin-top: 12px;
    padding: 10px 18px;
    border: none;
    border-radius: 10px;
    background: #111827;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-back {
    display: inline-block;
    margin-top: 18px;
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
@media print {
    body {
        background: #ffffff;
        padding: 0;
    }
    .card {
        box-shadow: none;
        padding: 0;
    }
    form, .btn-back, .btn-print, .pesan-box, h2 {
        display: none;
    }
    .struk {
        border: none;
        background: #ffffff;
    }
}
</style>
</head>
<body>
<div class="card">
    <h2>Transaksi Kasir Minimarket</h2>
    <div class="pesan-box"><?= htmlspecialchars($pesan) ?></div>

    <form method="POST">
        <div class="form-group">
            <label for="id_barang">Pilih Barang</label>
            <select id="id_barang" name="id_barang" required>
                <?php foreach ($barangList as $b): ?>
                <option value="<?= (int)$b['id_barang'] ?>">
                    <?= htmlspecialchars($b['nama_barang']) ?>
                    - Rp <?= number_format($b['harga'],0,',','.') ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jumlah">Jumlah</label>
            <input id="jumlah" type="number" name="jumlah" min="1" required>
        </div>

        <div class="form-group">
            <label for="bayar">Uang Pembayaran</label>
            <input id="bayar" type="number" name="bayar" min="0" required>
        </div>

        <button type="submit" class="btn-proses">Proses Transaksi</button>
    </form>

    <?php if ($hasil): ?>
    <div class="struk">
        <h3>Struk Pembayaran</h3>
        <p>Barang: <?= htmlspecialchars($hasil['barang']) ?></p>
        <p>Jumlah: <?= $hasil['jumlah'] ?></p>
        <p>Total: Rp <?= number_format($hasil['total'],0,',','.') ?></p>
        <p>Bayar: Rp <?= number_format($hasil['bayar'],0,',','.') ?></p>
        <p>Kembalian: Rp <?= number_format($hasil['kembalian'],0,',','.') ?></p>
        <button type="button" class="btn-print" onclick="window.print()">Cetak Struk</button>
    </div>
    <?php endif; ?>

    <a href="index.php" class="btn-back">Kembali</a>
</div>
</body>
</html>