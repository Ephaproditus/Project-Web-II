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

$opsi_jabatan = [
    'Staff Administrasi' => ['gaji_pokok' => 4000000, 'tunjangan' => 500000],
    'Kasir'              => ['gaji_pokok' => 3500000, 'tunjangan' => 300000],
    'Marketing'          => ['gaji_pokok' => 5000000, 'tunjangan' => 1000000],
    'Staff HRD'          => ['gaji_pokok' => 5500000, 'tunjangan' => 1000000],
    'Manager'            => ['gaji_pokok' => 7000000, 'tunjangan' => 1500000],
    'Direktur'           => ['gaji_pokok' => 15000000, 'tunjangan' => 5000000],
    'CEO'                => ['gaji_pokok' => 30000000, 'tunjangan' => 10000000],
];

$notif = $_SESSION['flash_notif'] ?? '';
$tipe_notif = $_SESSION['flash_tipe'] ?? '';
unset($_SESSION['flash_notif'], $_SESSION['flash_tipe']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_tunjangan'])) {
    $nik_edit       = trim($_POST['nik_edit'] ?? '');
    $jabatan_edit   = trim($_POST['jabatan_edit'] ?? '');
    $gaji_edit      = isset($_POST['gaji_pokok_edit']) ? max(0, (float) $_POST['gaji_pokok_edit']) : null;
    $tunjangan_edit = max(0, (float) ($_POST['tunjangan_edit'] ?? 0));

    if ($nik_edit === '' || $jabatan_edit === '') {
        $notif = "Pilih karyawan dan jabatan terlebih dahulu.";
        $tipe_notif = 'error';
    } else {
        if ($gaji_edit !== null) {
            $upd = $conn->prepare("UPDATE karyawan SET jabatan = ?, gaji_pokok = ?, tunjangan = ? WHERE nik = ?");
            $upd->bind_param("sdds", $jabatan_edit, $gaji_edit, $tunjangan_edit, $nik_edit);
        } else {
            $upd = $conn->prepare("UPDATE karyawan SET jabatan = ?, tunjangan = ? WHERE nik = ?");
            $upd->bind_param("sds", $jabatan_edit, $tunjangan_edit, $nik_edit);
        }

        if ($upd->execute()) {
            $_SESSION['flash_notif'] = "Jabatan & tunjangan untuk NIK {$nik_edit} berhasil diperbarui.";
            $_SESSION['flash_tipe'] = 'success';
            header("Location: jabatan_tunjangan.php");
            exit;
        } else {
            $notif = "Gagal memperbarui jabatan & tunjangan: " . $conn->error;
            $tipe_notif = 'error';
        }
        $upd->close();
    }
}

$karyawan_rows = [];
$resK = $conn->query("SELECT nik, nama, jabatan, gaji_pokok, tunjangan FROM karyawan ORDER BY nik ASC");
if ($resK) {
    while ($r = $resK->fetch_assoc()) {
        $karyawan_rows[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jabatan - Sistem Informasi Penggajian Karyawan</title>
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
      margin: 0 0 16px;
      color: #065f46;
      font-size: 19px;
    }
    .jabatan-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-bottom: 14px;
    }
    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
      .jabatan-grid { grid-template-columns: 1fr; }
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
    table {
      width: 100%;
      border-collapse: collapse;
    }
    th {
      background: #065f46;
      color: #ffffff;
      padding: 12px 14px;
      text-align: left;
      font-size: 14px;
    }
    td {
      padding: 13px 14px;
      border-bottom: 1px solid #e5e7eb;
      font-size: 14px;
    }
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
      <span id="jamRealtimeJabatan" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
      <span>Halo, <strong><?= htmlspecialchars($nama_user) ?></strong></span>
      <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
  </header>

  <div class="layout-wrapper">
    <aside class="sidebar" aria-label="Menu Samping">
      <div class="sidebar-title">Menu Utama</div>
      <a href="index.php" class="sidebar-link">Data Karyawan</a>
      <a href="jabatan_tunjangan.php" class="sidebar-link active">Jabatan</a>
      <a href="absensi_lembur.php" class="sidebar-link">Absensi &amp; Lembur</a>
      <a href="proses_gaji.php" class="sidebar-link">Proses Gaji</a>
      <a href="slip_gaji.php" class="sidebar-link">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <section class="card">
        <h2>Jabatan &amp; Tunjangan</h2>

        <?php if ($notif !== ''): ?>
          <div class="alert-<?= $tipe_notif === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($notif) ?>
          </div>
        <?php endif; ?>

        <form method="POST">
          <div class="jabatan-grid">
            <div>
              <label for="nik_edit">Pilih Karyawan</label>
              <select id="nik_edit" name="nik_edit" required>
                <option value="">-- Pilih Karyawan --</option>
                <?php foreach ($karyawan_rows as $k): ?>
                  <option value="<?= htmlspecialchars($k['nik']) ?>">
                    <?= htmlspecialchars($k['nama']) ?> (<?= htmlspecialchars($k['nik']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="jabatan_edit">Opsi Jabatan</label>
              <select id="jabatan_edit" name="jabatan_edit" onchange="terapkanPresetJabatan()" required>
                <option value="">-- Pilih Opsi Jabatan --</option>
                <?php foreach ($opsi_jabatan as $namaJab => $cfg): ?>
                  <option value="<?= htmlspecialchars($namaJab) ?>"
                          data-gaji="<?= (int)$cfg['gaji_pokok'] ?>"
                          data-tunjangan="<?= (int)$cfg['tunjangan'] ?>">
                    <?= htmlspecialchars($namaJab) ?> (Tunjangan Rp <?= number_format($cfg['tunjangan'], 0, ',', '.') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="tunjangan_edit">Nominal Tunjangan (Rp)</label>
              <input type="number" id="tunjangan_edit" name="tunjangan_edit" value="0" min="0" step="1000" required>
            </div>
          </div>
          <button type="submit" name="update_tunjangan" class="btn btn-primary">Simpan Jabatan &amp; Tunjangan</button>
        </form>
      </section>

      <section class="card">
        <h2>Daftar Jabatan &amp; Tunjangan Karyawan</h2>
        <table>
          <thead>
            <tr>
              <th>NIK</th>
              <th>Nama</th>
              <th>Jabatan</th>
              <th>Gaji Pokok</th>
              <th>Tunjangan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($karyawan_rows)): ?>
              <?php foreach ($karyawan_rows as $row): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($row['nik']) ?></strong></td>
                  <td><?= htmlspecialchars($row['nama']) ?></td>
                  <td><?= htmlspecialchars($row['jabatan']) ?></td>
                  <td>Rp <?= number_format((float)$row['gaji_pokok'], 0, ',', '.') ?></td>
                  <td><strong>Rp <?= number_format((float)$row['tunjangan'], 0, ',', '.') ?></strong></td>
                  <td>
                    <button type="button" class="btn btn-info btn-sm" onclick='bukaModalJabatan(<?= json_encode([
                      "nik" => $row["nik"],
                      "nama" => $row["nama"],
                      "jabatan" => $row["jabatan"],
                      "gaji_pokok" => (float)$row["gaji_pokok"],
                      "tunjangan" => (float)$row["tunjangan"]
                    ]) ?>)'>Edit</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">Belum ada data karyawan.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </section>
    </main>
  </div>

  <div id="modalEditJabatan" class="modal-backdrop">
    <div class="modal-box">
      <h3>Edit Jabatan &amp; Tunjangan</h3>
      <form method="POST">
        <input type="hidden" id="m_nik_edit" name="nik_edit">
        <div class="modal-field">
          <label for="m_nama_karyawan">Karyawan</label>
          <input type="text" id="m_nama_karyawan" readonly style="background:#f1f5f9;">
        </div>
        <div class="modal-field">
          <label for="m_jabatan_edit">Jabatan</label>
          <input type="text" id="m_jabatan_edit" name="jabatan_edit" list="listJabatanModal" required>
          <datalist id="listJabatanModal">
            <?php foreach ($opsi_jabatan as $namaJab => $cfg): ?>
              <option value="<?= htmlspecialchars($namaJab) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="modal-field">
          <label for="m_gaji_pokok_edit">Gaji Pokok (Rp)</label>
          <input type="number" id="m_gaji_pokok_edit" name="gaji_pokok_edit" min="0" step="1000" required>
        </div>
        <div class="modal-field">
          <label for="m_tunjangan_edit">Nominal Tunjangan (Rp)</label>
          <input type="number" id="m_tunjangan_edit" name="tunjangan_edit" min="0" step="1000" required>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" onclick="tutupModalJabatan()">Batal</button>
          <button type="submit" name="update_tunjangan" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function terapkanPresetJabatan() {
      const sel = document.getElementById('jabatan_edit');
      const tunjInput = document.getElementById('tunjangan_edit');
      if (!sel || !tunjInput) return;
      const opt = sel.options[sel.selectedIndex];
      if (opt && opt.dataset.tunjangan !== undefined) {
        tunjInput.value = opt.dataset.tunjangan;
      }
    }

    function bukaModalJabatan(data) {
      document.getElementById('m_nik_edit').value = data.nik;
      document.getElementById('m_nama_karyawan').value = `${data.nama} (${data.nik})`;
      document.getElementById('m_jabatan_edit').value = data.jabatan;
      document.getElementById('m_gaji_pokok_edit').value = data.gaji_pokok;
      document.getElementById('m_tunjangan_edit').value = data.tunjangan;
      document.getElementById('modalEditJabatan').classList.add('show');
    }

    function tutupModalJabatan() {
      document.getElementById('modalEditJabatan').classList.remove('show');
    }

    function updateJamJabatan() {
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

      const el = document.getElementById('jamRealtimeJabatan');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamJabatan, 1000);
  </script>
</body>
</html>