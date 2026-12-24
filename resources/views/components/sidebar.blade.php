@props(['active' => 'pos'])
@php
    $user = Auth::user();
    $menu = [
        ['Penjualan', [
            ['pos', 'pos.index', 'Kasir', 'M3 7h18M5 7l1.5 12h11L19 7M9 11v4m6-4v4M8 7a4 4 0 018 0'],
        ]],
    ];
    if ($user?->isAdmin()) {
        $menu[0][1][] = ['report', 'report.index', 'Laporan Penjualan', 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6'];
        $menu[] = ['Barang', [
            ['inventory', 'inventory.index', 'Stok Barang', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ]];
        $menu[] = ['Pelanggan', [
            ['customer', 'customer.index', 'Data Pelanggan', 'M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM21 19v-1a4 4 0 00-3-3.87M16 3.13a3.5 3.5 0 010 6.75'],
            ['debt', 'debt.index', 'Piutang', 'M3 6h18v12H3zM3 10h18M7 15h3'],
        ]];
    }
@endphp

<aside class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full transition-transform lg:translate-x-0 shrink-0
              flex flex-col bg-surface border-r border-line"
       :class="[menuOpen ? 'translate-x-0' : '', lebar ? 'lg:w-60' : 'lg:w-20 rail']" aria-label="Menu utama">
    <div class="flex items-center gap-3 h-16 px-4 border-b border-line">
        <div class="w-9 h-9 rounded-md bg-brand text-on-brand grid place-items-center text-sm font-bold">{{ config('toko.inisial') }}</div>
        <div class="rail-hide min-w-0">
            <div class="font-bold leading-tight truncate">{{ config('toko.nama') }}</div>
            <div class="text-xs text-subtle">Sistem toko</div>
        </div>
        <button type="button" class="btn btn-ghost btn-icon btn-sm ml-auto lg:hidden" @click="menuOpen = false" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    {{-- Ciutkan atau bentangkan: menempel di tepi kanan, tempatnya sama saat menu lebar maupun ramping. --}}
    <button type="button" @click="lebar = !lebar" :title="lebar ? 'Ciutkan menu' : 'Bentangkan menu'" :aria-label="lebar ? 'Ciutkan menu' : 'Bentangkan menu'" :aria-expanded="lebar"
            class="hidden lg:grid place-items-center absolute top-[18px] -right-3.5 w-7 h-7 rounded-full bg-surface border border-line-strong text-muted shadow-sm cursor-pointer hover:bg-brand hover:border-brand hover:text-on-brand transition-colors">
        <svg class="w-3.5 h-3.5 transition-transform" :class="lebar ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
    </button>

    <nav class="flex-1 overflow-y-auto px-3 pb-4">
        @foreach ($menu as [$judul, $items])
            <div class="nav-group"><span class="rail-hide">{{ $judul }}</span></div>
            <div class="flex flex-col gap-0.5">
                @foreach ($items as [$kunci, $rute, $nama, $ikon])
                    <a href="{{ route($rute) }}" class="nav-link" title="{{ $nama }}" @if ($active === $kunci) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ikon }}"/></svg>
                        <span class="rail-hide">{{ $nama }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="border-t border-line p-3 flex flex-col gap-1">
        <div class="flex items-center gap-3 px-3 py-2">
            <div class="w-8 h-8 rounded-full bg-surface-2 border border-line grid place-items-center text-xs font-semibold text-muted">
                {{ strtoupper(mb_substr($user->name ?? 'T', 0, 1)) }}
            </div>
            <div class="rail-hide min-w-0">
                <div class="text-sm font-medium truncate">{{ $user->name ?? 'Tamu' }}</div>
                <div class="text-xs text-subtle">{{ $user?->isAdmin() ? 'Pemilik / Admin' : 'Kasir' }}</div>
            </div>
        </div>
        <button type="button" class="nav-link w-full" title="Ganti tampilan terang atau gelap" @click="darkMode = !darkMode">
            <svg x-show="!darkMode" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20.4 15.4A9 9 0 018.6 3.6 9 9 0 1020.4 15.4z"/></svg>
            <svg x-show="darkMode" x-cloak fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.4 1.4m11.4 11.4l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <span class="rail-hide" x-text="darkMode ? 'Tampilan terang' : 'Tampilan gelap'">Tampilan gelap</span>
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full hover:text-danger" title="Keluar">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M15 17l5-5-5-5M20 12H9M12 21H5a1 1 0 01-1-1V4a1 1 0 011-1h7"/></svg>
                <span class="rail-hide">Keluar</span>
            </button>
        </form>
    </div>
</aside>
