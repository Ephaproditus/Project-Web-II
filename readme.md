



# Sistem Informasi Penggajian Karyawan

Aplikasi penggajian karyawan berbasis PHP (`mysqli`), HTML, CSS, JavaScript (Chart.js), dan MySQL/MariaDB. Aplikasi ini mengelola data karyawan, jabatan dan tunjangan, absensi serta lembur per periode (`YYYY-MM`), perhitungan dan pemrosesan gaji bulanan, slip gaji cetak, serta laporan bulanan lengkap dengan grafik pengeluaran gaji dan daftar penggajian terbaru.

## Fitur Berdasarkan Kode Aplikasi

* **Login & Sesi Pengguna (`login.php`):** Masuk menggunakan `username` dan `password` yang diverifikasi terhadap tabel `users` (mendukung `password_verify()` maupun pencocokan teks langsung), menyimpan sesi `user_id`, `username`, dan `nama_lengkap`, serta menyediakan tautan ke `register.php` dan `tentang_web.php`.
* **Data Karyawan (`index.php`):**
  * Menambah data karyawan baru (`nik`, `nama`, `jabatan`, `gaji_pokok`, `tunjangan`) dengan *datalist* preset jabatan (`Staff Administrasi`, `Kasir`, `Marketing`, `Staff HRD`, `Manager`, `Direktur`, `CEO`) yang otomatis mengisi gaji pokok dan tunjangan saat dipilih.
  * Mengubah data karyawan melalui modal edit (`nik_lama`, `nik_edit`, `nama_edit`, `jabatan_edit`, `gaji_pokok_edit`, `tunjangan_edit`).
  * Menghapus data karyawan berdasarkan `nik` beserta data terkait (`ON DELETE CASCADE` pada tabel berelasi) dan menampilkan total gaji kotor (`gaji_pokok + tunjangan`).
* **Jabatan & Tunjangan (`jabatan_tunjangan.php`):**
  * Memilih karyawan dan opsi jabatan untuk menerapkan nominal tunjangan secara cepat atau memasukkan nominal tunjangan secara manual.
  * Mengedit `jabatan`, `gaji_pokok`, dan `tunjangan` karyawan melalui modal edit.
* **Absensi & Lembur (`absensi_lembur.php`):**
  * Membuat tabel `absensi_lembur` secara otomatis jika belum ada.
  * Memilih periode `bulan` dan `tahun` (`YYYY-MM`) serta mencatat absensi (`Hadir`, `Izin`, `Sakit`, `Alpa`) dan `jam_lembur` (`0` sampai `24`, langkah `0.5`).
  * Mengedit dan menghapus catatan absensi per baris.
  * Menampilkan tabel rekap absensi per karyawan (jumlah `Hadir`, `Izin`, `Sakit`, `Alpa`, `Hari Dipotong`, `Lembur (jam)`, estimasi `Potongan Absensi`, dan estimasi `Uang Lembur`) serta tabel detail catatan absensi periode terpilih.
* **Proses Gaji (`proses_gaji.php`):**
  * Membersihkan data lama pada tabel `penggajian` untuk periode sebelum periode aktif (`bulan_tahun < $bulan_tahun_ini`).
  * Memproses gaji satuan berdasarkan `nik` atau memproses seluruh karyawan (`proses_semua_gaji`) untuk periode aktif otomatis (`YYYY-MM`), mencegah duplikasi `nik` pada `bulan_tahun` yang sama.
  * Mengakumulasikan `uang_lembur` ke kolom `tunjangan` saat menyimpan ke tabel `penggajian` (`tunjangan_karyawan + uang_lembur`), serta menyimpan `status_kehadiran`, `potongan`, dan `gaji_bersih`.
  * Memfilter riwayat gaji berdasarkan `tahun`, `karyawan`, dan `status`, menampilkan kartu statistik (`Jumlah Data`, `Total Gaji`, `Sudah Dibayar`, `Belum Dibayar`), mengedit data penggajian melalui modal (dengan hitung ulang otomatis gaji bersih di sisi klien), dan membuka slip gaji.
* **Slip Gaji (`slip_gaji.php`):**
  * Menampilkan daftar slip gaji dari tabel `penggajian` (di-join dengan `karyawan`) dan tampilan detail slip gaji per `id` (nomor slip, periode, tanggal proses, NIK, nama, jabatan, status kehadiran, rincian penerimaan & potongan, take home pay, kolom tanda tangan, dan tombol `Cetak Slip Gaji` via `window.print()`).
* **Laporan Bulanan (`laporan_bulanan.php`):**
  * Merepresentasikan rekap per `bulan_tahun` (`Jumlah Data`, `Total Gaji Pokok`, `Total Tunjangan`, `Total Potongan`, `Total Gaji Bersih`) dengan tombol `Cetak Laporan`.
  * Menampilkan **Grafik Pengeluaran Gaji** (kurva area Chart.js berdasarkan `total_gaji_bersih` per periode) berdampingan dengan tabel **Penggajian Terbaru** (`Nama`, `Jabatan`, `Gaji Bersih`, dan tombol `Cetak Slip` menuju `slip_gaji.php?id=...`).

## Rumus Perhitungan di Kode

Pada `absensi_lembur.php` dan `proses_gaji.php`, perhitungan menggunakan aturan berikut:

* **Hari Dipotong & Potongan Absensi:** Hanya status `Alpa` yang dihitung sebagai hari pemotongan:
  $$
  \text{Potongan} = \frac{\text{Gaji Pokok}}{22} \times \text{Jumlah Hari Alpa}
  $$
  *(Jika `Alpa = 0`, potongan bernilai `0`.)*
* **Tarif & Uang Lembur:**
  $$
  \text{Tarif Lembur per Jam} = \begin{cases} \dfrac{\text{Gaji Pokok}}{173}, & \text{jika Gaji Pokok} > 0 \\ 25000, & \text{jika Gaji Pokok} = 0 \end{cases}
  $$
  $$
  \text{Uang Lembur} = \text{Total Jam Lembur} \times \text{Tarif Lembur per Jam}
  $$
* **Gaji Bersih (`proses_gaji.php`):**
  $$
  \text{Gaji Bersih} = \max\Big(0,\; \text{Gaji Pokok} + \text{Tunjangan Awal} + \text{Uang Lembur} - \text{Potongan}\Big)
  $$

## Struktur Database & File Pendukung

Database yang digunakan di seluruh file PHP adalah `db_penggajian_v2` (`utf8mb4`):

* `users` — kolom yang diakses saat login: `id`, `username`, `password`, `nama_lengkap`.
* `karyawan` — kolom yang digunakan: `nik` (Primary Key), `nama`, `jabatan`, `gaji_pokok`, `tunjangan`.
* `absensi_lembur` — kolom: `id`, `nik`, `tanggal`, `bulan_tahun`, `status_absensi` (`'Hadir'`, `'Izin'`, `'Sakit'`, `'Alpa'`), `jam_lembur`, `created_at` (foreign key `nik` merujuk ke `karyawan(nik)`).
* `penggajian` — kolom: `id`, `nik`, `tanggal`, `bulan_tahun`, `status_kehadiran`, `gaji_pokok`, `tunjangan`, `potongan`, `gaji_bersih`.

File eksternal yang di-*require* oleh halaman-halaman di atas:

* `koneksi.php` (dipakai pada `login.php`)
* `waktu_realtime.php` (menyediakan `getWaktuSekarang()` dengan `tanggal`, `bulan_tahun`, dan `label_waktu` WIB)
* `auth_user.php` (menyediakan `getNamaAdminAktif()` dan validasi sesi pengguna)
* Halaman navigasi tambahan: `register.php`, `logout.php`, dan `tentang_web.php`.

## Persyaratan & Instalasi

1. Jalankan **Apache** dan **MySQL/MariaDB** melalui XAMPP.
2. Buat database `db_penggajian_v2` dan siapkan tabel `users`, `karyawan`, `absensi_lembur`, dan `penggajian` (struktur `absensi_lembur` akan otomatis dibuat bila belum ada saat membuka `absensi_lembur.php` atau `proses_gaji.php`).
3. Simpan seluruh file proyek di folder web server lokal, misalnya:
   ```text
   C:\xampp\htdocs\penggajian\
   ```
4. Pastikan koneksi `mysqli` menggunakan host `localhost`, user `root`, password `""`, dan database `db_penggajian_v2`.
5. Akses aplikasi melalui browser, misalnya:
   ```text
   http://localhost/penggajian/login.php
   ```
## Tampilan Web

## Tangkapan Layar

### Login

![Halaman Login](docs/Halaman_login.png)

### Tentang Web

![Tentang Web](docs/Pengenalan.png)

### Fitur

![Fitur Web](docs/Fitur.png)

### Petunjuk Web

![Petunjuk Web](docs/Cara_Penggunaan.png)


### Data Karyawan

![Data Karyawan](docs/Data_Karyawan.png)

### Jabatan

![Data Jabatan](docs/jabatan.png)

### Absensi dan Lembur

![Absensi dan Lembur](docs/absensi.png)
![Absensi dan Lembur](docs/absensi2.png)

### Penggajian

![Penggajian](docs/penggajian.png)

### Slip Gaji

![Slip Gaji](docs/slip_gaji.png)

### Cetak slip Gaji

![Cetak Slip Gaji](docs/Cetak_slip_gaji.png)

### Laporan Bulanan

![Laporan Bulanan](docs/Laporan.png)

---
---
## Data Mahasiswa
---
---
Nama  :Trisman Junnedy Ephaproditus Gulo
Nim   :253303621217
Kelas : 3 Pagi A Sistem Informasi
