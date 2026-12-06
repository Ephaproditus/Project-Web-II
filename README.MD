# Kasir Minimarket

Aplikasi kasir minimarket sederhana berbasis PHP, HTML, CSS, dan MySQL/MariaDB. Aplikasi digunakan untuk mengelola data barang dan memproses transaksi penjualan serta mencetak struk pembayaran.

## Fitur

- Melihat daftar barang beserta harga dan stok (diurutkan berdasarkan `id_barang` terbaru).
- Menambah data barang baru dengan validasi input kode, nama, harga, dan stok.
- Memproses transaksi penjualan dengan transaksi database (`beginTransaction`, `commit`, `rollBack`) dan penguncian baris (`FOR UPDATE`).
- Menghitung total pembayaran dan kembalian secara otomatis.
- Memperbarui stok barang secara otomatis setelah transaksi berhasil.
- Menyimpan penjualan dan detail barang yang dibeli.
- Menampilkan dan mencetak struk pembayaran (`window.print()`).

## Teknologi

- PHP (PDO)
- MariaDB/MySQL
- HTML
- CSS
- XAMPP

## Struktur Proyek

```text
kasir_minimarket/
├── index.php
├── tambah_barang.php
├── transaksi.php
├── koneksi.php
├── database.sql
└── README.md
```

## Struktur Database

Database yang digunakan adalah `db_kasir_minimarket` dengan tiga tabel utama:

### `barang`

| Kolom         | Keterangan       |
| ------------- | ---------------- |
| `id_barang`   | ID barang        |
| `kode_barang` | Kode unik barang |
| `nama_barang` | Nama barang      |
| `harga`       | Harga satuan     |
| `stok`        | Jumlah stok      |

### `penjualan`

| Kolom               | Keterangan        |
| ------------------- | ----------------- |
| `id_penjualan`      | ID penjualan      |
| `total`             | Total transaksi   |
| `bayar`             | Jumlah pembayaran |
| `kembalian`         | Jumlah kembalian  |
| `tanggal_penjualan` | Waktu transaksi   |

### `detail_penjualan`

| Kolom          | Keterangan             |
| -------------- | ---------------------- |
| `id_detail`    | ID detail penjualan    |
| `id_penjualan` | ID transaksi           |
| `id_barang`    | ID barang              |
| `jumlah`       | Jumlah barang dibeli   |
| `harga`        | Harga saat transaksi   |
| `subtotal`     | Jumlah dikalikan harga |

## Persyaratan

Pastikan perangkat telah memiliki:

- XAMPP
- Apache
- MariaDB atau MySQL
- Web browser

## Instalasi

1. Aktifkan **Apache** dan **MySQL** pada XAMPP Control Panel.

2. Letakkan folder proyek pada direktori XAMPP:

   ```text
   C:\xampp\htdocs\kasir_minimarket
   ```

3. Buka phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

4. Pilih tab **Import**.

5. Pilih file `database.sql` pada folder proyek, kemudian klik **Import**.

## Konfigurasi Database

Pengaturan koneksi database terdapat pada `koneksi.php`:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "db_kasir_minimarket";

try {
    $koneksi = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal.");
}
```

Sesuaikan host, username, password, dan nama database jika konfigurasi MySQL/MariaDB berbeda.

## Menjalankan Aplikasi

Buka alamat berikut pada web browser:

```text
http://localhost/kasir_minimarket/
```

Halaman tersebut menampilkan daftar barang. Dari halaman utama, pengguna dapat:

- Mengklik **Tambah Barang** untuk menambahkan barang.
- Mengklik **Transaksi Kasir** untuk melakukan penjualan.

## Cara Menggunakan

### Menambah Barang

1. Buka halaman utama.
2. Klik **Tambah Barang**.
3. Isi kode barang, nama barang, harga, dan stok.
4. Klik **Simpan Barang**.
5. Barang yang disimpan akan muncul pada daftar barang.

### Melakukan Transaksi

1. Klik **Transaksi Kasir**.
2. Pilih barang yang akan dibeli.
3. Masukkan jumlah pembelian.
4. Masukkan uang pembayaran.
5. Klik **Proses Transaksi**.

Sistem akan memeriksa ketersediaan stok dan kecukupan pembayaran. Jika transaksi valid, sistem menyimpan penjualan, menyimpan detail barang, mengurangi stok, serta menampilkan struk pembayaran dengan tombol cetak struk.
---
## Bukti Pengujian

Pengujian dilakukan dengan Apache dan MySQL aktif pada XAMPP.

| Pengujian                           | Hasil    |
| ----------------------------------- | -------- |
| Membuka halaman utama               | Berhasil |
| Koneksi ke database `db_kasir_minimarket` | Berhasil |
| Membuat tabel database              | Berhasil |
| Menambah barang                     | Berhasil |
| Menampilkan daftar barang           | Berhasil |
| Melakukan transaksi                 | Berhasil |
| Menghitung total dan kembalian      | Berhasil |
| Mengurangi stok barang              | Berhasil |

Hasil pengecekan aplikasi:

```text
Alamat: http://localhost/kasir_minimarket/
Status HTTP: 200
Judul halaman: Kasir Minimarket
Database: db_kasir_minimarket
Tabel: barang, penjualan, detail_penjualan
```

## Tangkapan Layar

### Dashboard

![Dashboard Kasir Minimarket](Tampilan/Dasbord.png)

### Tambah Barang

![Halaman Tambah Barang](Tampilan/Tambah_Barang_Minimarket.png)

### Transaksi Kasir

![Halaman Transaksi Kasir](Tampilan/Transaksi_kasir_Minimarket.png)