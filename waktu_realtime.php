<?php
date_default_timezone_set('Asia/Jakarta');

function getWaktuSekarang(): array {
    $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    return [
        'tanggal'      => $now->format('Y-m-d'),
        'bulan_tahun'  => $now->format('Y-m'),
        'label_waktu'  => $now->format('d/m/Y H:i:s') . ' WIB',
        'iso_realtime' => $now->format('Y-m-d\TH:i:sP'),
    ];
}