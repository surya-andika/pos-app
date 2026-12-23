{{-- Label keadaan piutang. Dipakai di daftar piutang, rincian piutang, dan rincian pelanggan. --}}
@php($k = ['open' => ['badge-danger', 'Belum dibayar'], 'partial' => ['badge-warning', 'Dicicil'], 'paid' => ['badge-success', 'Lunas']][$debt->status] ?? ['badge-neutral', ucfirst($debt->status)])
<span class="badge {{ $k[0] }}"><span class="badge-dot"></span>{{ $k[1] }}</span>
@if ($debt->isOverdue())
    <span class="badge badge-danger">Lewat tenggat</span>
@endif
