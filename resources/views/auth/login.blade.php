<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Masuk · {{ config('toko.nama') }}</title>
</head>
<body x-data="{ showPassword: false }" class="min-h-screen grid lg:grid-cols-2">
    <main class="flex flex-col justify-center px-6 py-10 sm:px-10">
        <div class="w-full max-w-sm mx-auto flex flex-col gap-7">
            <div>
                <div class="w-12 h-12 mb-6 rounded-md bg-brand text-on-brand grid place-items-center text-base font-bold" aria-hidden="true">{{ config('toko.inisial') }}</div>
                <h1 class="text-[28px] font-bold leading-tight tracking-tight">{{ config('toko.nama') }}.</h1>
                <p class="text-sm text-muted mt-1">Masuk untuk membuka kasir dan data toko.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
                @csrf
                <div class="field">
                    <label for="email" class="label">Email</label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-4 top-3.5 text-subtle" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM3 7l9 7 9-7"/></svg>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                               autocomplete="username" placeholder="nama@contoh.com" class="input h-11 pl-11 @error('email') input-error @enderror">
                    </div>
                </div>

                <div class="field">
                    <label for="password" class="label">Kata sandi</label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-4 top-3.5 text-subtle" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V7a4 4 0 018 0v4"/></svg>
                        <input :type="showPassword ? 'text' : 'password'" type="password" id="password" name="password" required
                               autocomplete="current-password" class="input h-11 pl-11 pr-28">
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-1.5 top-1.5 btn btn-ghost btn-sm" x-text="showPassword ? 'Sembunyikan' : 'Lihat'">Lihat</button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-muted cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 accent-[var(--c-brand)]">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="btn btn-primary btn-lg w-full">Masuk</button>
            </form>

            <p class="text-xs text-subtle">Lupa kata sandi? Minta pemilik toko untuk mengaturnya ulang.</p>
        </div>
    </main>

    {{-- Rak barang: kotak dan ikon yang sama dengan kartu barang di Kasir. Hanya hiasan. --}}
    <div class="hidden lg:grid place-items-center m-4 rounded-lg bg-brand dark:bg-brand-soft overflow-hidden" aria-hidden="true">
        <div class="grid grid-cols-3 gap-4 w-full max-w-lg px-10">
            @foreach (['Makanan', 'Kain', 'Minuman', 'Busa', 'Pakaian', null, 'Dakron', 'Minuman', 'Makanan'] as $i => $kategori)
                <div class="aspect-square rounded-lg grid place-items-center {{ $i === 4 ? 'bg-surface text-brand shadow-xl dark:bg-brand dark:text-on-brand' : 'bg-on-brand/10 text-on-brand dark:bg-brand/10 dark:text-brand' }}">
                    <x-ikon-kategori :kategori="$kategori" class="w-10 h-10" />
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>
