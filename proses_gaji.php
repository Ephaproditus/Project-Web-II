<?php
session_start();
require_once 'waktu_realtime.php';
require_once 'auth_user.php';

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

$waktu = getWaktuSekarang();
$tanggal_sekarang = $waktu['tanggal'];
$bulan_tahun_ini  = $waktu['bulan_tahun'];
$nama_user = getNamaAdminAktif();

$resetStmt = $conn->prepare("DELETE FROM penggajian WHERE bulan_tahun < ?");
$resetStmt->bind_param("s", $bulan_tahun_ini);
$resetStmt->execute();
$resetStmt->close();

$pesan = $_SESSION['flash_notif'] ?? '';
$tipe_pesan = $_SESSION['flash_tipe'] ?? '';
unset($_SESSION['flash_notif'], $_SESSION['flash_tipe']);

function hitungGajiOtomatisDariAbsensi(mysqli $conn, string $nik, string $bulan_tahun): ?array
{
    $stmtK = $conn->prepare("SELECT nik, nama, jabatan, gaji_pokok, tunjangan FROM karyawan WHERE nik = ? LIMIT 1");
    $stmtK->bind_param("s", $nik);
    $stmtK->execute();
    $karyawan = $stmtK->get_result()->fetch_assoc();
    $stmtK->close();

    if (!$karyawan) {
        return null;
    }

    $gaji_pokok = (float) $karyawan['gaji_pokok'];
    $tunjangan  = (float) $karyawan['tunjangan'];

    $hadir = 0;
    $izin = 0;
    $sakit = 0;
    $alpa = 0;
    $lembur_jam = 0.0;

    $stmtA = $conn->prepare("
        SELECT status_absensi, COUNT(*) AS jml, COALESCE(SUM(jam_lembur), 0) AS total_lembur
        FROM absensi_lembur
        WHERE nik = ? AND bulan_tahun = ?
        GROUP BY status_absensi
    ");
    $stmtA->bind_param("ss", $nik, $bulan_tahun);
    $stmtA->execute();
    $resA = $stmtA->get_result();

    while ($rowA = $resA->fetch_assoc()) {
        $st = $rowA['status_absensi'];
        $jml = (int) $rowA['jml'];
        $lembur = (float) $rowA['total_lembur'];

        if ($st === 'Hadir') {
            $hadir += $jml;
        } elseif ($st === 'Izin') {
            $izin += $jml;
        } elseif ($st === 'Sakit') {
            $sakit += $jml;
        } elseif ($st === 'Alpa') {
            $alpa += $jml;
        }
        $lembur_jam += $lembur;
    }
    $stmtA->close();

    $potongan = $alpa > 0 ? round(($gaji_pokok / 22) * $alpa, 2) : 0.0;
    $tarif_lembur = $gaji_pokok > 0 ? ($gaji_pokok / 173) : 25000.0;
    $uang_lembur  = round($lembur_jam * $tarif_lembur, 2);

    $gaji_bersih = round($gaji_pokok + $tunjangan + $uang_lembur - $potongan, 2);
    if ($gaji_bersih < 0) {
        $gaji_bersih = 0.0;
    }

    if ($alpa > 0) {
        $status_otomatis = "Alpa ({$alpa} hr)";
    } elseif ($sakit > 0) {
        $status_otomatis = "Sakit ({$sakit} hr)";
    } elseif ($izin > 0) {
        $status_otomatis = "Izin ({$izin} hr)";
    } elseif ($hadir > 0) {
        $status_otomatis = "Hadir ({$hadir} hr)";
    } else {
        $status_otomatis = "Otomatis Absensi";
    }

    return [
        'nik'              => $karyawan['nik'],
        'nama'             => $karyawan['nama'],
        'jabatan'          => $karyawan['jabatan'],
        'gaji_pokok'       => $gaji_pokok,
        'tunjangan'        => round($tunjangan + $uang_lembur, 2),
        'uang_lembur'      => $uang_lembur,
        'lembur_jam'       => $lembur_jam,
        'potongan'         => $potongan,
        'gaji_bersih'      => $gaji_bersih,
        'status_kehadiran' => $status_otomatis,
    ];
}

function simpanGajiKaryawan(mysqli $conn, string $nik, string $tanggal_proses, string $bulan_tahun_proc): array
{
    $cek = $conn->prepare("SELECT id FROM penggajian WHERE nik = ? AND bulan_tahun = ? LIMIT 1");
    $cek->bind_param("ss", $nik, $bulan_tahun_proc);
    $cek->execute();
    $cek->store_result();
    $sudah_ada = $cek->num_rows > 0;
    $cek->close();

    if ($sudah_ada) {
        return ['ok' => false, 'msg' => "NIK {$nik} sudah diproses gajinya untuk periode {$bulan_tahun_proc}."];
    }

    $data = hitungGajiOtomatisDariAbsensi($conn, $nik, $bulan_tahun_proc);
    if (!$data) {
        return ['ok' => false, 'msg' => "Data karyawan dengan NIK {$nik} tidak ditemukan."];
    }

    $ins = $conn->prepare("
        INSERT INTO penggajian
            (nik, tanggal, bulan_tahun, status_kehadiran, gaji_pokok, tunjangan, potongan, gaji_bersih)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->bind_param(
        "ssssdddd",
        $data['nik'],
        $tanggal_proses,
        $bulan_tahun_proc,
        $data['status_kehadiran'],
        $data['gaji_pokok'],
        $data['tunjangan'],
        $data['potongan'],
        $data['gaji_bersih']
    );

    if ($ins->execute()) {
        $ins->close();
        return [
            'ok' => true,
            'msg' => "Gaji {$data['nama']} ({$data['nik']}) otomatis diproses dari absensi periode {$bulan_tahun_proc} (Potongan: Rp " .
                     number_format($data['potongan'], 0, ',', '.') . ", Lembur: Rp " . number_format($data['uang_lembur'], 0, ',', '.') . ")."
        ];
    }

    $err = $conn->error;
    $ins->close();
    return ['ok' => false, 'msg' => "Gagal menyimpan gaji NIK {$nik}: {$err}"];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_gaji'])) {
    $id_gaji      = (int) ($_POST['id_gaji'] ?? 0);
    $tanggal_edit = trim($_POST['tanggal_gaji_edit'] ?? $tanggal_sekarang);
    $status_edit  = trim($_POST['status_kehadiran_edit'] ?? 'Otomatis Absensi');
    $gp_edit      = max(0, (float) ($_POST['gaji_pokok_gaji_edit'] ?? 0));
    $tunj_edit    = max(0, (float) ($_POST['tunjangan_gaji_edit'] ?? 0));
    $pot_edit     = max(0, (float) ($_POST['potongan_gaji_edit'] ?? 0));
    $bersih_edit  = max(0, (float) ($_POST['gaji_bersih_gaji_edit'] ?? ($gp_edit + $tunj_edit - $pot_edit)));

    if ($id_gaji <= 0) {
        $_SESSION['flash_notif'] = "ID data penggajian tidak valid.";
        $_SESSION['flash_tipe'] = 'error';
    } else {
        $updG = $conn->prepare("
            UPDATE penggajian
            SET tanggal = ?, status_kehadiran = ?, gaji_pokok = ?, tunjangan = ?, potongan = ?, gaji_bersih = ?
            WHERE id = ?
        ");
        $updG->bind_param("ssddddi", $tanggal_edit, $status_edit, $gp_edit, $tunj_edit, $pot_edit, $bersih_edit, $id_gaji);
        if ($updG->execute()) {
            $_SESSION['flash_notif'] = "Data penggajian berhasil diperbarui.";
            $_SESSION['flash_tipe'] = 'success';
        } else {
            $_SESSION['flash_notif'] = "Gagal memperbarui data penggajian: " . $conn->error;
            $_SESSION['flash_tipe'] = 'error';
        }
        $updG->close();
    }

    header("Location: proses_gaji.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_gaji'])) {
    $waktu_proses     = getWaktuSekarang();
    $tanggal_proses   = $waktu_proses['tanggal'];
    $bulan_tahun_proc = $waktu_proses['bulan_tahun'];
    $nik              = trim($_POST['nik'] ?? '');

    if ($nik === '') {
        $pesan = "NIK Karyawan wajib diisi.";
        $tipe_pesan = 'error';
    } else {
        $resProc = simpanGajiKaryawan($conn, $nik, $tanggal_proses, $bulan_tahun_proc);
        $pesan = $resProc['msg'];
        $tipe_pesan = $resProc['ok'] ? 'success' : 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_semua_gaji'])) {
    $waktu_proses     = getWaktuSekarang();
    $tanggal_proses   = $waktu_proses['tanggal'];
    $bulan_tahun_proc = $waktu_proses['bulan_tahun'];

    $allK = $conn->query("SELECT nik FROM karyawan ORDER BY nik ASC");
    $berhasil = 0;
    $terlewat = 0;

    if ($allK) {
        while ($kRow = $allK->fetch_assoc()) {
            $r = simpanGajiKaryawan($conn, $kRow['nik'], $tanggal_proses, $bulan_tahun_proc);
            if ($r['ok']) {
                $berhasil++;
            } else {
                $terlewat++;
            }
        }
    }

    $pesan = "Proses gaji otomatis periode {$bulan_tahun_proc} selesai: {$berhasil} berhasil diproses, {$terlewat} sudah ada/terlewat.";
    $tipe_pesan = $berhasil > 0 ? 'success' : 'error';
}

$tahun_sekarang = substr($bulan_tahun_ini, 0, 4) ?: '2026';
$filter_tahun    = trim($_GET['tahun'] ?? $tahun_sekarang);
$filter_karyawan = trim($_GET['karyawan'] ?? '');
$filter_status   = trim($_GET['status'] ?? '');

$tahun_opts = [$tahun_sekarang];
$resThn = $conn->query("SELECT DISTINCT LEFT(bulan_tahun, 4) AS thn FROM penggajian WHERE bulan_tahun != '' ORDER BY thn DESC");
if ($resThn) {
    while ($tRow = $resThn->fetch_assoc()) {
        if (!empty($tRow['thn']) && !in_array($tRow['thn'], $tahun_opts, true)) {
            $tahun_opts[] = $tRow['thn'];
        }
    }
}

$karyawan_filter_list = $conn->query("SELECT nik, nama FROM karyawan ORDER BY nama ASC, nik ASC");

$where = [];
$types = '';
$params = [];

if ($filter_tahun !== '' && $filter_tahun !== 'semua') {
    $where[] = "LEFT(p.bulan_tahun, 4) = ?";
    $types .= 's';
    $params[] = $filter_tahun;
}
if ($filter_karyawan !== '' && $filter_karyawan !== 'semua') {
    $where[] = "p.nik = ?";
    $types .= 's';
    $params[] = $filter_karyawan;
}
if ($filter_status !== '' && $filter_status !== 'semua') {
    $where[] = "p.status_kehadiran LIKE ?";
    $types .= 's';
    $params[] = $filter_status . '%';
}

$sqlRiwayat = "
    SELECT p.*, k.nama, k.jabatan
    FROM penggajian p
    JOIN karyawan k ON p.nik = k.nik
";
if (!empty($where)) {
    $sqlRiwayat .= " WHERE " . implode(" AND ", $where);
}
$sqlRiwayat .= " ORDER BY p.bulan_tahun DESC, p.id DESC";

$stmtR = $conn->prepare($sqlRiwayat);
if (!empty($params)) {
    $stmtR->bind_param($types, ...$params);
}
$stmtR->execute();
$resRiwayat = $stmtR->get_result();

$rows_gaji = [];
$total_gaji = 0.0;
$jumlah_sudah_dibayar = 0;
$jumlah_belum_dibayar = 0;

$nama_bulan_map = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];

while ($r = $resRiwayat->fetch_assoc()) {
    $gaji_bersih = (float) $r['gaji_bersih'];
    $total_gaji += $gaji_bersih;
    $jumlah_sudah_dibayar++;

    $bt = (string) $r['bulan_tahun'];
    $parts = explode('-', $bt);
    $r['periode_label'] = (count($parts) === 2 && isset($nama_bulan_map[$parts[1]]))
        ? $nama_bulan_map[$parts[1]] . ' ' . $parts[0]
        : $bt;
    $rows_gaji[] = $r;
}
$stmtR->close();
$jumlah_data = count($rows_gaji);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Proses Gaji</title>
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
    .btn-secondary { background: #e2e8f0; color: #1e293b; }
    .btn-info { background: #0284c7; color: #fff; }
    .btn-warning { background: #f59e0b; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-slip {
      display: inline-block;
      background: #0f766e;
      color: #fff;
      padding: 5px 10px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 12px;
      font-weight: bold;
    }
    .btn-slip:hover { background: #065f46; }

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
      margin-bottom: 20px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }
    .card h2 { margin: 0 0 14px; color: #065f46; font-size: 19px; }
    .proses-form {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-top: 12px;
    }
    .filter-form {
      display: flex;
      align-items: flex-end;
      gap: 12px;
      flex-wrap: wrap;
    }
    label {
      display: block;
      font-size: 12px;
      font-weight: bold;
      margin-bottom: 5px;
      color: #334e68;
    }
    .inline-label { display: inline-block; margin-bottom: 0; font-size: 13px; }
    input, select {
      padding: 8px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 14px;
      background: #ffffff;
    }
    .hint { margin: 10px 0 0; font-size: 12px; color: #64748b; }
    .alert-success {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
      padding: 12px 14px;
      border-radius: 8px;
      margin-bottom: 16px;
      font-size: 14px;
    }
    .alert-error {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fecaca;
      padding: 12px 14px;
      border-radius: 8px;
      margin-bottom: 16px;
      font-size: 14px;
    }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      margin-bottom: 20px;
    }
    .stat-card {
      background: #ffffff;
      border-radius: 10px;
      padding: 16px 18px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      border-left: 4px solid #0f766e;
    }
    .stat-label { font-size: 12px; color: #64748b; font-weight: bold; margin-bottom: 6px; }
    .stat-value { font-size: 20px; font-weight: bold; color: #0f172a; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th {
      background: #065f46;
      color: #ffffff;
      padding: 11px 12px;
      text-align: left;
      font-size: 13px;
      white-space: nowrap;
    }
    td { padding: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px; vertical-align: middle; }
    .sub-nik { display: block; font-size: 11px; color: #64748b; margin-top: 2px; }
    .badge-paid {
      display: inline-block;
      background: #dcfce7;
      color: #166534;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: bold;
    }
    .total-row td { background: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1; }
    .text-right { text-align: right; }
    .aksi-group { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }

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
      max-width: 460px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
    }
    .modal-box h3 { margin: 0 0 16px; color: #065f46; font-size: 18px; }
    .modal-field { margin-bottom: 12px; }
    .modal-field input { width: 100%; }
    .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }

    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
      .stats-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 560px) {
      .stats-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <h1>Sistem Informasi Penggajian Karyawan</h1>
      <p>Manajemen Penggajian &amp; Kehadiran Otomatis &bull; Periode Real-Time: <strong><?= htmlspecialchars($bulan_tahun_ini) ?></strong></p>
    </div>
    <div class="topbar-right">
      <span id="jamRealtime" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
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
      <a href="proses_gaji.php" class="sidebar-link active">Proses Gaji</a>
      <a href="slip_gaji.php" class="sidebar-link">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <?php if ($pesan !== ''): ?>
        <div class="alert-<?= $tipe_pesan === 'success' ? 'success' : 'error' ?>">
          <?= htmlspecialchars($pesan) ?>
        </div>
      <?php endif; ?>

      <section class="card">
        <h2>Proses Penggajian Karyawan</h2>
        <p style="margin:0;">Periode Aktif Otomatis: <strong><?= htmlspecialchars($bulan_tahun_ini) ?></strong> (Tanggal: <strong><?= htmlspecialchars($tanggal_sekarang) ?></strong>)</p>

        <form method="POST" class="proses-form">
          <label class="inline-label">NIK Karyawan:
            <input type="text" name="nik" value="<?= htmlspecialchars($_GET['nik'] ?? '') ?>" placeholder="Contoh: 111" required>
          </label>
          <button type="submit" name="proses_gaji" class="btn btn-primary">Proses Gaji Sekarang</button>
          <button type="submit" name="proses_semua_gaji" class="btn btn-warning" onclick="return confirm('Proses gaji semua karyawan otomatis berdasarkan absensi periode <?= htmlspecialchars($bulan_tahun_ini) ?>?')">Proses Semua Karyawan</button>
        </form>
        <p class="hint">Status kehadiran, potongan hari Alpa, dan uang lembur diambil otomatis dari data <strong>Absensi &amp; Lembur</strong> periode aktif.</p>
      </section>

      <section class="card">
        <h2>Riwayat Penggajian</h2>
        <form method="GET" class="filter-form">
          <div>
            <label for="tahun">Tahun</label>
            <select id="tahun" name="tahun">
              <?php foreach ($tahun_opts as $thn): ?>
                <option value="<?= htmlspecialchars($thn) ?>" <?= $filter_tahun === $thn ? 'selected' : '' ?>>
                  <?= htmlspecialchars($thn) ?>
                </option>
              <?php endforeach; ?>
              <option value="semua" <?= $filter_tahun === 'semua' ? 'selected' : '' ?>>Semua tahun</option>
            </select>
          </div>

          <div>
            <label for="karyawan">Karyawan</label>
            <select id="karyawan" name="karyawan">
              <option value="semua" <?= ($filter_karyawan === '' || $filter_karyawan === 'semua') ? 'selected' : '' ?>>Semua karyawan</option>
              <?php if ($karyawan_filter_list): ?>
                <?php while ($kf = $karyawan_filter_list->fetch_assoc()): ?>
                  <option value="<?= htmlspecialchars($kf['nik']) ?>" <?= $filter_karyawan === $kf['nik'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($kf['nama']) ?> (<?= htmlspecialchars($kf['nik']) ?>)
                  </option>
                <?php endwhile; ?>
              <?php endif; ?>
            </select>
          </div>

          <div>
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="semua" <?= ($filter_status === '' || $filter_status === 'semua') ? 'selected' : '' ?>>Semua status</option>
              <option value="Hadir" <?= $filter_status === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
              <option value="Izin" <?= $filter_status === 'Izin' ? 'selected' : '' ?>>Izin</option>
              <option value="Sakit" <?= $filter_status === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
              <option value="Alpa" <?= $filter_status === 'Alpa' ? 'selected' : '' ?>>Alpa</option>
            </select>
          </div>

          <div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
          </div>
        </form>
      </section>

      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Jumlah Data</div>
          <div class="stat-value"><?= (int) $jumlah_data ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Gaji</div>
          <div class="stat-value">Rp <?= number_format($total_gaji, 0, ',', '.') ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Sudah Dibayar</div>
          <div class="stat-value"><?= (int) $jumlah_sudah_dibayar ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Belum Dibayar</div>
          <div class="stat-value"><?= (int) $jumlah_belum_dibayar ?></div>
        </div>
      </section>

      <section class="card">
        <h2>Daftar Gaji</h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Periode</th>
                <th>Karyawan</th>
                <th>Jabatan</th>
                <th>Status</th>
                <th>Potongan</th>
                <th class="text-right">Total Gaji</th>
                <th>Status Bayar</th>
                <th>Dibayar Pada</th>
                <th>Dibayar Oleh</th>
                <th>Aksi / Slip Gaji</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($jumlah_data > 0): ?>
                <?php foreach ($rows_gaji as $row): ?>
                  <tr>
                    <td><?= htmlspecialchars($row['periode_label']) ?></td>
                    <td>
                      <strong><?= htmlspecialchars($row['nama']) ?></strong>
                      <span class="sub-nik"><?= htmlspecialchars($row['nik']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['jabatan']) ?></td>
                    <td><?= htmlspecialchars($row['status_kehadiran']) ?></td>
                    <td>Rp <?= number_format((float) $row['potongan'], 0, ',', '.') ?></td>
                    <td class="text-right"><strong>Rp <?= number_format((float) $row['gaji_bersih'], 0, ',', '.') ?></strong></td>
                    <td><span class="badge-paid">Sudah Dibayar</span></td>
                    <td><?= htmlspecialchars($row['tanggal']) ?></td>
                    <td><?= htmlspecialchars($nama_user) ?></td>
                    <td>
                      <div class="aksi-group">
                        <button type="button" class="btn btn-info" style="padding:5px 10px;font-size:12px;" onclick='bukaModalGaji(<?= json_encode([
                          "id" => (int)$row["id"],
                          "nama" => $row["nama"],
                          "nik" => $row["nik"],
                          "periode" => $row["periode_label"],
                          "tanggal" => $row["tanggal"],
                          "status_kehadiran" => $row["status_kehadiran"],
                          "gaji_pokok" => (float)$row["gaji_pokok"],
                          "tunjangan" => (float)$row["tunjangan"],
                          "potongan" => (float)$row["potongan"],
                          "gaji_bersih" => (float)$row["gaji_bersih"]
                        ]) ?>)'>Edit</button>
                        <a href="slip_gaji.php?id=<?= (int) $row['id'] ?>" class="btn-slip">Lihat Slip</a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                  <td colspan="5">Total (<?= (int) $jumlah_data ?> data)</td>
                  <td class="text-right">Rp <?= number_format($total_gaji, 0, ',', '.') ?></td>
                  <td colspan="4"></td>
                </tr>
              <?php else: ?>
                <tr>
                  <td colspan="10">Belum ada data penggajian untuk filter yang dipilih.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <div id="modalEditGaji" class="modal-backdrop">
    <div class="modal-box">
      <h3>Edit Data Penggajian</h3>
      <form method="POST">
        <input type="hidden" id="gaji_id" name="id_gaji">
        <div class="modal-field">
          <label for="gaji_karyawan_info">Karyawan &amp; Periode</label>
          <input type="text" id="gaji_karyawan_info" readonly style="background:#f1f5f9;">
        </div>
        <div class="modal-field">
          <label for="gaji_tanggal">Tanggal Bayar</label>
          <input type="date" id="gaji_tanggal" name="tanggal_gaji_edit" required>
        </div>
        <div class="modal-field">
          <label for="gaji_status">Status Kehadiran</label>
          <input type="text" id="gaji_status" name="status_kehadiran_edit" required>
        </div>
        <div class="modal-field">
          <label for="gaji_pokok_edit">Gaji Pokok (Rp)</label>
          <input type="number" id="gaji_pokok_edit" name="gaji_pokok_gaji_edit" min="0" step="100" oninput="hitungUlangBersih()" required>
        </div>
        <div class="modal-field">
          <label for="gaji_tunjangan_edit">Tunjangan + Lembur (Rp)</label>
          <input type="number" id="gaji_tunjangan_edit" name="tunjangan_gaji_edit" min="0" step="100" oninput="hitungUlangBersih()" required>
        </div>
        <div class="modal-field">
          <label for="gaji_potongan_edit">Potongan (Rp)</label>
          <input type="number" id="gaji_potongan_edit" name="potongan_gaji_edit" min="0" step="100" oninput="hitungUlangBersih()" required>
        </div>
        <div class="modal-field">
          <label for="gaji_bersih_edit">Gaji Bersih (Rp)</label>
          <input type="number" id="gaji_bersih_edit" name="gaji_bersih_gaji_edit" min="0" step="100" required>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" onclick="tutupModalGaji()">Batal</button>
          <button type="submit" name="edit_gaji" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function hitungUlangBersih() {
      const gp = parseFloat(document.getElementById('gaji_pokok_edit').value) || 0;
      const tj = parseFloat(document.getElementById('gaji_tunjangan_edit').value) || 0;
      const pt = parseFloat(document.getElementById('gaji_potongan_edit').value) || 0;
      const bersih = Math.max(0, Math.round(gp + tj - pt));
      document.getElementById('gaji_bersih_edit').value = bersih;
    }

    function bukaModalGaji(data) {
      document.getElementById('gaji_id').value = data.id;
      document.getElementById('gaji_karyawan_info').value = `${data.nama} (${data.nik}) - ${data.periode}`;
      document.getElementById('gaji_tanggal').value = data.tanggal;
      document.getElementById('gaji_status').value = data.status_kehadiran;
      document.getElementById('gaji_pokok_edit').value = data.gaji_pokok;
      document.getElementById('gaji_tunjangan_edit').value = data.tunjangan;
      document.getElementById('gaji_potongan_edit').value = data.potongan;
      document.getElementById('gaji_bersih_edit').value = data.gaji_bersih;
      document.getElementById('modalEditGaji').classList.add('show');
    }

    function tutupModalGaji() {
      document.getElementById('modalEditGaji').classList.remove('show');
    }

    function updateJamWIB() {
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
      const el = document.getElementById('jamRealtime');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamWIB, 1000);
  </script>
</body>
</html>