<?php

/*
 * Identitas toko. Ubah lewat .env (TOKO_NAMA, dst.); dipakai di halaman masuk, menu,
 * judul halaman, kasir, dan struk. Jangan menulis nama toko langsung di halaman.
 */

$nama = trim((string) env('TOKO_NAMA')) ?: 'Toko Senandika';

// Inisial untuk logo: huruf depan dari dua kata pertama, contoh "Toko Senandika" menjadi "TS".
$kata = array_slice(preg_split('/\s+/u', $nama), 0, 2);
$inisial = mb_strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $kata)));

return [
    'nama' => $nama,
    'inisial' => trim((string) env('TOKO_INISIAL')) ?: $inisial,

    'struk' => [
        'penutup' => env('TOKO_STRUK_PENUTUP', 'Terima kasih atas kepercayaan Anda'),
        'ketentuan' => env('TOKO_STRUK_KETENTUAN', 'Barang yang sudah dibeli tidak dapat dikembalikan'),
    ],
];
