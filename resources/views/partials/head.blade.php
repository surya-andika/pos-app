{{-- Bagian <head> yang sama untuk semua halaman. --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
    try { if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
</script>
{{ Vite::fonts() }}
@vite(['resources/css/app.css', 'resources/js/app.js'])
