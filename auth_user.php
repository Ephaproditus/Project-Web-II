<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getNamaAdminAktif(): string
{
    $username = trim((string) ($_SESSION['username'] ?? ''));
    if ($username !== '') {
        return $username;
    }

    $namaLengkap = trim((string) ($_SESSION['nama_lengkap'] ?? ''));
    if ($namaLengkap !== '') {
        return $namaLengkap;
    }

    return 'Administrator';
}