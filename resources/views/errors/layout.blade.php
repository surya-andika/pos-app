<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('judul') · {{ config('toko.nama') }}</title>
</head>
<body class="min-h-screen grid place-items-center px-4 py-10">
    <div class="w-full max-w-md card card-body flex flex-col gap-3">
        <p class="text-sm font-medium text-subtle">Kode @yield('kode')</p>
        <h1 class="text-xl font-semibold">@yield('judul')</h1>
        <p class="text-sm text-muted">@yield('pesan')</p>
        <div class="flex flex-wrap gap-2 mt-2">
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke halaman utama</a>
            <button type="button" onclick="history.back()" class="btn btn-secondary">Kembali ke halaman sebelumnya</button>
        </div>
    </div>
</body>
</html>
