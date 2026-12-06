<?php
session_start();
require_once 'waktu_realtime.php';

$waktu = getWaktuSekarang();
$sudah_login = isset($_SESSION['user_id']);
$link_masuk = $sudah_login ? 'index.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tentang Sistem &amp; Cara Penggunaan - Pay-man</title>
  <style>
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f4f7f5;
      color: #0f172a;
      line-height: 1.55;
    }

    /* Topbar Navigasi */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 60;
      background: #064e3b;
      border-bottom: 3px solid #eab308;
      padding: 13px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: #ffffff;
      font-weight: 800;
      font-size: 18px;
      letter-spacing: 0.01em;
    }
    .brand-chip {
      background: #facc15;
      color: #064e3b;
      padding: 4px 10px;
      border-radius: 7px;
      font-size: 11px;
      font-weight: 900;
      letter-spacing: 0.04em;
    }
    .nav-links {
      display: flex;
      align-items: center;
      gap: 22px;
      flex-wrap: wrap;
    }
    .nav-links a {
      color: #ecfdf5;
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
    }
    .nav-links a:hover { color: #facc15; }
    .nav-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* Tombol Seragam */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 700;
      font-size: 13.5px;
      border: 1px solid transparent;
      cursor: pointer;
      transition: transform 0.15s ease, filter 0.15s ease, background 0.15s ease;
    }
    .btn:hover { transform: translateY(-1px); filter: brightness(1.04); }
    .btn-gold {
      background: #facc15;
      color: #064e3b;
      border-color: #eab308;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.16);
    }
    .btn-green {
      background: #0f766e;
      color: #ffffff;
      border-color: #0f766e;
      box-shadow: 0 6px 16px rgba(15, 118, 110, 0.22);
    }
    .btn-outline-light {
      background: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      border-color: rgba(255, 255, 255, 0.38);
    }
    .btn-outline-green {
      background: #ffffff;
      color: #064e3b;
      border-color: #cbd5e1;
    }

    /* Section 1: 3 Kolom Tahap */
    .hero-flow {
      background: linear-gradient(135deg, #064e3b 0%, #0f766e 62%, #065f46 100%);
      color: #ffffff;
      padding: 46px 24px 66px;
      border-bottom: 4px solid #eab308;
    }
    .wrap {
      max-width: 1140px;
      margin: 0 auto;
    }
    .hero-bar {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 20px;
      flex-wrap: wrap;
      margin-bottom: 30px;
    }
    .hero-kicker {
      display: inline-block;
      background: rgba(250, 204, 21, 0.16);
      color: #facc15;
      border: 1px solid rgba(250, 204, 21, 0.65);
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 10px;
    }
    .hero-bar h1 {
      margin: 0 0 6px;
      font-size: 32px;
      line-height: 1.18;
      color: #ffffff;
    }
    .hero-bar h1 span { color: #facc15; }
    .hero-bar p {
      margin: 0;
      font-size: 14px;
      color: #d1fae5;
      max-width: 680px;
    }

    .cols-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      align-items: stretch;
    }
    .step-col {
      background: #ffffff;
      color: #0f172a;
      border-radius: 16px;
      padding: 20px;
      border-top: 4px solid #eab308;
      box-shadow: 0 14px 30px rgba(0, 0, 0, 0.22);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 14px;
    }
    .step-head-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 8px;
      font-size: 12px;
    }
    .step-code {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
      padding: 3px 9px;
      border-radius: 6px;
      font-weight: 800;
    }
    .step-label { color: #64748b; font-weight: 600; }
    .step-col h2 {
      margin: 0 0 8px;
      font-size: 20px;
      color: #064e3b;
      line-height: 1.25;
    }
    .step-col > div > p {
      margin: 0;
      font-size: 13px;
      color: #475569;
    }

    .mock-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 12px 14px;
      font-size: 12px;
    }
    .mock-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      padding: 7px 0;
      border-bottom: 1px dashed #cbd5e1;
      color: #334155;
    }
    .mock-row:last-of-type { border-bottom: none; }
    .mock-foot {
      margin-top: 8px;
      padding-top: 8px;
      border-top: 1px solid #cbd5e1;
      display: flex;
      justify-content: space-between;
      font-weight: 800;
      color: #065f46;
      font-size: 13px;
    }
    .badge-ok {
      background: #dcfce7;
      color: #166534;
      padding: 2px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
    }

    /* Section Konten */
    .sec { padding: 56px 24px; }
    .sec-white {
      background: #ffffff;
      border-top: 1px solid #e2e8f0;
      border-bottom: 1px solid #e2e8f0;
    }
    .sec-head {
      text-align: center;
      max-width: 720px;
      margin: 0 auto 34px;
    }
    .sec-head h2 {
      margin: 0 0 8px;
      font-size: 28px;
      color: #064e3b;
    }
    .sec-head p {
      margin: 0;
      font-size: 14px;
      color: #475569;
    }

    /* Split 2 Kolom */
    .split-2 {
      display: grid;
      grid-template-columns: 1.05fr 0.95fr;
      gap: 24px;
      align-items: center;
    }
    .stack-list { display: grid; gap: 14px; }
    .point-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-left: 4px solid #0f766e;
      border-radius: 12px;
      padding: 16px 18px;
    }
    .point-card h3 {
      margin: 0 0 5px;
      font-size: 16px;
      color: #064e3b;
    }
    .point-card p {
      margin: 0;
      font-size: 13px;
      color: #475569;
    }
    .summary-panel {
      background: linear-gradient(160deg, #064e3b 0%, #0f766e 100%);
      color: #ffffff;
      border-radius: 16px;
      padding: 22px;
      border-bottom: 4px solid #eab308;
      box-shadow: 0 14px 28px rgba(6, 78, 59, 0.16);
    }
    .summary-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 12px;
      font-weight: 700;
      color: #facc15;
      margin-bottom: 14px;
    }
    .summary-box {
      background: #ffffff;
      color: #0f172a;
      border-radius: 12px;
      padding: 16px;
      font-size: 13px;
    }
    .summary-item {
      display: flex;
      justify-content: space-between;
      padding: 8px 0;
      border-bottom: 1px solid #e2e8f0;
    }
    .summary-item:last-child { border-bottom: none; }

    /* Grid 6 Fitur Web */
    .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 18px;
    }
    .feat-box {
      background: #ffffff;
      border-radius: 14px;
      padding: 20px;
      border-top: 4px solid #0f766e;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
    }
    .sec-white .feat-box { background: #f8fafc; }
    .feat-pill {
      display: inline-block;
      background: #fef9c3;
      color: #854d0e;
      border: 1px solid #fde047;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      margin-bottom: 10px;
    }
    .feat-box h3 {
      margin: 0 0 8px;
      font-size: 17px;
      color: #064e3b;
    }
    .feat-box p {
      margin: 0;
      font-size: 13px;
      color: #475569;
    }

    /* Cara Penggunaan Web */
    .steps-2 {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }
    .use-card {
      background: #ffffff;
      border-radius: 14px;
      padding: 20px;
      border-left: 5px solid #0f766e;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
      display: flex;
      gap: 14px;
      align-items: flex-start;
    }
    .use-num {
      width: 34px;
      height: 34px;
      flex-shrink: 0;
      border-radius: 9px;
      background: #064e3b;
      color: #facc15;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
    }
    .use-card h3 {
      margin: 0 0 5px;
      font-size: 16px;
      color: #064e3b;
    }
    .use-card p {
      margin: 0;
      font-size: 13px;
      color: #475569;
    }

    /* FAQ, CTA & Footer */
    .faq-wrap {
      max-width: 860px;
      margin: 0 auto;
      display: grid;
      gap: 10px;
    }
    details {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      padding: 14px 18px;
    }
    .sec-white details { background: #f8fafc; }
    summary {
      font-weight: 700;
      color: #064e3b;
      cursor: pointer;
      font-size: 14px;
      list-style: none;
    }
    details p {
      margin: 10px 0 0;
      font-size: 13px;
      color: #475569;
    }

    .cta-card {
      background: linear-gradient(135deg, #064e3b 0%, #0f766e 100%);
      color: #ffffff;
      border-radius: 18px;
      padding: 36px 28px;
      text-align: center;
      border-bottom: 4px solid #eab308;
      box-shadow: 0 14px 28px rgba(6, 78, 59, 0.18);
    }
    .cta-card h2 {
      margin: 0 0 8px;
      font-size: 26px;
      color: #facc15;
    }
    .cta-card p {
      margin: 0 auto 20px;
      max-width: 620px;
      font-size: 14px;
      color: #ecfdf5;
    }
    .cta-btns {
      display: flex;
      justify-content: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .footer {
      background: #064e3b;
      color: #ecfdf5;
      padding: 38px 24px 22px;
      border-top: 3px solid #eab308;
    }
    .footer-grid {
      max-width: 1140px;
      margin: 0 auto 24px;
      display: grid;
      grid-template-columns: 1.4fr 1fr 1fr;
      gap: 24px;
      font-size: 13px;
    }
    .footer-grid h4 {
      margin: 0 0 10px;
      color: #facc15;
      font-size: 14px;
    }
    .footer-grid a {
      display: block;
      color: #d1fae5;
      text-decoration: none;
      margin-bottom: 6px;
    }
    .footer-grid a:hover { color: #facc15; }
    .footer-bottom {
      max-width: 1140px;
      margin: 0 auto;
      padding-top: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.16);
      text-align: center;
      font-size: 12px;
      color: #a7f3d0;
    }

    @media (max-width: 960px) {
      .cols-3, .split-2, .grid-3, .steps-2, .footer-grid {
        grid-template-columns: 1fr;
      }
      .hero-bar h1 { font-size: 24px; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <a href="#top" class="brand">
      <span class="brand-chip">PAY-MAN</span>
      <span>Pay-man</span>
    </a>

    <nav class="nav-links" aria-label="Navigasi">
      <a href="#alur-otomatis">Alur Otomatis</a>
      <a href="#kendali">Sistem &amp; Kendali</a>
      <a href="#fitur">Fitur Web</a>
      <a href="#cara-pakai">Cara Penggunaan</a>
      <a href="#faq">FAQ</a>
    </nav>

    <div class="nav-actions">
      <a href="<?= htmlspecialchars($link_masuk) ?>" class="btn btn-gold">
        <?= $sudah_login ? 'Masuk ke Sistem' : 'Masuk ke Sistem' ?>
      </a>
      <?php if (!$sudah_login): ?>
        <a href="register.php" class="btn btn-outline-light">Buat Akun</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- 1. Alur 3 Kolom Utama -->
  <section id="top" class="hero-flow">
    <div id="alur-otomatis" class="wrap">
      <div class="hero-bar">
        <div>
          <span class="hero-kicker">Pengenalan Fitur &amp; Penggunaan Web &bull; Periode <?= htmlspecialchars($waktu['bulan_tahun']) ?></span>
          <h1>Absensi, Lembur, dan Gaji Terhubung <span>Otomatis</span></h1>
          <p>
            Kelola kehadiran &amp; lembur, hitung potongan dan gaji otomatis dari absensi periode aktif,
            lalu lihat serta cetak slip gaji dalam satu sistem web terpusat.
          </p>
        </div>
        <div class="nav-actions">
          <a href="<?= htmlspecialchars($link_masuk) ?>" class="btn btn-gold">
            <?= $sudah_login ? 'Buka Data Karyawan' : 'Mulai Masuk' ?>
          </a>
          <a href="#cara-pakai" class="btn btn-outline-light">Cara Penggunaan</a>
        </div>
      </div>

      <div class="cols-3">
        <!-- Kolom 1 -->
        <article class="step-col">
          <div>
            <div class="step-head-row">
              <span class="step-code">LANGKAH 01</span>
              <span class="step-label">Absensi &amp; Lembur</span>
            </div>
            <h2>Catat kehadiran &amp; jam lembur</h2>
            <p>Input status Hadir, Izin, Sakit, atau Alpa beserta jam lembur per tanggal pada periode berjalan.</p>
          </div>
          <div class="mock-card">
            <div class="mock-row"><span>Status Kehadiran</span><span class="badge-ok">Hadir / Izin / Sakit / Alpa</span></div>
            <div class="mock-row"><span>Jam Lembur</span><strong>Otomatis Terakumulasi</strong></div>
            <div class="mock-foot"><span>Periode Aktif</span><span><?= htmlspecialchars($waktu['bulan_tahun']) ?></span></div>
          </div>
        </article>

        <!-- Kolom 2 -->
        <article class="step-col">
          <div>
            <div class="step-head-row">
              <span class="step-code">LANGKAH 02</span>
              <span class="step-label">Proses Gaji Otomatis</span>
            </div>
            <h2>Hitung gaji &amp; potongan otomatis</h2>
            <p>Sistem menarik rekap absensi periode aktif untuk menghitung potongan Alpa dan uang lembur tanpa input manual.</p>
          </div>
          <div class="mock-card">
            <div class="mock-row"><span>Gaji Pokok &amp; Tunjangan</span><strong>Data Karyawan</strong></div>
            <div class="mock-row"><span>Potongan Hari Alpa</span><strong>Otomatis dari Absensi</strong></div>
            <div class="mock-row"><span>Uang Lembur</span><strong>Dari Jam Lembur</strong></div>
            <div class="mock-foot"><span>Mode Proses</span><span>Per NIK / Semua</span></div>
          </div>
        </article>

        <!-- Kolom 3 -->
        <article class="step-col">
          <div>
            <div class="step-head-row">
              <span class="step-code">LANGKAH 03</span>
              <span class="step-label">Slip Gaji &amp; Laporan</span>
            </div>
            <h2>Slip gaji &amp; riwayat bulanan</h2>
            <p>Buka lembar slip gaji terpisah dari daftar, cetak slip resmi, dan pantau laporan bulanan.</p>
          </div>
          <div class="mock-card">
            <div class="mock-row"><span>Penerimaan</span><strong>Gaji Pokok + Tunjangan</strong></div>
            <div class="mock-row"><span>Potongan</span><strong>Potongan Kehadiran</strong></div>
            <div class="mock-foot"><span>Gaji Bersih</span><span>Siap Cetak Slip</span></div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- 2. Ringkasan Alur & Panel Kendali -->
  <section id="kendali" class="sec sec-white">
    <div class="wrap">
      <div class="sec-head">
        <h2>Alur Kerja Otomatis &amp; Terstruktur</h2>
        <p>Setiap bagian saling terhubung agar rekap kehadiran, potongan, uang lembur, dan slip gaji tetap konsisten.</p>
      </div>

      <div class="split-2">
        <div class="stack-list">
          <div class="point-card">
            <h3>Proses Gaji Mengikuti Absensi Tanpa Pilih Status Manual</h3>
            <p>Cukup masukkan NIK karyawan atau klik Proses Semua Karyawan, maka sistem membaca data absensi &amp; lembur pada periode aktif.</p>
          </div>
          <div class="point-card">
            <h3>Tampilan Slip Gaji Terpisah &amp; Siap Cetak</h3>
            <p>Saat membuka detail slip gaji, halaman menampilkan lembar slip gaji resmi dengan rincian penerimaan, potongan, gaji bersih, dan tanda tangan.</p>
          </div>
          <div class="point-card">
            <h3>Riwayat &amp; Pembersihan Data Periode Lalu</h3>
            <p>Riwayat dapat difilter berdasarkan tahun, karyawan, dan status, serta membersihkan data penggajian bulan yang sudah lewat.</p>
          </div>
        </div>

        <div class="summary-panel">
          <div class="summary-top">
            <span>RINGKASAN MODUL APLIKASI</span>
            <span>WIB REAL-TIME</span>
          </div>
          <div class="summary-box">
            <div class="summary-item"><span>Data Karyawan &amp; Jabatan</span><strong>NIK, Gaji &amp; Tunjangan</strong></div>
            <div class="summary-item"><span>Absensi &amp; Lembur</span><strong>Hadir, Izin, Sakit, Alpa</strong></div>
            <div class="summary-item"><span>Proses Gaji</span><strong>Otomatis dari Absensi</strong></div>
            <div class="summary-item"><span>Slip Gaji &amp; Laporan</span><strong>Detail Cetak &amp; Rekap</strong></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Fitur-Fitur Web -->
  <section id="fitur" class="sec">
    <div class="wrap">
      <div class="sec-head">
        <h2>Fitur-Fitur Utama Web</h2>
        <p>Seluruh fitur yang tersedia pada sistem informasi penggajian ini.</p>
      </div>

      <div class="grid-3">
        <div class="feat-box">
          <span class="feat-pill">KARYAWAN &amp; JABATAN</span>
          <h3>Data Karyawan &amp; Tunjangan</h3>
          <p>Menambah data karyawan, memilih jabatan dengan preset gaji &amp; tunjangan, serta memperbarui nominal tunjangan.</p>
        </div>
        <div class="feat-box">
          <span class="feat-pill">KEHADIRAN &amp; LEMBUR</span>
          <h3>Absensi &amp; Lembur</h3>
          <p>Mencatat kehadiran harian dan jam lembur serta menampilkan rekap estimasi potongan dan uang lembur.</p>
        </div>
        <div class="feat-box">
          <span class="feat-pill">PENGGAJIAN OTOMATIS</span>
          <h3>Proses Gaji Otomatis</h3>
          <p>Menghitung gaji bersih otomatis berdasarkan absensi periode aktif untuk satu NIK maupun seluruh karyawan.</p>
        </div>
        <div class="feat-box">
          <span class="feat-pill">DOKUMEN SLIP</span>
          <h3>Slip Gaji Karyawan</h3>
          <p>Menampilkan detail slip gaji secara terpisah dari tabel daftar lengkap dengan tombol cetak slip gaji.</p>
        </div>
        <div class="feat-box">
          <span class="feat-pill">RIWAYAT &amp; REKAP</span>
          <h3>Riwayat &amp; Laporan Bulanan</h3>
          <p>Menyaring riwayat gaji berdasarkan tahun, karyawan, dan status serta menyediakan laporan bulanan.</p>
        </div>
        <div class="feat-box">
          <span class="feat-pill">WAKTU SISTEM</span>
          <h3>Periode &amp; Jam Real-Time</h3>
          <p>Menampilkan tanggal, periode aktif, dan waktu WIB secara real-time di seluruh halaman aplikasi.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. Cara Penggunaan Web -->
  <section id="cara-pakai" class="sec sec-white">
    <div class="wrap">
      <div class="sec-head">
        <h2>Cara Penggunaan Web</h2>
        <p>Ikuti langkah berikut untuk menggunakan aplikasi dari awal masuk hingga slip gaji tercetak.</p>
      </div>

      <div class="steps-2">
        <div class="use-card">
          <div class="use-num">1</div>
          <div>
            <h3>Masuk ke Akun Sistem</h3>
            <p>Buka halaman <strong>Login</strong>, masukkan nama pengguna dan password Anda, lalu masuk ke sistem.</p>
          </div>
        </div>

        <div class="use-card">
          <div class="use-num">2</div>
          <div>
            <h3>Kelola Data Karyawan &amp; Jabatan</h3>
            <p>Pada halaman utama, tambahkan data karyawan dan atur jabatan serta tunjangannya.</p>
          </div>
        </div>

        <div class="use-card">
          <div class="use-num">3</div>
          <div>
            <h3>Catat Absensi &amp; Lembur</h3>
            <p>Buka menu <strong>Absensi &amp; Lembur</strong> untuk menginput kehadiran harian dan jam lembur pada periode aktif.</p>
          </div>
        </div>

        <div class="use-card">
          <div class="use-num">4</div>
          <div>
            <h3>Proses Gaji &amp; Cetak Slip Gaji</h3>
            <p>Jalankan <strong>Proses Gaji</strong> otomatis, lalu buka <strong>Slip Gaji</strong> untuk melihat atau mencetak slip dan cek <strong>Laporan Bulanan</strong>.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. FAQ & CTA -->
  <section id="faq" class="sec">
    <div class="wrap">
      <div class="sec-head">
        <h2>Pertanyaan yang Sering Diajukan</h2>
        <p>Jawaban singkat mengenai cara kerja fitur pada web ini.</p>
      </div>

      <div class="faq-wrap">
        <details>
          <summary>Apakah status kehadiran perlu dipilih manual saat proses gaji?</summary>
          <p>Tidak. Sistem membaca rekap kehadiran dan jam lembur secara otomatis dari data Absensi &amp; Lembur pada periode aktif.</p>
        </details>
        <details>
          <summary>Bagaimana potongan Alpa dan uang lembur dihitung?</summary>
          <p>Potongan dihitung dari jumlah hari Alpa pada periode aktif, sedangkan uang lembur dihitung dari akumulasi jam lembur karyawan.</p>
        </details>
        <details>
          <summary>Apakah slip gaji tampil terpisah dari daftar riwayat?</summary>
          <p>Ya. Saat membuka detail slip gaji, halaman menampilkan lembar slip gaji secara terpisah beserta tombol kembali ke daftar dan cetak.</p>
        </details>
      </div>

      <div style="margin-top: 38px;">
        <div class="cta-card">
          <h2>Siap Menggunakan Sistem Penggajian?</h2>
          <p>Masuk ke aplikasi untuk mulai mencatat absensi, memproses gaji otomatis, dan mencetak slip gaji.</p>
          <div class="cta-btns">
            <a href="<?= htmlspecialchars($link_masuk) ?>" class="btn btn-gold">
              <?= $sudah_login ? 'Ke Halaman Utama' : 'Masuk ke Sistem Sekarang' ?>
            </a>
            <a href="#alur-otomatis" class="btn btn-outline-light">Kembali ke Atas</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="footer-grid">
      <div>
        <h4>Pay-man</h4>
        <p style="margin:0;color:#d1fae5;">
          Aplikasi web untuk pengelolaan data karyawan, absensi &amp; lembur, proses gaji otomatis, slip gaji, dan laporan bulanan.
        </p>
      </div>
      <div>
        <h4>Navigasi Pengenalan</h4>
        <a href="#alur-otomatis">Alur Otomatis</a>
        <a href="#fitur">Fitur Web</a>
        <a href="#cara-pakai">Cara Penggunaan</a>
        <a href="#faq">FAQ</a>
      </div>
      <div>
        <h4>Akses Sistem</h4>
        <a href="<?= htmlspecialchars($link_masuk) ?>"><?= $sudah_login ? 'Dashboard Karyawan' : 'Login Akun' ?></a>
        <?php if (!$sudah_login): ?>
          <a href="register.php">Buat Akun Baru</a>
        <?php endif; ?>
        <span style="display:block;color:#facc15;margin-top:8px;">Waktu: <?= htmlspecialchars($waktu['label_waktu']) ?></span>
      </div>
    </div>
    <div class="footer-bottom">
      Pay-man &bull; Periode <?= htmlspecialchars($waktu['bulan_tahun']) ?>
    </div>
  </footer>
</body>
</html>