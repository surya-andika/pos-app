@extends('layouts.app')
@section('title', 'Data Pelanggan')
<?php $activeMenu = 'customer'; ?>

@section('content')
@php($rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.'))
<div class="page" x-data="{ showAdd: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="showAdd = false">
    <div class="page-head">
        <div>
            <h1 class="page-title">Data Pelanggan</h1>
            <p class="page-desc">Pelanggan tetap, riwayat belanja, dan sisa piutangnya.</p>
        </div>
        <button type="button" @click="showAdd = true" class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            Tambah pelanggan
        </button>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-5" role="status">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route('customer.index') }}" class="flex flex-wrap gap-2 mb-4">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau nomor HP" aria-label="Cari pelanggan" class="input flex-1 min-w-[200px]">
        <button type="submit" class="btn btn-secondary">Cari</button>
        @if (request('q'))
            <a href="{{ route('customer.index') }}" class="btn btn-ghost">Hapus pencarian</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Nomor HP</th>
                    <th class="num">Jumlah transaksi</th>
                    <th class="num">Total belanja</th>
                    <th class="num">Sisa piutang</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr>
                        <td>
                            <div class="font-medium">{{ $c->name }}</div>
                            @if ($c->notes)
                                <div class="text-xs text-subtle truncate max-w-[220px]">{{ $c->notes }}</div>
                            @endif
                        </td>
                        <td class="text-muted whitespace-nowrap">{{ $c->phone ?? '-' }}</td>
                        <td class="num">{{ $c->transactions_count }}</td>
                        <td class="num">{{ $rp($c->total_spent) }}</td>
                        <td class="num">
                            @if ($c->total_debt > 0)
                                <span class="font-semibold text-danger">{{ $rp($c->total_debt) }}</span>
                            @else
                                <span class="badge badge-success">Lunas</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('customer.show', $c) }}" class="btn btn-ghost btn-sm">Lihat rincian</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                @if (request('q'))
                                    <p class="font-medium text-ink">Pelanggan tidak ditemukan</p>
                                    <p class="text-sm">Periksa ejaan nama atau nomor HP.</p>
                                @else
                                    <p class="font-medium text-ink">Belum ada pelanggan</p>
                                    <p class="text-sm">Pelanggan otomatis tercatat saat namanya diisi di Kasir, atau klik "Tambah pelanggan".</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>

    {{-- Jendela tambah pelanggan --}}
    <div x-show="showAdd" x-cloak class="modal-backdrop">
        <div class="modal-panel sm:max-w-md" @click.outside="showAdd = false" role="dialog" aria-modal="true" aria-labelledby="judulTambahPelanggan">
            <div class="card-header">
                <h2 id="judulTambahPelanggan" class="card-title">Tambah pelanggan</h2>
                <button type="button" @click="showAdd = false" class="btn btn-ghost btn-icon btn-sm" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('customer.store') }}">
                @csrf
                <div class="card-body flex flex-col gap-4">
                    <div class="field">
                        <label for="pel-nama" class="label">Nama</label>
                        <input type="text" id="pel-nama" name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror">
                        @error('name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="pel-hp" class="label">Nomor HP <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <input type="tel" id="pel-hp" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" class="input @error('phone') input-error @enderror">
                        @error('phone') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="pel-alamat" class="label">Alamat <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <input type="text" id="pel-alamat" name="address" value="{{ old('address') }}" class="input">
                    </div>
                    <div class="field">
                        <label for="pel-catatan" class="label">Catatan untuk toko <span class="text-subtle font-normal">(boleh kosong)</span></label>
                        <textarea id="pel-catatan" name="notes" rows="2" class="input h-auto py-2">{{ old('notes') }}</textarea>
                        <p class="hint">Hanya terlihat oleh pemilik dan kasir.</p>
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
                    <button type="button" @click="showAdd = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan pelanggan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
