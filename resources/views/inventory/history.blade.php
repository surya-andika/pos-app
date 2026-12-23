@extends('layouts.app')

@section('title', 'Riwayat stok')
<?php $activeMenu = 'inventory'; ?>

@section('content')
@php
    $angka = fn ($n) => str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
    $jenis = [
        'in' => ['Masuk', 'badge-success'],
        'out' => ['Keluar', 'badge-danger'],
        'adjustment' => ['Penyesuaian', 'badge-warning'],
    ];
    $sumber = [
        'sale' => 'Penjualan',
        'restock' => 'Barang masuk',
        'manual' => 'Diubah manual',
        'edit_reversal' => 'Nota diubah (stok dikembalikan)',
        'edit_sale' => 'Nota diubah (stok dipotong lagi)',
    ];
@endphp
<div class="page max-w-5xl">
    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('inventory.index') }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke Stok Barang">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">Riwayat stok: {{ $product->name }}</h1>
                <p class="page-desc">Sisa stok sekarang {{ $angka($product->stock) }} {{ $product->unit }}. Setiap barang masuk, terjual, atau diubah tercatat di sini.</p>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Jenis</th>
                    <th>Sebab</th>
                    <th class="num">Jumlah</th>
                    <th class="num">Stok sebelum</th>
                    <th class="num">Stok sesudah</th>
                    <th>Dicatat oleh</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $m)
                    @php [$label, $warna] = $jenis[$m->type] ?? [ucfirst($m->type), 'badge-neutral']; @endphp
                    <tr>
                        <td class="whitespace-nowrap text-muted">{{ $m->created_at->translatedFormat('d M Y, H.i') }}</td>
                        <td><span class="badge {{ $warna }}">{{ $label }}</span></td>
                        <td class="text-muted">{{ $sumber[$m->source] ?? ucfirst(str_replace('_', ' ', $m->source)) }}</td>
                        <td class="num font-semibold whitespace-nowrap">{{ $m->type === 'out' ? '−' : '+' }}{{ $angka($m->quantity) }} {{ $product->unit }}</td>
                        <td class="num text-muted">{{ $angka($m->stock_before) }}</td>
                        <td class="num">{{ $angka($m->stock_after) }}</td>
                        <td class="text-muted">{{ $m->user->name ?? '-' }}</td>
                        <td class="text-muted text-xs">{{ $m->note ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <p class="font-medium text-ink">Belum ada riwayat</p>
                                <p class="text-sm">Riwayat muncul setelah barang ini terjual atau ada barang masuk.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
</div>
@endsection
