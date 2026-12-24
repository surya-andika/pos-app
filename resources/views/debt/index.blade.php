@extends('layouts.app')
@section('title', 'Piutang')
<?php $activeMenu = 'debt'; ?>

@section('content')
@php($rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.'))
<div class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Piutang</h1>
            <p class="page-desc">Belanja pelanggan yang belum dibayar penuh.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="stat">
            <div class="stat-label">Total piutang</div>
            <div class="stat-value money {{ $summary['total_active'] > 0 ? 'text-danger' : '' }}">{{ $rp($summary['total_active']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Belum dibayar sama sekali</div>
            <div class="stat-value money">{{ $rp($summary['total_open']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Sedang dicicil</div>
            <div class="stat-value money">{{ $rp($summary['total_partial']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Lewat tenggat</div>
            <div class="stat-value {{ $summary['count_overdue'] > 0 ? 'text-danger' : '' }}">{{ $summary['count_overdue'] }} nota</div>
        </div>
    </div>

    <form method="GET" action="{{ route('debt.index') }}" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama pelanggan" aria-label="Cari pelanggan" class="input flex-1 min-w-[200px]">
        <select name="status" onchange="this.form.submit()" class="input w-auto" aria-label="Keadaan piutang">
            <option value="">Belum lunas</option>
            <option value="open" @selected(request('status') === 'open')>Belum dibayar sama sekali</option>
            <option value="partial" @selected(request('status') === 'partial')>Sedang dicicil</option>
            <option value="overdue" @selected(request('status') === 'overdue')>Lewat tenggat</option>
            <option value="paid" @selected(request('status') === 'paid')>Sudah lunas</option>
        </select>
        <button type="submit" class="btn btn-secondary">Cari</button>
        @if (request()->anyFilled(['q', 'status']))
            <a href="{{ route('debt.index') }}" class="btn btn-ghost">Hapus saringan</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>No. nota</th>
                    <th>Tanggal</th>
                    <th>Tenggat</th>
                    <th class="num">Jumlah awal</th>
                    <th class="num">Sisa</th>
                    <th>Keadaan</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($debts as $debt)
                    <tr>
                        <td>
                            @if ($debt->customer->trashed())
                                <span class="font-medium">{{ $debt->customer->name }}</span> <span class="text-xs text-subtle">(dihapus)</span>
                            @else
                                <a href="{{ route('customer.show', $debt->customer) }}" class="font-medium hover:text-brand">{{ $debt->customer->name }}</a>
                            @endif
                        </td>
                        <td class="text-muted whitespace-nowrap">{{ $debt->transaction?->invoice_number ?? 'Dicatat manual' }}</td>
                        <td class="text-muted whitespace-nowrap">{{ $debt->created_at->translatedFormat('d M Y') }}</td>
                        <td class="whitespace-nowrap {{ $debt->isOverdue() ? 'text-danger font-medium' : 'text-muted' }}">{{ $debt->due_date?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td class="num text-muted">{{ $rp($debt->original_amount) }}</td>
                        <td class="num font-semibold {{ $debt->status === 'paid' ? '' : 'text-danger' }}">{{ $rp($debt->remaining_amount) }}</td>
                        <td class="whitespace-nowrap">@include('debt._status')</td>
                        <td class="text-right"><a href="{{ route('debt.show', $debt) }}" class="btn btn-secondary btn-sm">{{ $debt->status === 'paid' ? 'Lihat rincian' : 'Terima bayar' }}</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <p class="font-medium text-ink">{{ request()->anyFilled(['q', 'status']) ? 'Tidak ada piutang yang cocok' : 'Tidak ada piutang' }}</p>
                                <p class="text-sm">Piutang tercatat otomatis saat pelanggan membayar kurang dari total di Kasir.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $debts->links() }}</div>
</div>
@endsection
