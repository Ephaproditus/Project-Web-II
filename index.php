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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_karyawan'])) {
    $nik        = trim($_POST['nik'] ?? '');
    $nama       = trim($_POST['nama'] ?? '');
    $jabatan    = trim($_POST['jabatan'] ?? '');
    $gaji_pokok = max(0, (float) ($_POST['gaji_pokok'] ?? 0));
    $tunjangan  = max(0, (float) ($_POST['tunjangan'] ?? 0));

    if ($nik === '' || $nama === '' || $jabatan === '') {
        $notif = "Gagal menambah karyawan: NIK, Nama Lengkap, dan Jabatan wajib diisi.";
        $tipe_notif = 'error';
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO karyawan (nik, nama, jabatan, gaji_pokok, tunjangan)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssdd", $nik, $nama, $jabatan, $gaji_pokok, $tunjangan);

            if ($stmt->execute()) {
                $_SESSION['flash_notif'] = "Berhasil menambah data karyawan ({$nama}) pada {$waktu['label_waktu']}.";
                $_SESSION['flash_tipe'] = 'success';
                header("Location: index.php");
                exit;
            } else {
                $notif = "Gagal menambah data karyawan: " . $conn->error;
                $tipe_notif = 'error';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $notif = "Gagal menambah karyawan (NIK {$nik} mungkin sudah terdaftar): " . $e->getMessage();
            $tipe_notif = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_karyawan'])) {
    $nik_lama   = trim($_POST['nik_lama'] ?? '');
    $nik_baru   = trim($_POST['nik_edit'] ?? '');
    $nama       = trim($_POST['nama_edit'] ?? '');
    $jabatan    = trim($_POST['jabatan_edit'] ?? '');
    $gaji_pokok = max(0, (float) ($_POST['gaji_pokok_edit'] ?? 0));
    $tunjangan  = max(0, (float) ($_POST['tunjangan_edit'] ?? 0));

    if ($nik_lama === '' || $nik_baru === '' || $nama === '' || $jabatan === '') {
        $_SESSION['flash_notif'] = "Gagal mengubah data: NIK, Nama Lengkap, dan Jabatan wajib diisi.";
        $_SESSION['flash_tipe'] = 'error';
    } else {
        try {
            $upd = $conn->prepare("
                UPDATE karyawan
                SET nik = ?, nama = ?, jabatan = ?, gaji_pokok = ?, tunjangan = ?
                WHERE nik = ?
            ");
            $upd->bind_param("sssdds", $nik_baru, $nama, $jabatan, $gaji_pokok, $tunjangan, $nik_lama);
            if ($upd->execute()) {
                $_SESSION['flash_notif'] = "Data karyawan ({$nama}) berhasil diperbarui.";
                $_SESSION['flash_tipe'] = 'success';
            } else {
                $_SESSION['flash_notif'] = "Gagal memperbarui data karyawan: " . $conn->error;
                $_SESSION['flash_tipe'] = 'error';
            }
            $upd->close();
        } catch (mysqli_sql_exception $e) {
            $_SESSION['flash_notif'] = "Gagal memperbarui data karyawan: " . $e->getMessage();
            $_SESSION['flash_tipe'] = 'error';
        }
    }
    header("Location: index.php");
    exit;
}

if (isset($_GET['hapus'])) {
    $nik_hapus = trim($_GET['hapus']);
    if ($nik_hapus !== '') {
        try {
            $del = $conn->prepare("DELETE FROM karyawan WHERE nik = ?");
            $del->bind_param("s", $nik_hapus);
            if ($del->execute()) {
                $_SESSION['flash_notif'] = "Berhasil menghapus data karyawan NIK {$nik_hapus} beserta riwayat penggajiannya.";
                $_SESSION['flash_tipe'] = 'success';
            } else {
                $_SESSION['flash_notif'] = "Gagal menghapus data karyawan NIK {$nik_hapus}.";
                $_SESSION['flash_tipe'] = 'error';
            }
            $del->close();
        } catch (mysqli_sql_exception $e) {
            $_SESSION['flash_notif'] = "Gagal menghapus karyawan NIK {$nik_hapus}: " . $e->getMessage();
            $_SESSION['flash_tipe'] = 'error';
        }
    }
    header("Location: index.php");
    exit;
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
  <title>Data Karyawan - Sistem Informasi Penggajian Karyawan</title>
  <style>
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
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
    .btn-warning { background: #f59e0b; color: #fff; }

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
    .about-banner {
      background: linear-gradient(135deg, #064e3b 0%, #0f766e 100%);
      color: #ffffff;
      border-radius: 12px;
      padding: 22px 24px;
      margin-bottom: 22px;
      border-bottom: 4px solid #eab308;
      box-shadow: 0 4px 14px rgba(6, 78, 59, 0.12);
    }
    .about-banner h2 {
      margin: 0 0 8px;
      font-size: 20px;
      color: #facc15;
    }
    .about-banner p {
      margin: 0 0 14px;
      font-size: 14px;
      line-height: 1.55;
      color: #ecfdf5;
    }
    .about-steps {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }
    .about-step-box {
      background: rgba(255, 255, 255, 0.1);
      border-radius: 8px;
      padding: 12px 14px;
      font-size: 13px;
      line-height: 1.45;
    }
    .about-step-box strong {
      display: block;
      color: #fde047;
      margin-bottom: 4px;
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
    .form-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 12px;
      margin-bottom: 14px;
    }
    @media (max-width: 900px) {
      .layout-wrapper { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #eab308; }
      .about-steps { grid-template-columns: 1fr; }
      .form-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 560px) {
      .form-grid { grid-template-columns: 1fr; }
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
    .aksi-group {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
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
      max-width: 480px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
    }
    .modal-box h3 {
      margin: 0 0 16px;
      color: #065f46;
      font-size: 18px;
    }
    .modal-field { margin-bottom: 12px; }
    .modal-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 16px;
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
      <span id="jamRealtimeIndex" class="clock-pill"><?= htmlspecialchars($waktu['label_waktu']) ?></span>
      <span>Halo, <strong><?= htmlspecialchars($nama_user) ?></strong></span>
      <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
  </header>

  <div class="layout-wrapper">
    <aside class="sidebar" aria-label="Menu Samping">
      <div class="sidebar-title">Menu Utama</div>
      <a href="index.php" class="sidebar-link active">Data Karyawan</a>
      <a href="jabatan_tunjangan.php" class="sidebar-link">Jabatan</a>
      <a href="absensi_lembur.php" class="sidebar-link">Absensi &amp; Lembur</a>
      <a href="proses_gaji.php" class="sidebar-link">Proses Gaji</a>
      <a href="slip_gaji.php" class="sidebar-link">Slip Gaji</a>
      <a href="laporan_bulanan.php" class="sidebar-link">Laporan Bulanan</a>

      <div class="sidebar-divider"></div>
      <a href="logout.php" class="sidebar-link logout-link">Keluar</a>
    </aside>

    <main class="container">
      <section id="tentang-sistem" class="about-banner">
        <h2>Tentang Sistem Informasi Penggajian</h2>
        <p>
          Aplikasi ini menghubungkan pencatatan kehadiran dan lembur dengan perhitungan gaji secara otomatis
          sehingga proses rekap bulanan, potongan, dan slip gaji lebih cepat dan minim kesalahan.
        </p>
        <div class="about-steps">
          <div class="about-step-box">
            <strong>1. Master Karyawan &amp; Jabatan</strong>
            Kelola NIK, jabatan, gaji pokok, serta tunjangan karyawan aktif.
          </div>
          <div class="about-step-box">
            <strong>2. Absensi &amp; Lembur Otomatis</strong>
            Rekap status Hadir, Izin, Sakit, Alpa, dan jam lembur per periode aktif.
          </div>
          <div class="about-step-box">
            <strong>3. Proses Gaji &amp; Slip Gaji</strong>
            Hitung gaji bersih otomatis berdasarkan absensi dan cetak slip gaji karyawan.
          </div>
        </div>
      </section>

      <section id="tambah-karyawan" class="card">
        <h2>Tambah Data Karyawan</h2>

        <?php if ($notif !== ''): ?>
          <div class="alert-<?= $tipe_notif === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($notif) ?>
          </div>
        <?php endif; ?>

        <form method="POST">
          <div class="form-grid">
            <div>
              <label for="nik">NIK (Primary Key)</label>
              <input type="text" id="nik" name="nik" placeholder="Contoh: 2026004" required>
            </div>
            <div>
              <label for="nama">Nama Lengkap</label>
              <input type="text" id="nama" name="nama" placeholder="Nama Karyawan" required>
            </div>
            <div>
              <label for="jabatan">Jabatan</label>
              <input type="text" id="jabatan" name="jabatan" list="daftarOpsiJabatan" placeholder="Pilih atau ketik jabatan" required>
              <datalist id="daftarOpsiJabatan">
                <?php foreach ($opsi_jabatan as $namaJab => $cfg): ?>
                  <option value="<?= htmlspecialchars($namaJab) ?>"></option>
                <?php endforeach; ?>
              </datalist>
            </div>
            <div>
              <label for="gaji_pokok">Gaji Pokok (Rp)</label>
              <input type="number" id="gaji_pokok" name="gaji_pokok" value="0" min="0" step="1000" required>
            </div>
            <div>
              <label for="tunjangan">Tunjangan (Rp)</label>
              <input type="number" id="tunjangan" name="tunjangan" value="0" min="0" step="1000" required>
            </div>
          </div>
          <button type="submit" name="simpan_karyawan" class="btn btn-primary">Simpan Karyawan</button>
        </form>
      </section>

      <section id="daftar-karyawan" class="card">
        <h2>Daftar Karyawan Aktif</h2>
        <table>
          <thead>
            <tr>
              <th>NIK</th>
              <th>Nama</th>
              <th>Jabatan</th>
              <th>Gaji Pokok</th>
              <th>Tunjangan</th>
              <th>Total Gaji Kotor</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($karyawan_rows)): ?>
              <?php foreach ($karyawan_rows as $row): ?>
                <?php
                  $gp = (float) $row['gaji_pokok'];
                  $tj = (float) $row['tunjangan'];
                  $total_kotor = $gp + $tj;
                ?>
                <tr>
                  <td><strong><?= htmlspecialchars($row['nik']) ?></strong></td>
                  <td><?= htmlspecialchars($row['nama']) ?></td>
                  <td><?= htmlspecialchars($row['jabatan']) ?></td>
                  <td>Rp <?= number_format($gp, 0, ',', '.') ?></td>
                  <td>Rp <?= number_format($tj, 0, ',', '.') ?></td>
                  <td><strong>Rp <?= number_format($total_kotor, 0, ',', '.') ?></strong></td>
                  <td>
                    <div class="aksi-group">
                      <button type="button" class="btn btn-info" onclick='bukaModalEditKaryawan(<?= json_encode([
                        "nik" => $row["nik"],
                        "nama" => $row["nama"],
                        "jabatan" => $row["jabatan"],
                        "gaji_pokok" => $gp,
                        "tunjangan" => $tj
                      ]) ?>)'>Edit</button>
                      <a href="proses_gaji.php?nik=<?= urlencode($row['nik']) ?>" class="btn btn-warning">Gaji</a>
                      <a href="index.php?hapus=<?= urlencode($row['nik']) ?>" class="btn btn-danger" onclick="return confirm('Hapus data karyawan ini beserta riwayat gajinya?')">Hapus</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7">Belum ada data karyawan aktif.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </section>
    </main>
  </div>

  <div id="modalEditKaryawan" class="modal-backdrop">
    <div class="modal-box">
      <h3>Edit Data Karyawan</h3>
      <form method="POST">
        <input type="hidden" id="nik_lama" name="nik_lama">
        <div class="modal-field">
          <label for="nik_edit">NIK</label>
          <input type="text" id="nik_edit" name="nik_edit" required>
        </div>
        <div class="modal-field">
          <label for="nama_edit">Nama Lengkap</label>
          <input type="text" id="nama_edit" name="nama_edit" required>
        </div>
        <div class="modal-field">
          <label for="jabatan_edit">Jabatan</label>
          <input type="text" id="jabatan_edit" name="jabatan_edit" list="daftarOpsiJabatan" required>
        </div>
        <div class="modal-field">
          <label for="gaji_pokok_edit">Gaji Pokok (Rp)</label>
          <input type="number" id="gaji_pokok_edit" name="gaji_pokok_edit" min="0" step="1000" required>
        </div>
        <div class="modal-field">
          <label for="tunjangan_edit">Tunjangan (Rp)</label>
          <input type="number" id="tunjangan_edit" name="tunjangan_edit" min="0" step="1000" required>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" onclick="tutupModalKaryawan()">Batal</button>
          <button type="submit" name="edit_karyawan" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const presetJabatan = <?= json_encode($opsi_jabatan) ?>;

    const inputJabatan = document.getElementById('jabatan');
    const inputGaji = document.getElementById('gaji_pokok');
    const inputTunjangan = document.getElementById('tunjangan');
    if (inputJabatan) {
      inputJabatan.addEventListener('change', function () {
        const cfg = presetJabatan[this.value];
        if (cfg) {
          if (inputGaji) inputGaji.value = cfg.gaji_pokok;
          if (inputTunjangan) inputTunjangan.value = cfg.tunjangan;
        }
      });
    }

    function bukaModalEditKaryawan(data) {
      document.getElementById('nik_lama').value = data.nik;
      document.getElementById('nik_edit').value = data.nik;
      document.getElementById('nama_edit').value = data.nama;
      document.getElementById('jabatan_edit').value = data.jabatan;
      document.getElementById('gaji_pokok_edit').value = data.gaji_pokok;
      document.getElementById('tunjangan_edit').value = data.tunjangan;
      document.getElementById('modalEditKaryawan').classList.add('show');
    }

    function tutupModalKaryawan() {
      document.getElementById('modalEditKaryawan').classList.remove('show');
    }

    function updateJamIndex() {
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

      const el = document.getElementById('jamRealtimeIndex');
      if (el) {
        el.textContent = formatted + ' WIB';
      }
    }
    setInterval(updateJamIndex, 1000);
  </script>
</body>
</html>