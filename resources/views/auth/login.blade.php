<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Masuk · {{ config('toko.nama') }}</title>
</head>
<body x-data="{ showPassword: false }" class="min-h-screen grid place-items-center px-4 py-10">
    <div class="w-full max-w-sm flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-md bg-brand text-on-brand grid place-items-center font-bold">{{ config('toko.inisial') }}</div>
            <div>
                <h1 class="text-lg font-semibold leading-tight">{{ config('toko.nama') }}</h1>
                <p class="text-sm text-muted">Masuk untuk membuka sistem toko</p>
            </div>
        </div>

        <div class="card card-body flex flex-col gap-4">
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
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="username" placeholder="nama@contoh.com" class="input @error('email') input-error @enderror">
                </div>

                <div class="field">
                    <label for="password" class="label">Kata sandi</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" type="password" id="password" name="password" required
                               autocomplete="current-password" class="input pr-20">
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-1 top-1 btn btn-ghost btn-sm" x-text="showPassword ? 'Sembunyikan' : 'Lihat'">Lihat</button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-muted cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 accent-[var(--c-brand)]">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="btn btn-primary w-full">Masuk</button>
            </form>
        </div>

        <p class="text-xs text-subtle text-center">Lupa kata sandi? Minta pemilik toko untuk mengaturnya ulang.</p>
    </div>
</body>
</html>
