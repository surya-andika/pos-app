@extends('layouts.app')
@section('title', $customer->name)
<?php $activeMenu = 'customer'; ?>

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $piutangAktif = $debts->whereIn('status', ['open', 'partial']);
@endphp
<div class="page" x-data="{ tab: '{{ request('tab') === 'piutang' ? 'debt' : 'history' }}', showEdit: {{ $errors->any() ? 'true' : 'false' }}, showDelete: false, showPayAll: false }"
     @keydown.escape.window="showEdit = false; showDelete = false; showPayAll = false">

    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('customer.index') }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke Data Pelanggan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">{{ $customer->name }}</h1>
                <p class="page-desc">
                    {{ $customer->phone ?? 'Tanpa nomor HP' }}@if ($customer->address) · {{ $customer->address }}@endif
                </p>
                @if ($customer->notes)
                    <p class="hint mt-1">Catatan: {{ $customer->notes }}</p>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="showEdit = true" class="btn btn-secondary">Ubah data</button>
            @if ($customer->total_debt <= 0)
                <button type="button" @click="showDelete = true" class="btn btn-secondary hover:text-danger">Hapus</button>
            @else
                <button type="button" class="btn btn-secondary" disabled title="Pelanggan yang masih punya piutang tidak bisa dihapus">Hapus</button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-5" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-5" role="alert">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5">
        <div class="stat">
            <div class="stat-label">Total belanja</div>
            <div class="stat-value money">{{ $rp($summary['total_spent']) }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Jumlah transaksi</div>
            <div class="stat-value">{{ $summary['total_transactions'] }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Sisa piutang</div>
            <div class="stat-value money {{ $summary['total_debt'] > 0 ? 'text-danger' : '' }}">{{ $summary['total_debt'] > 0 ? $rp($summary['total_debt']) : 'Lunas' }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Belanja terakhir</div>
            <div class="stat-value text-base">{{ $summary['last_visit'] ? \Illuminate\Support\Carbon::parse($summary['last_visit'])->translatedFormat('d M Y') : '-' }}</div>
        </div>
    </div>

    {{-- Pilihan tampilan --}}
    <div class="flex gap-1 border-b border-line mb-4" role="tablist">
        <button type="button" role="tab" @click="tab = 'history'" :aria-selected="tab === 'history'"
                class="px-3 py-2 -mb-px text-sm font-medium border-b-2"
                :class="tab === 'history' ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'">Riwayat belanja</button>
        <button type="button" role="tab" @click="tab = 'debt'" :aria-selected="tab === 'debt'"
                class="px-3 py-2 -mb-px text-sm font-medium border-b-2 flex items-center gap-2"
                :class="tab === 'debt' ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'">
            Piutang
            @if ($piutangAktif->count())
                <span class="badge badge-danger">{{ $piutangAktif->count() }}</span>
            @endif
        </button>
    </div>

    {{-- Riwayat belanja --}}
    <div x-show="tab === 'history'">
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>No. nota</th>
                        <th>Waktu</th>
                        <th>Barang</th>
                        <th class="num">Total</th>
                        <th class="num">Dibayar</th>
                        <th>Piutang</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $trx)
                        <tr>
                            <td class="font-medium whitespace-nowrap">{{ $trx->invoice_number }}</td>
                            <td class="text-muted whitespace-nowrap">{{ $trx->created_at->translatedFormat('d M Y, H.i') }}</td>
                            <td>
                                <div>{{ $trx->items->count() }} jenis barang</div>
                                <div class="text-xs text-subtle truncate max-w-[200px]">{{ $trx->items->pluck('product_name')->join(', ') }}</div>
                            </td>
                            <td class="num">{{ $rp($trx->total) }}</td>
                            <td class="num">{{ $rp($trx->paid_amount) }}</td>
                            <td class="whitespace-nowrap">
                                @if ($trx->debt && $trx->debt->status !== 'paid')
                                    <span class="badge badge-danger">Sisa {{ $rp($trx->debt->remaining_amount) }}</span>
                                @elseif ($trx->debt)
                                    <span class="badge badge-success">Lunas</span>
                                @else
                                    <span class="text-subtle">-</span>
                                @endif
                            </td>
                            <td class="text-right"><a href="{{ route('report.show', $trx) }}" class="btn btn-ghost btn-sm">Lihat nota</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><p class="empty">Pelanggan ini belum pernah belanja.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->appends(['tab' => 'riwayat'])->links() }}</div>
    </div>

    {{-- Piutang --}}
    <div x-show="tab === 'debt'" x-cloak class="flex flex-col gap-4">
        @if ($customer->total_debt > 0)
            <div class="alert alert-info flex-wrap justify-between items-center">
                <span>Total piutang yang belum lunas <b class="money">{{ $rp($customer->total_debt) }}</b> dari {{ $piutangAktif->count() }} nota.</span>
                <button type="button" @click="showPayAll = true" class="btn btn-primary btn-sm">Lunasi semua</button>
            </div>
        @endif

        @forelse ($debts as $debt)
            <div class="card" x-data="{ showPay: false }">
                <div class="card-body flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap gap-1 mb-1">@include('debt._status')</div>
                        <div class="font-medium">{{ $debt->transaction ? 'Nota ' . $debt->transaction->invoice_number : 'Dicatat manual' }}</div>
                        <div class="text-xs text-subtle">
                            {{ $debt->created_at->translatedFormat('d M Y') }}
                            @if ($debt->due_date) · Tenggat <span class="{{ $debt->isOverdue() ? 'text-danger' : '' }}">{{ $debt->due_date->translatedFormat('d M Y') }}</span> @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-muted">Sisa</div>
                        <div class="text-lg font-semibold money {{ $debt->status === 'paid' ? '' : 'text-danger' }}">{{ $rp($debt->remaining_amount) }}</div>
                        <div class="text-xs text-subtle">dari {{ $rp($debt->original_amount) }}</div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 px-5 pb-4">
                    <a href="{{ route('debt.show', $debt) }}" class="btn btn-ghost btn-sm">Lihat rincian</a>
                    @if ($debt->status !== 'paid')
                        <button type="button" @click="showPay = !showPay" class="btn btn-secondary btn-sm" :aria-expanded="showPay">
                            <span x-text="showPay ? 'Tutup' : 'Terima pembayaran'"></span>
                        </button>
                    @endif
                </div>
                @if ($debt->status !== 'paid')
                    <div x-show="showPay" x-cloak class="border-t border-line px-5 py-4 max-w-md">
                        @include('debt._pay-form')
                    </div>
                @endif
            </div>
        @empty
            <div class="card"><p class="empty">Pelanggan ini tidak punya catatan piutang.</p></div>
        @endforelse
    </div>

    {{-- Jendela ubah data --}}
    <div x-show="showEdit" x-cloak class="modal-backdrop">
        <div class="modal-panel sm:max-w-md" @click.outside="showEdit = false" role="dialog" aria-modal="true" aria-labelledby="judulUbahPelanggan">
            <div class="card-header">
                <h2 id="judulUbahPelanggan" class="card-title">Ubah data pelanggan</h2>
                <button type="button" @click="showEdit = false" class="btn btn-ghost btn-icon btn-sm" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('customer.update', $customer) }}">
                @csrf
                @method('PUT')
                <div class="card-body flex flex-col gap-4">
                    <div class="field">
                        <label for="ubah-nama" class="label">Nama</label>
                        <input type="text" id="ubah-nama" name="name" value="{{ old('name', $customer->name) }}" required class="input @error('name') input-error @enderror">
                        @error('name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="ubah-hp" class="label">Nomor HP <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <input type="tel" id="ubah-hp" name="phone" value="{{ old('phone', $customer->phone) }}" class="input @error('phone') input-error @enderror">
                        @error('phone') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="ubah-alamat" class="label">Alamat <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <textarea id="ubah-alamat" name="address" rows="2" class="input h-auto py-2">{{ old('address', $customer->address) }}</textarea>
                    </div>
                    <div class="field">
                        <label for="ubah-catatan" class="label">Catatan untuk toko <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <textarea id="ubah-catatan" name="notes" rows="2" class="input h-auto py-2">{{ old('notes', $customer->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
                    <button type="button" @click="showEdit = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Jendela konfirmasi hapus --}}
    <div x-show="showDelete" x-cloak class="modal-backdrop">
        <div class="modal-panel sm:max-w-sm" @click.outside="showDelete = false" role="alertdialog" aria-modal="true" aria-labelledby="judulHapusPelanggan">
            <div class="card-body flex flex-col gap-2">
                <h2 id="judulHapusPelanggan" class="card-title">Hapus {{ $customer->name }}?</h2>
                <p class="text-sm text-muted">Pelanggan ini dihapus dari daftar dan tidak muncul lagi di pencarian Kasir. Riwayat transaksinya tetap ada di Laporan Penjualan.</p>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
                <button type="button" @click="showDelete = false" class="btn btn-secondary">Batal</button>
                <form method="POST" action="{{ route('customer.destroy', $customer) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger w-full">Hapus pelanggan</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Jendela lunasi semua --}}
    @if ($customer->total_debt > 0)
    <div x-show="showPayAll" x-cloak class="modal-backdrop">
        <div class="modal-panel sm:max-w-sm" @click.outside="showPayAll = false" role="dialog" aria-modal="true" aria-labelledby="judulLunasi">
            <form method="POST" action="{{ route('customer.pay-all', $customer) }}">
                @csrf
                <div class="card-body flex flex-col gap-4">
                    <div>
                        <h2 id="judulLunasi" class="card-title">Lunasi semua piutang</h2>
                        <p class="text-sm text-muted mt-1">{{ $piutangAktif->count() }} nota dengan total <b class="money text-ink">{{ $rp($customer->total_debt) }}</b> dicatat lunas sekaligus.</p>
                    </div>
                    <div class="field">
                        <label for="lunas-cara" class="label">Cara bayar</label>
                        <select id="lunas-cara" name="method" class="input">
                            @foreach (\App\Models\Transaction::PAYMENT_LABELS as $nilai => $nama)
                                <option value="{{ $nilai }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="lunas-catatan" class="label">Catatan <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <input type="text" id="lunas-catatan" name="note" class="input">
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
                    <button type="button" @click="showPayAll = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Catat lunas {{ $rp($customer->total_debt) }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
