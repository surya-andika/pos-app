@extends('layouts.app')

@section('title', 'Stok Barang')
<?php $activeMenu = 'inventory'; ?>

@section('content')
@php
    $adaPerkiraan = $products->contains(fn ($p) => $p->hasPrediction());
    $angka = fn ($n) => str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
@endphp
<div class="page" x-data="{ masuk: null }">
    <div class="page-head">
        <div>
            <h1 class="page-title">Stok Barang</h1>
            <p class="page-desc">Daftar barang, harga jual, dan sisa stok di toko.</p>
        </div>
        <a href="{{ route('inventory.create') }}" class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            Tambah barang
        </a>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="stat">
            <div class="stat-label">Jumlah jenis barang</div>
            <div class="stat-value">{{ number_format($summary['total_products'], 0, ',', '.') }}</div>
        </div>
        <div class="stat">
            <div class="stat-label">Stok menipis</div>
            <div class="stat-value {{ $summary['low_stock'] > 0 ? 'text-danger' : '' }}">{{ $summary['low_stock'] }}</div>
            <div class="stat-hint">Sisa stok sudah di bawah batas minimum</div>
        </div>
        <div class="stat col-span-2 sm:col-span-1">
            <div class="stat-label">Nilai stok (harga beli)</div>
            <div class="stat-value money">Rp{{ number_format($summary['total_value'], 0, ',', '.') }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode barang" aria-label="Cari barang" class="input flex-1 min-w-[200px]">
        <select name="category" onchange="this.form.submit()" class="input w-auto" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="input w-auto" aria-label="Keadaan stok">
            <option value="">Semua keadaan stok</option>
            <option value="low" @selected(request('status') === 'low')>Stok menipis saja</option>
        </select>
        <button type="submit" class="btn btn-secondary">Cari</button>
        @if (request()->anyFilled(['q', 'category', 'status']))
            <a href="{{ route('inventory.index') }}" class="btn btn-ghost">Hapus saringan</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Kategori</th>
                    <th class="num">Harga jual</th>
                    <th class="num">Sisa stok</th>
                    @if ($adaPerkiraan) <th>Perkiraan habis</th> @endif
                    <th>Keadaan</th>
                    <th class="text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3 min-w-[180px]">
                                <div class="w-9 h-9 rounded-md bg-surface-2 border border-line grid place-items-center overflow-hidden shrink-0 text-xs font-semibold text-subtle">
                                    @if ($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        {{ strtoupper(mb_substr($product->name, 0, 2)) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="font-medium truncate">{{ $product->name }}</div>
                                    <div class="text-xs text-subtle">{{ $product->sku ? 'Kode ' . $product->sku : 'Tanpa kode' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-muted">{{ $product->category ?? '-' }}</td>
                        <td class="num">Rp{{ number_format($product->price, 0, ',', '.') }}</td>
                        <td class="num whitespace-nowrap">
                            <span class="font-semibold {{ $product->isLowStock() ? 'text-danger' : '' }}">{{ $angka($product->stock) }}</span>
                            <span class="text-xs text-subtle">{{ $product->unit }}</span>
                        </td>
                        @if ($adaPerkiraan)
                        <td class="whitespace-nowrap">
                            @if ($product->hasPrediction())
                                @php $sisaHari = max(0, (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($product->predicted_stockout_at)->startOfDay(), false)); @endphp
                                <span class="text-sm">{{ $sisaHari === 0 ? 'Hari ini' : 'Sekitar ' . $sisaHari . ' hari lagi' }}</span>
                            @else
                                <span class="text-xs text-subtle">Belum cukup data</span>
                            @endif
                        </td>
                        @endif
                        <td>
                            @if ($product->isLowStock())
                                <span class="badge badge-danger"><span class="badge-dot"></span>Menipis</span>
                            @else
                                <span class="badge badge-success"><span class="badge-dot"></span>Aman</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end items-center gap-1">
                                <button type="button" class="btn btn-ghost btn-icon btn-sm hover:text-success" title="Catat stok masuk" aria-label="Catat stok masuk {{ $product->name }}"
                                        @click="masuk = {{ \Illuminate\Support\Js::from(['nama' => $product->name, 'satuan' => $product->unit, 'sisa' => $angka($product->stock), 'langkah' => $product->unit_type === 'decimal' ? '0.01' : '1', 'url' => route('inventory.restock', $product)]) }}; setTimeout(() => $refs.jumlahMasuk.focus(), 50)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                </button>
                                <a href="{{ route('inventory.history', $product) }}" class="btn btn-ghost btn-icon btn-sm" title="Riwayat stok" aria-label="Riwayat stok {{ $product->name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </a>
                                <a href="{{ route('inventory.edit', $product) }}" class="btn btn-ghost btn-icon btn-sm" title="Ubah data barang" aria-label="Ubah {{ $product->name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4"/></svg>
                                </a>
                                <form method="POST" action="{{ route('inventory.destroy', $product) }}"
                                      onsubmit="return confirm('Hapus {{ addslashes($product->name) }} dari daftar barang? Barang ini tidak muncul lagi di Kasir. Riwayat penjualannya tetap ada.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-icon btn-sm hover:text-danger" title="Hapus barang" aria-label="Hapus {{ $product->name }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                @if (request()->anyFilled(['q', 'category', 'status']))
                                    <p class="font-medium text-ink">Tidak ada barang yang cocok</p>
                                    <p class="text-sm">Coba kata lain, atau hapus saringan.</p>
                                @else
                                    <p class="font-medium text-ink">Belum ada barang</p>
                                    <p class="text-sm">Klik "Tambah barang" untuk memasukkan barang pertama.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (method_exists($products, 'links'))
        <div class="mt-4">{{ $products->withQueryString()->links() }}</div>
    @endif

    <div x-show="masuk" x-cloak class="modal-backdrop" @keydown.escape.window="masuk = null">
        <form method="POST" :action="masuk?.url" class="modal-panel sm:max-w-sm" @click.outside="masuk = null" role="dialog" aria-modal="true" aria-labelledby="judulMasuk">
            @csrf
            <div class="card-body flex flex-col gap-4">
                <div>
                    <h2 id="judulMasuk" class="card-title">Catat stok masuk</h2>
                    <p class="text-sm text-muted mt-1"><b x-text="masuk?.nama"></b>, sisa sekarang <span x-text="masuk?.sisa + ' ' + masuk?.satuan"></span></p>
                </div>
                <div class="field">
                    <label for="jumlahMasuk" class="label">Jumlah masuk (<span x-text="masuk?.satuan"></span>)</label>
                    <input type="number" id="jumlahMasuk" x-ref="jumlahMasuk" name="quantity" :step="masuk?.langkah" :min="masuk?.langkah" required class="input">
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
                <button type="button" @click="masuk = null" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan stok masuk</button>
            </div>
        </form>
    </div>
</div>
@endsection
