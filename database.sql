CREATE DATABASE IF NOT EXISTS db_penggajian_v2;
USE db_penggajian_v2;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL
);

INSERT INTO users (username, password, nama_lengkap) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator HRD');

CREATE TABLE karyawan (
    nik VARCHAR(20) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jabatan VARCHAR(50) NOT NULL,
    gaji_pokok DECIMAL(15,2) NOT NULL,
    tunjangan DECIMAL(15,2) NOT NULL DEFAULT 0
);

CREATE TABLE penggajian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(20) NOT NULL,
    tanggal DATE NOT NULL,
    bulan_tahun VARCHAR(7) NOT NULL,
    status_kehadiran ENUM('Hadir', 'Sakit', 'Absen') NOT NULL DEFAULT 'Hadir',
    gaji_pokok DECIMAL(15,2) NOT NULL,
    tunjangan DECIMAL(15,2) NOT NULL,
    potongan DECIMAL(15,2) NOT NULL,
    gaji_bersih DECIMAL(15,2) NOT NULL,
    UNIQUE KEY unik_gaji_bulanan (nik, bulan_tahun),
    FOREIGN KEY (nik)
        REFERENCES karyawan(nik)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
);

INSERT INTO karyawan (nik, nama, jabatan, gaji_pokok, tunjangan) VALUES
('2026001', 'Andi Saputra', 'Manager', 7000000, 1500000),
('2026002', 'Budi Santoso', 'Staff Administrasi', 4000000, 500000),
('2026003', 'Citra Dewi', 'Kasir', 3500000, 300000);