{{-- Ikon garis per kategori barang. Kategori yang belum punya ikon memakai gambar kardus. --}}
@props(['kategori' => null, 'semua' => false])
@php
    $gambar = $semua ? 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z' : match ($kategori) {
        'Makanan' => 'M4 11h16a8 8 0 01-5 7.4V20H9v-1.6A8 8 0 014 11zM9 4v3M12 3v4M15 4v3',
        'Minuman' => 'M5 9h12v6a5 5 0 01-5 5h-2a5 5 0 01-5-5zM17 10h1.5a2.5 2.5 0 010 5H17M9 3v3M13 3v3',
        'Pakaian' => 'M8 4l-5 3 2 4 2-1v10h10V10l2 1 2-4-5-3a4 4 0 01-8 0z',
        'Busa' => 'M12 3l9 5-9 5-9-5 9-5zM3 12l9 5 9-5M3 16l9 5 9-5',
        'Kain' => 'M7 3h10M7 21h10M8 3v18M16 3v18M8 8l8 3M8 13l8 3',
        'Dakron' => 'M7 18a4.5 4.5 0 01-.5-8.97A5.5 5.5 0 0117.2 8.1 5 5 0 0117 18H7z',
        default => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    };
@endphp
<svg {{ $attributes }} fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $gambar }}"/></svg>
