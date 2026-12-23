@extends('layouts.app')

@section('title', 'Tambah barang')
<?php $activeMenu = 'inventory'; ?>

@section('content')
<div class="page max-w-3xl">
    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('inventory.index') }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke Stok Barang">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">Tambah barang</h1>
                <p class="page-desc">Isi data barang baru. Barang langsung muncul di Kasir setelah disimpan.</p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-5" role="alert">Ada isian yang perlu diperbaiki. Lihat tulisan merah di bawah.</div>
    @endif

    <form method="POST" action="{{ route('inventory.store') }}" enctype="multipart/form-data" class="card">
        @csrf

        <div class="card-body">
            @include('inventory._form')
        </div>
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 px-5 py-4 border-t border-line">
            <a href="{{ route('inventory.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan barang</button>
        </div>
    </form>
</div>
@endsection
