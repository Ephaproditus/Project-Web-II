<?php
require "koneksi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = "Username '$username' sudah digunakan, pilih username lain.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hash, $nama_lengkap);

            if ($stmt->execute()) {
                echo "<script>
                        alert('Akun berhasil dibuat! Silakan login dengan akun baru Anda.');
                        window.location.href = 'login.php';
                      </script>";
                exit;
            } else {
                $error = "Gagal mendaftarkan akun: " . $conn->error;
            }
        }
        $cek->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Sistem Penggajian</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box">
            <h2>Daftar Akun Baru</h2>
            <p class="subtitle">Buat akun admin / HRD untuk mengelola sistem</p>

            <?php if ($error): ?>
                <div style="background:#fee2e2; color:#991b1b; padding:10px; border-radius:6px; margin-bottom:15px; font-size:13px; text-align:center;">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" placeholder="Contoh: Trisman" value="<?= e($_POST['nama_lengkap'] ?? '') ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Buat username" value="<?= e($_POST['username'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="reg_password" name="password" placeholder="Minimal 6 karakter" required>
                        <button type="button" class="toggle-password" onclick="togglePass('reg_password', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password">
                            <svg viewBox="0 0 24 24">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Ulangi Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="reg_konfirmasi" name="konfirmasi_password" placeholder="Ketik ulang password" required>
                        <button type="button" class="toggle-password" onclick="togglePass('reg_konfirmasi', this)" aria-label="Lihat atau sembunyikan password" title="Lihat / Sembunyikan Password">
                            <svg viewBox="0 0 24 24">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-gold">Daftar Sekarang</button>
            </form>

            <p style="text-align:center; margin-top:16px; font-size:13px; color:#4b5563;">
                Sudah punya akun? <a href="login.php" style="color:#047857; font-weight:600; text-decoration:none;">Masuk di sini</a>
            </p>
        </div>
    </div>

    <script>
        const eyeOpenSvg = `
            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        `;
        const eyeClosedSvg = `
            <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"></path>
            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a21.85 21.85 0 0 1-2.16 3.19"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
        `;

        function togglePass(inputId, btn) {
            const input = document.getElementById(inputId);
            const svg = btn.querySelector('svg');
            if (input.type === "password") {
                input.type = "text";
                svg.innerHTML = eyeClosedSvg;
            } else {
                input.type = "password";
                svg.innerHTML = eyeOpenSvg;
            }
        }
    </script>
</body>
</html>