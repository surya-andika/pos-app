@extends('layouts.app')
@section('title', 'Rincian piutang')
<?php $activeMenu = 'debt'; ?>

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
    $persen = $debt->original_amount > 0 ? min(100, round(($debt->paid_amount / $debt->original_amount) * 100)) : 0;
@endphp
<div class="page max-w-5xl">
    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('debt.index') }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke Piutang">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">Piutang {{ $debt->customer->name }}</h1>
                <p class="page-desc">
                    {{ $debt->transaction ? 'Nota ' . $debt->transaction->invoice_number : 'Dicatat manual' }} · {{ $debt->created_at->translatedFormat('d M Y, H.i') }}
                    @if ($debt->due_date) · Tenggat <span class="{{ $debt->isOverdue() ? 'text-danger font-medium' : '' }}">{{ $debt->due_date->translatedFormat('d M Y') }}</span> @endif
                </p>
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 flex flex-col gap-5 min-w-0">
            <div class="card card-body">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="stat-label">Sisa piutang</div>
                        <div class="text-2xl font-semibold money {{ $debt->status === 'paid' ? '' : 'text-danger' }}">{{ $rp($debt->remaining_amount) }}</div>
                    </div>
                    <div class="flex flex-wrap gap-1">@include('debt._status')</div>
                </div>
                <div class="mt-4 h-2 rounded-sm bg-surface-2 overflow-hidden" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100" aria-label="Bagian yang sudah dibayar">
                    <div class="h-full {{ $debt->status === 'paid' ? 'bg-success' : 'bg-warning' }}" style="width: {{ $persen }}%"></div>
                </div>
                <p class="hint mt-2">Sudah dibayar {{ $rp($debt->paid_amount) }} dari {{ $rp($debt->original_amount) }} ({{ $persen }}%).</p>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Riwayat pembayaran</h2></div>
                @if ($debt->payments->count())
                    <div class="table-wrap border-0 rounded-none">
                        <table class="tbl">
                            <thead><tr><th>Waktu</th><th>Cara bayar</th><th>Diterima oleh</th><th>Catatan</th><th class="num">Jumlah</th></tr></thead>
                            <tbody>
                                @foreach ($debt->payments as $pay)
                                    <tr>
                                        <td class="text-muted whitespace-nowrap">{{ $pay->created_at->translatedFormat('d M Y, H.i') }}</td>
                                        <td>{{ \App\Models\Transaction::PAYMENT_LABELS[$pay->method] ?? ucfirst($pay->method) }}</td>
                                        <td class="text-muted">{{ $pay->receivedBy->name ?? '-' }}</td>
                                        <td class="text-muted text-xs">{{ $pay->note ?? '-' }}</td>
                                        <td class="num font-semibold">{{ $rp($pay->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="empty">Belum ada pembayaran untuk piutang ini.</p>
                @endif
            </div>

            @if ($debt->transaction?->items->count())
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Barang di nota {{ $debt->transaction->invoice_number }}</h2>
                        <a href="{{ route('report.show', $debt->transaction) }}" class="btn btn-secondary btn-sm">Buka nota</a>
                    </div>
                    <div class="table-wrap border-0 rounded-none">
                        <table class="tbl">
                            <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga satuan</th><th class="num">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($debt->transaction->items as $item)
                                    <tr>
                                        <td class="font-medium">{{ $item->product_name }}</td>
                                        <td class="num whitespace-nowrap">{{ $angka($item->quantity) }} {{ $item->unit }}</td>
                                        <td class="num">{{ $rp($item->price) }}</td>
                                        <td class="num">{{ $rp($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-5">
            @if ($debt->status !== 'paid')
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Terima pembayaran</h2></div>
                    <div class="card-body">@include('debt._pay-form')</div>
                </div>

                <form method="POST" action="{{ route('debt.due-date', $debt) }}" class="card card-body flex flex-col gap-3">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="tenggat" class="label">Tenggat bayar <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <input type="date" id="tenggat" name="due_date" value="{{ old('due_date', $debt->due_date?->toDateString()) }}" min="{{ today()->addDay()->toDateString() }}"
                               class="input @error('due_date') input-error @enderror">
                    </div>
                    <button type="submit" class="btn btn-secondary">Simpan tenggat</button>
                </form>
            @else
                <div class="alert alert-success">
                    <span>Piutang ini sudah lunas pada {{ $debt->updated_at->translatedFormat('d M Y') }}.</span>
                </div>
            @endif

            <div class="card card-body">
                <div class="label mb-1">Pelanggan</div>
                <div class="font-semibold">{{ $debt->customer->name }}</div>
                <div class="text-sm text-muted">{{ $debt->customer->phone ?? 'Tanpa nomor HP' }}</div>
                @if ($debt->customer->trashed())
                    <p class="hint mt-1">Pelanggan ini sudah dihapus dari daftar.</p>
                @else
                    <a href="{{ route('customer.show', $debt->customer) }}" class="btn btn-secondary btn-sm mt-3">Lihat semua belanja dan piutangnya</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
