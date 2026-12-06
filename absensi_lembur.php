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

$conn->query("
    CREATE TABLE IF NOT EXISTS absensi_lembur (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nik VARCHAR(20) NOT NULL,
        tanggal DATE NOT NULL,
        bulan_tahun VARCHAR(7) NOT NULL,
        status_absensi ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
        jam_lembur DECIMAL(5,1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (nik) REFERENCES karyawan(nik) ON DELETE CASCADE ON UPDATE CASCADE
    )
");

$nama_bulan = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember',
];

$parts_now = explode('-', $waktu['bulan_tahun']);
$tahun_sekarang = $parts_now[0] ?? '2026';
$bulan_sekarang = $parts_now[1] ?? '12';

$bulan_pilih = $_GET['bulan'] ?? ($_POST['bulan_periode'] ?? $bulan_sekarang);
$tahun_pilih = $_GET['tahun'] ?? ($_POST['tahun_periode'] ?? $tahun_sekarang);

if (!isset($nama_bulan[$bulan_pilih])) {
    $bulan_pilih = $bulan_sekarang;
}
if (!preg_match('/^\d{4}$/', (string) $tahun_pilih)) {
    $tahun_pilih = $tahun_sekarang;
}

$periode_aktif = $tahun_pilih . '-' . $bulan_pilih;
$label_periode = $nama_bulan[$bulan_pilih] . ' ' . $tahun_pilih;

$notif = $_SESSION['flash_notif'] ?? '';
$tipe_notif = $_SESSION['flash_tipe'] ?? '';
unset($_SESSION['flash_notif'], $_SESSION['flash_tipe']);

if (isset($_GET['hapus_absensi'])) {
    $id_hapus = (int) $_GET['hapus_absensi'];
    if ($id_hapus > 0) {
        $del = $conn->prepare("DELETE FROM absensi_lembur WHERE id = ?");
        $del->bind_param("i", $id_hapus);
        if ($del->execute()) {
            $_SESSION['flash_notif'] = "Catatan absensi berhasil dihapus.";
            $_SESSION['flash_tipe'] = 'success';
        } else {
            $_SESSION['flash_notif'] = "Gagal menghapus catatan absensi.";
            $_SESSION['flash_tipe'] = 'error';
        }
        $del->close();
    }
    header("Location: absensi_lembur.php?bulan=" . urlencode($bulan_pilih) . "&tahun=" . urlencode($tahun_pilih));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_absensi'])) {
    $id_absensi     = (int) ($_POST['id_absensi'] ?? 0);
    $tanggal_edit   = trim($_POST['tanggal_edit'] ?? '');
    $status_edit    = $_POST['status_absensi_edit'] ?? 'Hadir';
    $lembur_edit    = max(0, min(24, (float) ($_POST['jam_lembur_edit'] ?? 0)));

    $allowed_status = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
    if (!in_array($status_edit, $allowed_status, true)) {
        $status_edit = 'Hadir';
    }

    if ($id_absensi <= 0 || $tanggal_edit === '') {
        $_SESSION['flash_notif'] = "ID catatan dan tanggal absensi wajib diisi.";
        $_SESSION['flash_tipe'] = 'error';
    } else {
        $bulan_tahun_baru = substr($tanggal_edit, 0, 7);
        $upd = $conn->prepare("
            UPDATE absensi_lembur
            SET tanggal = ?, bulan_tahun = ?, status_absensi = ?, jam_lembur = ?
            WHERE id = ?
        ");
        $upd->bind_param("sssdi", $tanggal_edit, $bulan_tahun_baru, $status_edit, $lembur_edit, $id_absensi);
        if ($upd->execute()) {
            $_SESSION['flash_notif'] = "Catatan absensi berhasil diperbarui.";
            $_SESSION['flash_tipe'] = 'success';
        } else {
            $_SESSION['flash_notif'] = "Gagal memperbarui catatan absensi: " . $conn->error;
            $_SESSION['flash_tipe'] = 'error';
        }
        $upd->close();
    }

    header("Location: absensi_lembur.php?bulan=" . urlencode($bulan_pilih) . "&tahun=" . urlencode($tahun_pilih));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_absensi'])) {
    $nik            = trim($_POST['nik'] ?? '');
    $tanggal        = trim($_POST['tanggal'] ?? $waktu['tanggal']);
    $status_absensi = $_POST['status_absensi'] ?? 'Hadir';
    $jam_lembur     = max(0, (float) ($_POST['jam_lembur'] ?? 0));

    $allowed_status = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
    if (!in_array($status_absensi, $allowed_status, true)) {
        $status_absensi = 'Hadir';
    }

    $bulan_tahun_catatan = substr($tanggal, 0, 7);

    if ($nik === '' || $tanggal === '') {
        $notif = "Karyawan dan tanggal wajib diisi.";
        $tipe_notif = 'error';
    } else {
        $cekK = $conn->prepare("SELECT nik, nama FROM karyawan WHERE nik = ? LIMIT 1");
        $cekK->bind_param("s", $nik);
        $cekK->execute();
        $kar = $cekK->get_result()->fetch_assoc();
        $cekK->close();

        if (!$kar) {
            $notif = "Data karyawan tidak ditemukan.";
            $tipe_notif = 'error';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO absensi_lembur (nik, tanggal, bulan_tahun, status_absensi, jam_lembur)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssd", $nik, $tanggal, $bulan_tahun_catatan, $status_absensi, $jam_lembur);

            if ($stmt->execute()) {
                $p_parts = explode('-', $bulan_tahun_catatan);
                $thn_redirect = $p_parts[0] ?? $tahun_pilih;
                $bln_redirect = $p_parts[1] ?? $bulan_pilih;
                $_SESSION['flash_notif'] = "Absensi {$kar['nama']} ({$status_absensi}) tanggal {$tanggal} berhasil disimpan.";
                $_SESSION['flash_tipe'] = 'success';
                header("Location: absensi_lembur.php?bulan=" . urlencode($bln_redirect) . "&tahun=" . urlencode($thn_redirect));
                exit;
            } else {
                $notif = "Gagal menyimpan absensi: " . $conn->error;
                $tipe_notif = 'error';
            }
            $stmt->close();
        }
    }
}

$karyawan_res = $conn->query("SELECT nik, nama, jabatan, gaji_pokok, tunjangan FROM karyawan ORDER BY nama ASC, nik ASC");
$karyawan_rows = [];
if ($karyawan_res) {
    while ($k = $karyawan_res->fetch_assoc()) {
        $karyawan_rows[] = $k;
    }
}

$rekap_map = [];
foreach ($karyawan_rows as $k) {
    $rekap_map[$k['nik']] = [
        'nik'        => $k['nik'],
        'nama'       => $k['nama'],
        'jabatan'    => $k['jabatan'],
        'gaji_pokok' => (float) $k['gaji_pokok'],
        'hadir'      => 0,
        'izin'       => 0,
        'sakit'      => 0,
        'alpa'       => 0,
        'lembur_jam' => 0.0,
    ];
}

$stmtR = $conn->prepare("
    SELECT nik, status_absensi, SUM(jam_lembur) AS total_lembur, COUNT(*) AS jml
    FROM absensi_lembur
    WHERE bulan_tahun = ?
    GROUP BY nik, status_absensi
");
$stmtR->bind_param("s", $periode_aktif);
$stmtR->execute();
$resR = $stmtR->get_result();
while ($r = $resR->fetch_assoc()) {
    $nik_r = $r['nik'];
    if (!isset($rekap_map[$nik_r])) {
        continue;
    }
    $st = $r['status_absensi'];
    $jml = (int) $r['jml'];
    $lembur = (float) $r['total_lembur'];

    if ($st === 'Hadir') {
        $rekap_map[$nik_r]['hadir'] += $jml;
    } elseif ($st === 'Izin') {
        $rekap_map[$nik_r]['izin'] += $jml;
    } elseif ($st === 'Sakit') {
        $rekap_map[$nik_r]['sakit'] += $jml;
    } elseif ($st === 'Alpa') {
        $rekap_map[$nik_r]['alpa'] += $jml;
    }
    $rekap_map[$nik_r]['lembur_jam'] += $lembur;
}
$stmtR->close();

$stmtC = $conn->prepare("
    SELECT a.id, a.tanggal, a.nik, a.status_absensi, a.jam_lembur, k.nama, k.jabatan
    FROM absensi_lembur a
    JOIN karyawan k ON a.nik = k.nik
    WHERE a.bulan_tahun = ?
    ORDER BY a.tanggal DESC, a.id DESC
");
$stmtC->bind_param("s", $periode_aktif);
$stmtC->execute();
$catatan_list = $stmtC->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Absensi &amp; Lembur - Sistem Informasi Penggajian Karyawan</title>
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
    .topbar h1 {
      margin: 0;
      font-size: 22px;
      color: #facc15;
    }
    .topbar p {
      margin: 4px 0 0;
      font-size: 13px;
      color: #e6fffa;
    }
    .topbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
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
    .btn-secondary { background: #e2e8f0; color: #1e293b; }
    .btn-info { background: #0284c7; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 12px; }

    .layout-wrapper {
      display: flex;
      min-height: calc(100vh - 82px);
    }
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
      transition: background 0.15s ease, color 0.15s ease;
    }
    .sidebar-link:hover {
      background: #0f766e;
      color: #ffffff;
    }
    .sidebar-link.active {
      background: #0f766e;
      color: #facc15;
      font-weight: bold;
      border-left: 3px solid #facc15;
    }
    .sidebar-divider {
      height: 1px;
      background: rgba(255, 255, 255, 0.15);
      margin: 8px 10px;
    }
    .sidebar-link.logout-link {
      color: #fca5a5;
    }
    .sidebar-link.logout-link:hover {
      background: rgba(220, 38, 38, 0.25);
      color: #ffffff;
    }

    .container {
      flex: 1;
      min-width: 0;
      width: 100%;
      max-width: 1120px;
      margin: 24px auto;
      padding: 0 22px;
    }
    .card {
      background: #ffffff;
      border-radius: 10px;
      border-top: 4px solid #0f766e;
      padding: 20px 24px;
      margin-bottom: 22px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }
    .card h2 {
      margin: 0 0 14px;
      color: #065f46;
      font-size: 18px;
    }
    .periode-row {
      display: flex;
      align-items: flex-end;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 10px;
    }
    .cat-grid {
      display: grid;
      grid-template-columns: 2fr 1.2fr 1.2fr 1fr;
      gap: 12px;
      margin-bottom: 14px;
    }
    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
      .cat-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 560px) {
      .cat-grid { grid-template-columns: 1fr; }
    }
    label {
      display: block;
      font-size: 12px;
      font-weight: bold;
      margin-bottom: 5px;
      color: #334e68;
    }
    input, select {
      width: 100%;
      padding: 9px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 14px;
      background: #ffffff;
    }
    .hint {
      margin: 0;
      font-size: 12px;
      color: #64748b;
    }
    .alert-success {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
      padding: 12px 14px;
      border-radius: 8px;
      margin-bottom: 14px;
      font-size: 14px;
    }
    .alert-error {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fecaca;
      padding: 12px 14px;
      border-radius: 8px;
      margin-bottom: 14px;
      font-size: 14px;
    }
    .table-wrap {
      overflow-x: auto;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    th {
      background: #065f46;
      color: #ffffff;
      padding: 11px 12px;
      text-align: left;
      font-size: 13px;
      white-space: nowrap;
    }
    td {
      padding: 12px;
      border-bottom: 1px solid #e5e7eb;
      font-size: 13px;
    }
    .sub-nik {
      display: block;
      font-size: 11px;
      color: #64748b;
      margin-top: 2px;
    }
    .badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: bold;
    }
    .badge-hadir { background: #dcfce7; color: #166534; }
    .badge-izin { background: #e0f2fe; color: #075985; }
    .badge-sakit { background: #fef9c3; color: #854d0e; }
    .badge-alpa { background: #fee2e2; color: #991b1b; }
    .aksi-group { display: flex; gap: 6px; flex-wrap: wrap; }
    .modal-backdrop {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.55);
      z-index: 100;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }
    .modal-backdrop.show { display: flex; }
    .modal-box {
      background: #ffffff;
      border-radius: 12px;
      border-top: 4px solid #0f766e;
      padding: 22px 24px;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
    }
    .modal-box h3 { margin: 0 0 16px; color: #065f46; font-size: 18px; }
    .modal-field { margin-bottom: 12px; }
    .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <h1>Sistem Informasi Penggajian Karyawan</h1>
      <p>Manajemen Penggajian &amp; Kehadiran Otomatis &bull; Periode Real-Time: <strong><?= htmlspecialchars($waktu['bulan_tahun']) ?></strong></p>
    </div>
    <div class="topbar-right">
      <span id="jamRealtimeAbsensi" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
      <span>Halo, <strong><?= htmlspecialchars($nama_user) ?></strong></span>
      <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
  </header>

  <div class="layout-wrapper">
    <aside class="sidebar" aria-label="Menu Samping">
      <div class="sidebar-title">Menu Utama</div>
      <a href="index.php" class="sidebar-link">Data Karyawan</a>
      <a href="jabatan_tunjangan.php" class="sidebar-link">Jabatan</a>
      <a href="absensi_lembur.php" class="sidebar-link active">Absensi &amp; Lembur</a>
      <a href="proses_gaji.php" class="sidebar-link">Proses Gaji</a>
      <a href="slip_gaji.php" class="sidebar-link">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <?php if ($notif !== ''): ?>
        <div class="alert-<?= $tipe_notif === 'success' ? 'success' : 'error' ?>">
          <?= htmlspecialchars($notif) ?>
        </div>
      <?php endif; ?>

      <section class="card">
        <h2>Periode Absensi</h2>
        <form method="GET" class="periode-row">
          <div>
            <label for="bulan">Bulan</label>
            <select id="bulan" name="bulan">
              <?php foreach ($nama_bulan as $kode => $bln): ?>
                <option value="<?= $kode ?>" <?= $kode === $bulan_pilih ? 'selected' : '' ?>>
                  <?= htmlspecialchars($bln) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="tahun">Tahun</label>
            <select id="tahun" name="tahun">
              <?php for ($t = (int)$tahun_sekarang - 2; $t <= (int)$tahun_sekarang + 2; $t++): ?>
                <option value="<?= $t ?>" <?= (string)$t === (string)$tahun_pilih ? 'selected' : '' ?>>
                  <?= $t ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>
          <div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
          </div>
        </form>
        <p class="hint">Status yang memotong gaji per hari: <strong>Alpa</strong>. Potongan = gaji pokok &divide; 22 hari &times; jumlah hari yang dipotong. Hari tanpa catatan absensi tidak dipotong.</p>
      </section>

      <section class="card">
        <h2>Catat Absensi</h2>
        <form method="POST">
          <input type="hidden" name="bulan_periode" value="<?= htmlspecialchars($bulan_pilih) ?>">
          <input type="hidden" name="tahun_periode" value="<?= htmlspecialchars($tahun_pilih) ?>">

          <div class="cat-grid">
            <div>
              <label for="nik">Karyawan</label>
              <select id="nik" name="nik" required>
                <option value="">-- Pilih karyawan --</option>
                <?php foreach ($karyawan_rows as $k): ?>
                  <option value="<?= htmlspecialchars($k['nik']) ?>">
                    <?= htmlspecialchars($k['nama']) ?> (<?= htmlspecialchars($k['nik']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="tanggal">Tanggal</label>
              <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($waktu['tanggal']) ?>" required>
            </div>
            <div>
              <label for="status_absensi">Status</label>
              <select id="status_absensi" name="status_absensi" required>
                <option value="Hadir">Hadir</option>
                <option value="Izin">Izin</option>
                <option value="Sakit">Sakit</option>
                <option value="Alpa">Alpa</option>
              </select>
            </div>
            <div>
              <label for="jam_lembur">Lembur (jam)</label>
              <input type="number" id="jam_lembur" name="jam_lembur" value="0" min="0" max="24" step="0.5">
            </div>
          </div>

          <button type="submit" name="simpan_absensi" class="btn btn-primary">Simpan Absensi</button>
        </form>
      </section>

      <section class="card">
        <h2>Rekap Absensi &amp; Estimasi Potongan <?= htmlspecialchars($label_periode) ?></h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Karyawan</th>
                <th>Hadir</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Alpa</th>
                <th>Hari Dipotong</th>
                <th>Lembur (jam)</th>
                <th>Potongan Absensi</th>
                <th>Uang Lembur</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($rekap_map)): ?>
                <?php foreach ($rekap_map as $rk): ?>
                  <?php
                    $hari_potong = $rk['alpa'];
                    $potongan_absensi = $hari_potong > 0 ? ($rk['gaji_pokok'] / 22) * $hari_potong : 0;
                    $tarif_lembur = $rk['gaji_pokok'] > 0 ? ($rk['gaji_pokok'] / 173) : 25000;
                    $uang_lembur = $rk['lembur_jam'] * $tarif_lembur;
                    $lembur_label = rtrim(rtrim(number_format($rk['lembur_jam'], 1, '.', ''), '0'), '.');
                    if ($lembur_label === '') {
                        $lembur_label = '0';
                    }
                  ?>
                  <tr>
                    <td>
                      <strong><?= htmlspecialchars($rk['nama']) ?></strong>
                      <span class="sub-nik"><?= htmlspecialchars($rk['nik']) ?></span>
                    </td>
                    <td><?= (int) $rk['hadir'] ?></td>
                    <td><?= (int) $rk['izin'] ?></td>
                    <td><?= (int) $rk['sakit'] ?></td>
                    <td><?= (int) $rk['alpa'] ?></td>
                    <td><?= (int) $hari_potong ?></td>
                    <td><?= htmlspecialchars($lembur_label) ?></td>
                    <td>Rp <?= number_format($potongan_absensi, 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($uang_lembur, 0, ',', '.') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="9">Belum ada data karyawan.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <p class="hint" style="margin-top: 10px;">Angka ini adalah estimasi dari data absensi saat ini. Untuk memasukkannya ke gaji, klik &ldquo;Proses Gaji&rdquo; di menu.</p>
      </section>

      <section class="card">
        <h2>Catatan Absensi <?= htmlspecialchars($label_periode) ?></h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Karyawan</th>
                <th>Status</th>
                <th>Lembur</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($catatan_list && $catatan_list->num_rows > 0): ?>
                <?php while ($cat = $catatan_list->fetch_assoc()): ?>
                  <?php
                    $st_cat = $cat['status_absensi'];
                    $badge_cls = match ($st_cat) {
                        'Izin' => 'badge-izin',
                        'Sakit' => 'badge-sakit',
                        'Alpa' => 'badge-alpa',
                        default => 'badge-hadir',
                    };
                    $tgl_fmt = date('d/m/Y', strtotime($cat['tanggal']));
                    $lmb_val = rtrim(rtrim(number_format((float)$cat['jam_lembur'], 1, '.', ''), '0'), '.');
                    if ($lmb_val === '') {
                        $lmb_val = '0';
                    }
                  ?>
                  <tr>
                    <td><?= htmlspecialchars($tgl_fmt) ?></td>
                    <td>
                      <strong><?= htmlspecialchars($cat['nama']) ?></strong>
                      <span class="sub-nik"><?= htmlspecialchars($cat['nik']) ?></span>
                    </td>
                    <td><span class="badge <?= $badge_cls ?>"><?= htmlspecialchars($st_cat) ?></span></td>
                    <td><?= htmlspecialchars($lmb_val) ?> jam</td>
                    <td>
                      <div class="aksi-group">
                        <button type="button" class="btn btn-info btn-sm" onclick='bukaModalAbsensi(<?= json_encode([
                          "id" => (int)$cat["id"],
                          "nama" => $cat["nama"],
                          "nik" => $cat["nik"],
                          "tanggal" => $cat["tanggal"],
                          "status_absensi" => $st_cat,
                          "jam_lembur" => (float)$cat["jam_lembur"]
                        ]) ?>)'>Edit</button>
                        <a href="absensi_lembur.php?bulan=<?= urlencode($bulan_pilih) ?>&tahun=<?= urlencode($tahun_pilih) ?>&hapus_absensi=<?= (int)$cat['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Hapus catatan absensi ini?')">Hapus</a>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5">Belum ada catatan absensi untuk periode ini.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <div id="modalEditAbsensi" class="modal-backdrop">
    <div class="modal-box">
      <h3>Edit Catatan Absensi</h3>
      <form method="POST">
        <input type="hidden" name="bulan_periode" value="<?= htmlspecialchars($bulan_pilih) ?>">
        <input type="hidden" name="tahun_periode" value="<?= htmlspecialchars($tahun_pilih) ?>">
        <input type="hidden" id="abs_id" name="id_absensi">

        <div class="modal-field">
          <label for="abs_karyawan">Karyawan</label>
          <input type="text" id="abs_karyawan" readonly style="background:#f1f5f9;">
        </div>
        <div class="modal-field">
          <label for="abs_tanggal">Tanggal</label>
          <input type="date" id="abs_tanggal" name="tanggal_edit" required>
        </div>
        <div class="modal-field">
          <label for="abs_status">Status</label>
          <select id="abs_status" name="status_absensi_edit" required>
            <option value="Hadir">Hadir</option>
            <option value="Izin">Izin</option>
            <option value="Sakit">Sakit</option>
            <option value="Alpa">Alpa</option>
          </select>
        </div>
        <div class="modal-field">
          <label for="abs_lembur">Lembur (jam)</label>
          <input type="number" id="abs_lembur" name="jam_lembur_edit" min="0" max="24" step="0.5" required>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" onclick="tutupModalAbsensi()">Batal</button>
          <button type="submit" name="edit_absensi" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function bukaModalAbsensi(data) {
      document.getElementById('abs_id').value = data.id;
      document.getElementById('abs_karyawan').value = `${data.nama} (${data.nik})`;
      document.getElementById('abs_tanggal').value = data.tanggal;
      document.getElementById('abs_status').value = data.status_absensi;
      document.getElementById('abs_lembur').value = data.jam_lembur;
      document.getElementById('modalEditAbsensi').classList.add('show');
    }

    function tutupModalAbsensi() {
      document.getElementById('modalEditAbsensi').classList.remove('show');
    }

    function updateJamAbsensi() {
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

      const el = document.getElementById('jamRealtimeAbsensi');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamAbsensi, 1000);
  </script>
</body>
</html>