@extends('layouts.app')

@section('title', 'Laporan Penjualan')
<?php $activeMenu = 'report'; ?>

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
@endphp
<div class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Laporan Penjualan</h1>
            <p class="page-desc">
                {{ \Illuminate\Support\Carbon::parse($startDate)->translatedFormat('d M Y') }}
                sampai {{ \Illuminate\Support\Carbon::parse($endDate)->translatedFormat('d M Y') }}
            </p>
        </div>
        <form method="GET" action="{{ route('report.index') }}" class="flex flex-wrap items-end gap-2">
            <div class="field">
                <label for="start" class="label">Dari tanggal</label>
                <input type="date" id="start" name="start" value="{{ $startDate }}" class="input">
            </div>
            <div class="field">
                <label for="end" class="label">Sampai tanggal</label>
                <input type="date" id="end" name="end" value="{{ $endDate }}" class="input">
            </div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="stat">
            <div class="stat-label">Total penjualan</div>
            <div class="stat-value money">{{ $rp($summary['total_revenue']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Jumlah transaksi</div>
            <div class="stat-value">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">PPN terkumpul</div>
            <div class="stat-value money">{{ $rp($summary['total_tax']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Rata-rata per transaksi</div>
            <div class="stat-value money">{{ $rp($summary['avg_transaction']) }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card min-w-0 lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Penjualan per hari</h2></div>
            <div class="card-body">
                @if (array_sum([...$chartValues]) > 0)
                    <div class="h-60"><canvas id="grafikPenjualan" aria-label="Grafik total penjualan per hari" role="img"></canvas></div>
                @else
                    <div class="empty h-60">
                        <p class="font-medium text-ink">Belum ada penjualan pada tanggal ini</p>
                        <p class="text-sm">Pilih tanggal lain di bagian atas untuk melihat grafiknya.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Barang paling laku</h2></div>
            <div class="card-body">
                @forelse ($topProducts as $i => $p)
                    <div class="flex items-center gap-3 py-2 border-b border-line last:border-b-0">
                        <span class="w-6 text-sm font-semibold text-subtle money">{{ $i + 1 }}.</span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium truncate">{{ $p->product_name }}</div>
                            <div class="text-xs text-subtle">{{ $angka($p->total_qty) }} {{ $p->unit }} terjual</div>
                        </div>
                        <div class="text-sm font-semibold money shrink-0">{{ $rp($p->total_revenue) }}</div>
                    </div>
                @empty
                    <p class="text-sm text-muted">Belum ada penjualan pada tanggal ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Daftar transaksi</h2></div>
        <div class="table-wrap border-0 rounded-none">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>No. nota</th>
                        <th>Waktu</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th>Cara bayar</th>
                        <th class="num">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $trx)
                        <tr>
                            <td class="font-medium whitespace-nowrap">{{ $trx->invoice_number }}</td>
                            <td class="text-muted whitespace-nowrap">{{ $trx->created_at->translatedFormat('d M Y, H.i') }}</td>
                            <td>{{ $trx->customer_name ?: '-' }}</td>
                            <td class="text-muted">{{ $trx->user->name ?? '-' }}</td>
                            <td><span class="badge badge-neutral">{{ $trx->paymentLabel() }}</span></td>
                            <td class="num font-semibold">{{ $rp($trx->total) }}</td>
                            <td class="text-right">
                                <a href="{{ route('report.show', $trx) }}" class="btn btn-secondary btn-sm">Lihat rincian</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">
                                    <p class="font-medium text-ink">Tidak ada transaksi pada tanggal ini</p>
                                    <p class="text-sm">Pilih tanggal lain di bagian atas.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
</div>
@endsection

@if (array_sum([...$chartValues]) > 0)
@push('scripts')
    @vite('resources/js/grafik.js')
    <script type="module">
        window.gambarGrafikPenjualan(document.getElementById('grafikPenjualan'), @json($chartLabels), @json($chartValues));
    </script>
@endpush
@endif
