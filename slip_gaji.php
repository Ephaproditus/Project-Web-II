<?php
session_start();
require_once 'waktu_realtime.php';
require_once 'auth_user.php';

$waktu = getWaktuSekarang();
$nama_user = getNamaAdminAktif();

if (!isset($conn) || !($conn instanceof mysqli)) {
    $conn = new mysqli('localhost', 'root', '', 'db_penggajian_v2');
    if ($conn->connect_error) {
        die("Koneksi database gagal: " . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
}

$nama_bulan_map = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];

$selected_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$detail_slip = null;

if ($selected_id > 0) {
    $stmtD = $conn->prepare("
        SELECT p.*, k.nama, k.jabatan
        FROM penggajian p
        JOIN karyawan k ON p.nik = k.nik
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmtD->bind_param("i", $selected_id);
    $stmtD->execute();
    $detail_slip = $stmtD->get_result()->fetch_assoc();
    $stmtD->close();
}

$daftar_slip = $conn->query("
    SELECT p.*, k.nama, k.jabatan
    FROM penggajian p
    JOIN karyawan k ON p.nik = k.nik
    ORDER BY p.id DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Slip Gaji - Sistem Informasi Penggajian Karyawan</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: #f3f6f4;
      color: #1f2933;
      overflow-x: hidden;
    }
    .topbar {
      background: #0f766e;
      border-bottom: 3px solid #eab308;
      color: #ffffff;
      padding: 16px 28px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .topbar h1 { margin: 0; font-size: 22px; color: #facc15; }
    .topbar p { margin: 4px 0 0; font-size: 13px; color: #e6fffa; }
    .topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .clock-pill {
      background: #065f46;
      color: #facc15;
      border: 1px solid #facc15;
      padding: 7px 14px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: bold;
    }
    .btn {
      display: inline-block;
      padding: 8px 14px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
      font-size: 13px;
      border: none;
      cursor: pointer;
    }
    .btn-primary { background: #0f766e; color: #fff; }
    .btn-primary:hover { background: #065f46; }
    .btn-secondary { background: #e2e8f0; color: #1e293b; }
    .btn-secondary:hover { background: #cbd5e1; }
    .btn-danger { background: #dc2626; color: #fff; }

    .layout-wrapper { display: flex; min-height: calc(100vh - 82px); }
    .sidebar {
      width: 240px;
      flex-shrink: 0;
      background: #064e3b;
      color: #ffffff;
      padding: 18px 12px;
      border-right: 3px solid #eab308;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .sidebar-title {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #facc15;
      padding: 6px 12px 8px;
      font-weight: bold;
    }
    .sidebar-link {
      display: block;
      padding: 10px 14px;
      border-radius: 8px;
      color: #ecfdf5;
      text-decoration: none;
      font-size: 14px;
    }
    .sidebar-link:hover { background: #0f766e; color: #ffffff; }
    .sidebar-link.active {
      background: #0f766e;
      color: #facc15;
      font-weight: bold;
      border-left: 3px solid #facc15;
    }
    .sidebar-divider { height: 1px; background: rgba(255, 255, 255, 0.15); margin: 8px 10px; }
    .sidebar-link.logout-link { color: #fca5a5; }
    .sidebar-link.logout-link:hover { background: rgba(220, 38, 38, 0.25); color: #ffffff; }

    .container { flex: 1; min-width: 0; width: 100%; max-width: 1120px; margin: 24px auto; padding: 0 22px; }
    .card {
      background: #ffffff;
      border-radius: 10px;
      border-top: 4px solid #0f766e;
      padding: 20px 24px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }
    .card h2 { margin: 0 0 14px; color: #065f46; font-size: 19px; }

    .slip-toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 18px;
    }
    .slip-sheet {
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      background: #ffffff;
      overflow: hidden;
    }
    .slip-header {
      background: #064e3b;
      color: #ffffff;
      padding: 18px 24px;
      border-bottom: 3px solid #eab308;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      flex-wrap: wrap;
      gap: 12px;
    }
    .slip-company { margin: 0; font-size: 18px; color: #facc15; letter-spacing: 0.02em; }
    .slip-subtitle { margin: 4px 0 0; font-size: 12px; color: #d1fae5; }
    .slip-doc-meta { text-align: right; font-size: 12px; line-height: 1.6; color: #ecfdf5; }

    .slip-body { padding: 22px 24px; }
    .slip-info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px 28px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 14px 18px;
      margin-bottom: 20px;
      font-size: 13px;
    }
    .slip-info-item {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      padding: 4px 0;
    }
    .slip-info-label { color: #64748b; }
    .slip-info-val { font-weight: bold; color: #0f172a; text-align: right; }

    .rincian-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
      margin-bottom: 18px;
    }
    .rincian-box {
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 14px 16px;
      background: #ffffff;
    }
    .rincian-title {
      margin: 0 0 10px;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #065f46;
      border-bottom: 1px solid #e2e8f0;
      padding-bottom: 6px;
    }
    .line-item {
      display: flex;
      justify-content: space-between;
      padding: 6px 0;
      font-size: 13px;
      border-bottom: 1px dashed #e5e7eb;
    }
    .line-item:last-child { border-bottom: none; font-weight: bold; padding-top: 8px; }

    .net-pay-box {
      background: #ecfdf5;
      border: 2px solid #0f766e;
      border-radius: 8px;
      padding: 14px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 22px;
    }
    .net-pay-label { font-size: 14px; font-weight: bold; color: #065f46; }
    .net-pay-amount { font-size: 20px; font-weight: bold; color: #064e3b; }

    .sign-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-top: 12px;
      font-size: 13px;
      text-align: center;
    }
    .sign-space { height: 56px; border-bottom: 1px solid #94a3b8; width: 70%; margin: 10px auto 6px; }

    table { width: 100%; border-collapse: collapse; }
    th { background: #065f46; color: #ffffff; padding: 11px 12px; text-align: left; font-size: 13px; }
    td { padding: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px; }

    @media print {
      .topbar, .sidebar, .no-print, .daftar-section { display: none !important; }
      body { background: #ffffff; }
      .container { margin: 0; padding: 0; max-width: 100%; }
      .card { box-shadow: none; border: none; padding: 0; margin: 0; }
      .slip-sheet { border: 1px solid #334155; }
    }
    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
      .slip-info-grid, .rincian-grid, .sign-grid { grid-template-columns: 1fr; }
      .slip-doc-meta { text-align: left; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <h1>Sistem Informasi Penggajian Karyawan</h1>
      <p>Manajemen Penggajian &amp; Kehadiran Otomatis &bull; Periode Real-Time: <strong><?= htmlspecialchars($waktu['bulan_tahun']) ?></strong></p>
    </div>
    <div class="topbar-right">
      <span id="jamRealtimeSlip" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
      <span>Halo, <strong><?= htmlspecialchars($nama_user) ?></strong></span>
      <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
  </header>

  <div class="layout-wrapper">
    <aside class="sidebar" aria-label="Menu Samping">
      <div class="sidebar-title">Menu Utama</div>
      <a href="index.php" class="sidebar-link">Data Karyawan</a>
      <a href="jabatan_tunjangan.php" class="sidebar-link">Jabatan</a>
      <a href="absensi_lembur.php" class="sidebar-link">Absensi &amp; Lembur</a>
      <a href="proses_gaji.php" class="sidebar-link">Proses Gaji</a>
      <a href="slip_gaji.php" class="sidebar-link active">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <?php if ($detail_slip): ?>
        <?php
          $gp = (float) $detail_slip['gaji_pokok'];
          $tj = (float) $detail_slip['tunjangan'];
          $pot = (float) $detail_slip['potongan'];
          $bersih = (float) $detail_slip['gaji_bersih'];
          $total_penerimaan = $gp + $tj;

          $bt = (string) $detail_slip['bulan_tahun'];
          $p_split = explode('-', $bt);
          $periode_teks = (count($p_split) === 2 && isset($nama_bulan_map[$p_split[1]]))
              ? $nama_bulan_map[$p_split[1]] . ' ' . $p_split[0] . ' (' . $bt . ')'
              : $bt;
        ?>
        <section class="card">
          <div class="slip-toolbar no-print">
            <a href="slip_gaji.php" class="btn btn-secondary">&larr; Kembali ke Daftar Slip</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Cetak Slip Gaji</button>
          </div>

          <div class="slip-sheet">
            <div class="slip-header">
              <div>
                <h2 class="slip-company">SLIP GAJI KARYAWAN</h2>
                <p class="slip-subtitle">Dokumen Resmi Pembayaran Gaji &bull; Sistem Informasi Penggajian</p>
              </div>
              <div class="slip-doc-meta">
                <div><strong>No. Slip:</strong> #<?= (int) $detail_slip['id'] ?></div>
                <div><strong>Periode:</strong> <?= htmlspecialchars($periode_teks) ?></div>
                <div><strong>Tanggal Proses:</strong> <?= htmlspecialchars($detail_slip['tanggal']) ?></div>
              </div>
            </div>

            <div class="slip-body">
              <div class="slip-info-grid">
                <div class="slip-info-item">
                  <span class="slip-info-label">NIK</span>
                  <span class="slip-info-val"><?= htmlspecialchars($detail_slip['nik']) ?></span>
                </div>
                <div class="slip-info-item">
                  <span class="slip-info-label">Nama Karyawan</span>
                  <span class="slip-info-val"><?= htmlspecialchars($detail_slip['nama']) ?></span>
                </div>
                <div class="slip-info-item">
                  <span class="slip-info-label">Jabatan</span>
                  <span class="slip-info-val"><?= htmlspecialchars($detail_slip['jabatan']) ?></span>
                </div>
                <div class="slip-info-item">
                  <span class="slip-info-label">Status Kehadiran</span>
                  <span class="slip-info-val"><?= htmlspecialchars($detail_slip['status_kehadiran']) ?></span>
                </div>
              </div>

              <div class="rincian-grid">
                <div class="rincian-box">
                  <h3 class="rincian-title">Penerimaan</h3>
                  <div class="line-item">
                    <span>Gaji Pokok</span>
                    <span>Rp <?= number_format($gp, 0, ',', '.') ?></span>
                  </div>
                  <div class="line-item">
                    <span>Tunjangan</span>
                    <span>Rp <?= number_format($tj, 0, ',', '.') ?></span>
                  </div>
                  <div class="line-item">
                    <span>Total Penerimaan</span>
                    <span>Rp <?= number_format($total_penerimaan, 0, ',', '.') ?></span>
                  </div>
                </div>

                <div class="rincian-box">
                  <h3 class="rincian-title">Potongan</h3>
                  <div class="line-item">
                    <span>Potongan Kehadiran (<?= htmlspecialchars($detail_slip['status_kehadiran']) ?>)</span>
                    <span>Rp <?= number_format($pot, 0, ',', '.') ?></span>
                  </div>
                  <div class="line-item">
                    <span>Potongan Lainnya</span>
                    <span>Rp 0</span>
                  </div>
                  <div class="line-item">
                    <span>Total Potongan</span>
                    <span>Rp <?= number_format($pot, 0, ',', '.') ?></span>
                  </div>
                </div>
              </div>

              <div class="net-pay-box">
                <span class="net-pay-label">GAJI BERSIH DITERIMA (TAKE HOME PAY)</span>
                <span class="net-pay-amount">Rp <?= number_format($bersih, 0, ',', '.') ?></span>
              </div>

              <div class="sign-grid">
                <div>
                  <div>Disetujui Oleh,</div>
                  <div class="sign-space"></div>
                  <strong><?= htmlspecialchars($nama_user) ?></strong>
                </div>
                <div>
                  <div>Penerima,</div>
                  <div class="sign-space"></div>
                  <strong><?= htmlspecialchars($detail_slip['nama']) ?></strong>
                </div>
              </div>
            </div>
          </div>
        </section>
      <?php else: ?>
        <section class="card daftar-section">
          <h2>Daftar Slip Gaji (Hasil Penggajian)</h2>
          <table>
            <thead>
              <tr>
                <th>ID Slip</th>
                <th>Periode</th>
                <th>NIK</th>
                <th>Nama</th>
                <th>Jabatan</th>
                <th>Status</th>
                <th>Gaji Bersih</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftar_slip && $daftar_slip->num_rows > 0): ?>
                <?php while ($sl = $daftar_slip->fetch_assoc()): ?>
                  <tr>
                    <td>#<?= (int) $sl['id'] ?></td>
                    <td><?= htmlspecialchars($sl['bulan_tahun']) ?></td>
                    <td><strong><?= htmlspecialchars($sl['nik']) ?></strong></td>
                    <td><?= htmlspecialchars($sl['nama']) ?></td>
                    <td><?= htmlspecialchars($sl['jabatan']) ?></td>
                    <td><?= htmlspecialchars($sl['status_kehadiran']) ?></td>
                    <td><strong>Rp <?= number_format((float)$sl['gaji_bersih'], 0, ',', '.') ?></strong></td>
                    <td>
                      <a href="slip_gaji.php?id=<?= (int)$sl['id'] ?>" class="btn btn-primary">Lihat Slip</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8">Belum ada slip gaji yang dihasilkan dari proses penggajian.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </section>
      <?php endif; ?>
    </main>
  </div>

  <script>
    function updateJamSlip() {
      const now = new Date();
      const formatted = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
      }).format(now).replace(/\./g, ':');
      const el = document.getElementById('jamRealtimeSlip');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamSlip, 1000);
  </script>
</body>
</html>