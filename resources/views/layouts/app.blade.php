<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title', 'Kasir') · {{ config('toko.nama') }}</title>
    @stack('styles')
</head>

<body x-data="globalApp()" class="min-h-screen">
    <div class="flex min-h-screen">
        {{-- Menu samping: tetap di laptop, bisa dibuka-tutup di HP --}}
        <div x-show="menuOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-overlay lg:hidden" @click="menuOpen = false"></div>
        <x-sidebar :active="$activeMenu ?? 'pos'" />

        <div class="flex-1 min-w-0 flex flex-col transition-[padding]" :class="lebar ? 'lg:pl-60' : 'lg:pl-20'">
            {{-- Bilah atas di HP --}}
            <header class="lg:hidden sticky top-0 z-30 flex items-center gap-3 h-14 px-4 bg-surface border-b border-line">
                <button type="button" class="btn btn-ghost btn-icon btn-sm" @click="menuOpen = true" aria-label="Buka menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="font-semibold">{{ config('toko.nama') }}</span>
            </header>

            <main class="flex-1 min-w-0">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Pemberitahuan singkat --}}
    <div class="fixed inset-x-4 top-4 lg:top-auto lg:bottom-6 z-[100] flex flex-col items-center gap-2 pointer-events-none" aria-live="polite">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition.opacity class="alert pointer-events-auto shadow-lg min-w-[260px] max-w-[360px] bg-surface"
                 :class="toast.type === 'error' ? 'alert-danger' : (toast.type === 'info' ? 'alert-info' : 'alert-success')">
                <span x-text="toast.msg"></span>
            </div>
        </template>
    </div>

    @if (session('error') && ($activeMenu ?? 'pos') === 'pos')
        <script type="module">
            window.dispatchEvent(new CustomEvent('toast', { detail: { msg: {{ \Illuminate\Support\Js::from(session('error')) }}, type: 'error' } }));
        </script>
    @endif

    @stack('scripts')
</body>
</html>
