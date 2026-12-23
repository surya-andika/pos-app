@extends('layouts.app')
@section('title', 'Rincian transaksi ' . $transaction->invoice_number)
<?php $activeMenu = 'report'; ?>

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
    $sisaPiutang = (float) ($transaction->debt->remaining_amount ?? 0);
@endphp
<div class="page max-w-5xl">
    @if (request('edited'))
        <div class="alert alert-success mb-5" role="status">Perubahan nota tersimpan. Stok barang sudah disesuaikan.</div>
    @endif

    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('report.index') }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke Laporan Penjualan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">Nota {{ $transaction->invoice_number }}</h1>
                <p class="page-desc">{{ $transaction->created_at->translatedFormat('d M Y, H.i') }} · Kasir {{ $transaction->user->name ?? '-' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($transaction->status !== 'void' && Auth::user()?->isAdmin())
                <a href="{{ route('pos.edit', $transaction) }}" class="btn btn-secondary">Ubah nota</a>
            @endif
            {{-- Struk dibuka di tab baru: halaman itu hanya berisi struk, tanpa menu aplikasi. --}}
            <a href="{{ route('pos.print', $transaction) }}" target="_blank" class="btn btn-primary">Cetak struk</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Barang yang dibeli</h2></div>
            <div class="table-wrap border-0 rounded-none">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Harga satuan</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaction->items as $item)
                            <tr>
                                <td class="font-medium">{{ $item->product_name }}</td>
                                <td class="num whitespace-nowrap">{{ $angka($item->quantity) }} {{ $item->unit }}</td>
                                <td class="num">{{ $rp($item->price) }}</td>
                                <td class="num font-semibold">{{ $rp($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col gap-5">
            <div class="card card-body">
                <div class="label mb-1">Pelanggan</div>
                <div class="font-semibold">{{ $transaction->customer_name ?: 'Tidak dicatat' }}</div>
                @if ($transaction->customer_id)
                    <a href="{{ route('customer.show', $transaction->customer_id) }}" class="text-sm text-brand hover:underline mt-1 inline-block">Lihat data pelanggan</a>
                @endif
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Pembayaran</h2></div>
                <dl class="card-body text-sm flex flex-col gap-2">
                    <div class="flex justify-between text-muted"><dt>Subtotal</dt><dd class="money">{{ $rp($transaction->subtotal) }}</dd></div>
                    <div class="flex justify-between text-muted"><dt>PPN 11%</dt><dd class="money">{{ $rp($transaction->tax) }}</dd></div>
                    <div class="flex justify-between font-semibold text-base pt-2 border-t border-line"><dt>Total</dt><dd class="money">{{ $rp($transaction->total) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Cara bayar</dt><dd>{{ $transaction->paymentLabel() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Dibayar</dt><dd class="money">{{ $rp($transaction->paid_amount) }}</dd></div>
                    @if ((float) $transaction->change_amount > 0)
                        <div class="flex justify-between"><dt class="text-muted">Kembalian</dt><dd class="money">{{ $rp($transaction->change_amount) }}</dd></div>
                    @endif
                    @if ($sisaPiutang > 0)
                        <div class="flex justify-between text-danger font-medium"><dt>Sisa piutang</dt><dd class="money">{{ $rp($sisaPiutang) }}</dd></div>
                    @endif
                </dl>
            </div>

            @if ($transaction->note)
                <div class="card card-body">
                    <div class="label mb-1">Catatan</div>
                    <p class="text-sm">{{ $transaction->note }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
