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

$nama_bulan_singkat = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
];

$rekap_bulanan = $conn->query("
    SELECT
        bulan_tahun,
        COUNT(*) AS jumlah_karyawan,
        SUM(gaji_pokok) AS total_gaji_pokok,
        SUM(tunjangan) AS total_tunjangan,
        SUM(potongan) AS total_potongan,
        SUM(gaji_bersih) AS total_gaji_bersih
    FROM penggajian
    GROUP BY bulan_tahun
    ORDER BY bulan_tahun DESC
");

$rows_bulanan = [];
$grafik_rows = [];
if ($rekap_bulanan && $rekap_bulanan->num_rows > 0) {
    while ($lap = $rekap_bulanan->fetch_assoc()) {
        $rows_bulanan[] = $lap;
    }
    $grafik_rows = array_reverse($rows_bulanan);
}

$chart_labels = [];
$chart_values = [];
foreach ($grafik_rows as $gr) {
    $bt = (string) $gr['bulan_tahun'];
    $parts = explode('-', $bt);
    $chart_labels[] = (count($parts) === 2 && isset($nama_bulan_singkat[$parts[1]]))
        ? $nama_bulan_singkat[$parts[1]] . ' ' . $parts[0]
        : $bt;
    $chart_values[] = (float) $gr['total_gaji_bersih'];
}

$penggajian_terbaru = [];
$res_terbaru = $conn->query("
    SELECT p.id, p.bulan_tahun, p.gaji_bersih, k.nama, k.jabatan
    FROM penggajian p
    JOIN karyawan k ON p.nik = k.nik
    ORDER BY p.bulan_tahun DESC, p.id DESC
    LIMIT 6
");
if ($res_terbaru && $res_terbaru->num_rows > 0) {
    while ($tb = $res_terbaru->fetch_assoc()) {
        $penggajian_terbaru[] = $tb;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Bulanan - Sistem Informasi Penggajian Karyawan</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
      padding: 7px 13px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
      font-size: 13px;
      border: none;
      cursor: pointer;
    }
    .btn-primary { background: #0f766e; color: #fff; }
    .btn-slip-blue { background: #2563eb; color: #fff; padding: 7px 13px; border-radius: 6px; font-size: 12.5px; font-weight: bold; text-decoration: none; white-space: nowrap; }
    .btn-slip-blue:hover { background: #1d4ed8; }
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
      margin-bottom: 22px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }
    .card h2 { margin: 0 0 14px; color: #065f46; font-size: 19px; }

    .analytics-grid {
      display: grid;
      grid-template-columns: 1.45fr 1fr;
      gap: 20px;
      margin-bottom: 22px;
      align-items: start;
    }
    .analytics-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px 22px;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
      border: 1px solid #e2e8f0;
    }
    .analytics-card h3 {
      margin: 0 0 16px;
      font-size: 16px;
      font-weight: bold;
      color: #0f172a;
    }
    .chart-box {
      position: relative;
      height: 290px;
      width: 100%;
    }
    .recent-table {
      width: 100%;
      border-collapse: collapse;
    }
    .recent-table th {
      background: transparent;
      color: #64748b;
      font-size: 12px;
      font-weight: 600;
      padding: 8px 6px;
      border-bottom: 1px solid #e2e8f0;
      text-align: left;
    }
    .recent-table td {
      padding: 11px 6px;
      border-bottom: 1px solid #f1f5f9;
      font-size: 13px;
      vertical-align: middle;
    }
    .recent-table tr:last-child td { border-bottom: none; }
    .recent-name {
      display: block;
      font-weight: bold;
      color: #0f172a;
      font-size: 13.5px;
    }
    .recent-role {
      display: block;
      font-size: 12px;
      color: #64748b;
      margin-top: 2px;
    }
    .recent-salary {
      font-weight: 600;
      color: #1e293b;
      white-space: nowrap;
    }

    table.rekap-table { width: 100%; border-collapse: collapse; }
    table.rekap-table th { background: #065f46; color: #ffffff; padding: 11px 12px; text-align: left; font-size: 13px; }
    table.rekap-table td { padding: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px; }

    @media print {
      .topbar, .sidebar, .no-print { display: none !important; }
      .container { margin: 0; padding: 0; max-width: 100%; }
      .card, .analytics-card { box-shadow: none; border: 1px solid #cbd5e1; }
    }
    @media (max-width: 960px) {
      .analytics-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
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
      <span id="jamRealtimeLaporan" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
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
      <a href="slip_gaji.php" class="sidebar-link">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link active">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <section class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
          <h2 style="margin:0;">Laporan Penggajian Bulanan</h2>
          <button type="button" onclick="window.print()" class="btn btn-primary no-print">Cetak Laporan</button>
        </div>

        <table class="rekap-table">
          <thead>
            <tr>
              <th>Periode</th>
              <th>Jumlah Data</th>
              <th>Total Gaji Pokok</th>
              <th>Total Tunjangan</th>
              <th>Total Potongan</th>
              <th>Total Gaji Bersih</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($rows_bulanan)): ?>
              <?php foreach ($rows_bulanan as $lap): ?>
                <?php
                  $bt = (string) $lap['bulan_tahun'];
                  $parts = explode('-', $bt);
                  $label_bln = (count($parts) === 2 && isset($nama_bulan_map[$parts[1]]))
                      ? $nama_bulan_map[$parts[1]] . ' ' . $parts[0] . ' (' . $bt . ')'
                      : $bt;
                ?>
                <tr>
                  <td><strong><?= htmlspecialchars($label_bln) ?></strong></td>
                  <td><?= (int) $lap['jumlah_karyawan'] ?></td>
                  <td>Rp <?= number_format((float)$lap['total_gaji_pokok'], 0, ',', '.') ?></td>
                  <td>Rp <?= number_format((float)$lap['total_tunjangan'], 0, ',', '.') ?></td>
                  <td>Rp <?= number_format((float)$lap['total_potongan'], 0, ',', '.') ?></td>
                  <td><strong>Rp <?= number_format((float)$lap['total_gaji_bersih'], 0, ',', '.') ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">Belum ada laporan penggajian bulanan.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </section>

      <section class="analytics-grid">
        <div class="analytics-card">
          <h3>Grafik Pengeluaran Gaji</h3>
          <div class="chart-box">
            <canvas id="grafikPengeluaranGaji"></canvas>
          </div>
        </div>

        <div class="analytics-card">
          <h3>Penggajian Terbaru</h3>
          <div style="overflow-x:auto;">
            <table class="recent-table">
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>Gaji Bersih</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($penggajian_terbaru)): ?>
                  <?php foreach ($penggajian_terbaru as $item): ?>
                    <tr>
                      <td>
                        <span class="recent-name"><?= htmlspecialchars($item['nama']) ?></span>
                        <span class="recent-role"><?= htmlspecialchars($item['jabatan']) ?></span>
                      </td>
                      <td>
                        <span class="recent-salary">Rp <?= number_format((float)$item['gaji_bersih'], 0, ',', '.') ?></span>
                      </td>
                      <td>
                        <a href="slip_gaji.php?id=<?= (int)$item['id'] ?>" class="btn-slip-blue">Cetak Slip</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="3">Belum ada data penggajian terbaru.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const chartLabels = <?= json_encode($chart_labels) ?>;
    const chartValues = <?= json_encode($chart_values) ?>;

    function formatRupiahSingkat(val) {
      if (val === 0) return 'Rp 0';
      return 'Rp ' + Number(val).toLocaleString('id-ID');
    }

    const ctxGrafik = document.getElementById('grafikPengeluaranGaji');
    if (ctxGrafik) {
      new Chart(ctxGrafik, {
        type: 'line',
        data: {
          labels: chartLabels.length ? chartLabels : ['<?= htmlspecialchars($waktu['bulan_tahun']) ?>'],
          datasets: [{
            label: 'Pengeluaran Gaji Bersih',
            data: chartValues.length ? chartValues : [0],
            borderColor: '#2563eb',
            backgroundColor: 'rgba(59, 130, 246, 0.14)',
            borderWidth: 2.5,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#2563eb',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 1.5,
            fill: true,
            tension: 0.35
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function(context) {
                  return 'Pengeluaran: ' + formatRupiahSingkat(context.parsed.y);
                }
              }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              ticks: { color: '#64748b', font: { size: 11 } }
            },
            y: {
              beginAtZero: true,
              grid: { color: '#e2e8f0' },
              border: { display: false },
              ticks: {
                color: '#64748b',
                font: { size: 11 },
                callback: function(value) {
                  return formatRupiahSingkat(value);
                }
              }
            }
          }
        }
      });
    }

    function updateJamLaporan() {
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
      const el = document.getElementById('jamRealtimeLaporan');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamLaporan, 1000);
  </script>
</body>
</html>