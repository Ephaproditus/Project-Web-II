<?php
session_start();
require "koneksi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?? $user['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Penggajian</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 20px;
            background: linear-gradient(135deg, #064e3b 0%, #047857 55%, #065f46 100%);
        }

        .auth-shell {
            width: 100%;
            max-width: 1040px;
            display: grid;
            grid-template-columns: 1.25fr 0.85fr;
            gap: 24px;
            align-items: center;
        }

        .intro-panel {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 18px;
            padding: 30px 28px;
            color: #ffffff;
            backdrop-filter: blur(6px);
        }

        .intro-tag {
            display: inline-block;
            background: rgba(251, 191, 36, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.55);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .intro-panel h2 {
            margin: 0 0 10px;
            font-size: 26px;
            line-height: 1.25;
            color: #ffffff;
        }

        .intro-panel > p {
            margin: 0 0 20px;
            font-size: 14px;
            line-height: 1.6;
            color: #d1fae5;
        }

        .flow-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }

        .flow-card {
            background: rgba(6, 78, 59, 0.68);
            border-left: 4px solid #fbbf24;
            border-radius: 12px;
            padding: 13px 16px;
        }

        .flow-card strong {
            display: block;
            font-size: 14px;
            color: #fbbf24;
            margin-bottom: 4px;
        }

        .flow-card span {
            display: block;
            font-size: 13px;
            line-height: 1.5;
            color: #ecfdf5;
        }

        .intro-footer-note {
            font-size: 12px;
            color: #a7f3d0;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            padding-top: 14px;
        }

        .login-card {
            width: 100%;
            background: #ffffff;
            border-radius: 18px;
            padding: 32px 28px;
            border-top: 4px solid #d97706;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.22);
        }

        .login-card h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #064e3b;
        }

        .login-card p.subtitle {
            margin: 6px 0 22px;
            font-size: 13px;
            color: #4b5563;
        }

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .form-group input {
            width: 100%;
            padding: 11px 42px 11px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            background: #f9fafb;
            font-size: 14px;
            color: #111827;
            transition: all 0.2s ease;
        }

        .form-group input:focus {
            outline: none;
            background: #ffffff;
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.16);
        }

        .toggle-pass {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #4b5563;
            padding: 4px;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
            color: #fbbf24;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(6, 78, 59, 0.25);
            transition: all 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
        }

        .register-link {
            margin-top: 18px;
            text-align: center;
            font-size: 13px;
            color: #4b5563;
        }

        .register-link a {
            color: #047857;
            font-weight: 700;
            text-decoration: none;
        }

        .register-link a:hover {
            color: #d97706;
            text-decoration: underline;
        }

        @media (max-width: 900px) {
            .auth-shell {
                grid-template-columns: 1fr;
                max-width: 520px;
            }
            .intro-panel {
                padding: 24px 20px;
            }
            .intro-panel h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <section class="intro-panel" aria-label="Pengenalan Sistem Penggajian">
            <span class="intro-tag">Tentang Sistem Penggajian</span>
            <h2>Absensi, Lembur, dan Gaji Terhubung Otomatis dalam Satu Aplikasi</h2>
            <p>
                Sistem Informasi Penggajian Karyawan membantu admin mengelola data pegawai,
                merekap kehadiran &amp; lembur, menghitung potongan serta gaji bersih otomatis,
                dan menyiapkan slip gaji bulanan secara rapi.
            </p>

            <div class="flow-list">
                <div class="flow-card">
                    <strong>1. Data Karyawan, Jabatan &amp; Tunjangan</strong>
                    <span>Atur NIK, jabatan, gaji pokok, dan tunjangan awal secara terpusat.</span>
                </div>
                <div class="flow-card">
                    <strong>2. Absensi &amp; Lembur Periode Aktif</strong>
                    <span>Catat status Hadir, Izin, Sakit, Alpa beserta jam lembur dan pantau estimasi potongan maupun uang lembur.</span>
                </div>
                <div class="flow-card">
                    <strong>3. Proses Gaji Otomatis &amp; Slip Gaji</strong>
                    <span>Hitung gaji otomatis berdasarkan rekap absensi periode berjalan dan cetak slip gaji kapan saja.</span>
                </div>
            </div>

            <div class="intro-footer-note">
                Silakan masuk menggunakan akun terdaftar di samping untuk mulai mengelola data.
            </div>
        </section>

        <div id="form-login" class="login-card">
            <h1>Sistem Penggajian</h1>
            <p class="subtitle">Masuk menggunakan nama akun Anda untuk mengelola gaji</p>

            <?php if ($error !== ""): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Nama Pengguna / Username</label>
                    <input type="text" id="username" name="username" placeholder="Masukkan nama pengguna" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pass" onclick="togglePassword()" aria-label="Tampilkan password">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Masuk ke Sistem</button>
            </form>

            <div class="register-link">
                Belum punya akun? <a href="register.php">Buat akun baru</a>
            </div>
            <div class="register-link" style="margin-top: 10px;">
                <a href="tentang_web.php">Tentang Web &amp; Cara Penggunaan &rarr;</a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById("password");
            input.type = input.type === "password" ? "text" : "password";
        }
    </script>
</body>
</html>