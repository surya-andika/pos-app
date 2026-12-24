<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Struk {{ $transaction->invoice_number }}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: 'Courier New', Courier, monospace;
        font-size: 12px;
        color: #000;
        background: #fff;
        width: 78mm;
        padding: 5mm 4mm;
    }
    .center  { text-align: center; }
    .right   { text-align: right; }
    .bold    { font-weight: 700; }
    .xlarge  { font-size: 17px; font-weight: 900; letter-spacing: 1px; }
    .large   { font-size: 14px; font-weight: 900; }
    .small   { font-size: 10px; color: #444; }
    .dashed  { border-top: 1px dashed #000; margin: 5px 0; }
    .row     { display: flex; justify-content: space-between; align-items: baseline; margin: 2px 0; }
    .red     { color: red; font-weight: 700; }
    table    { width: 100%; border-collapse: collapse; margin: 4px 0; }
    td, th   { vertical-align: top; padding: 2px 0; font-size: 11px; }
    th       { font-weight: 700; border-bottom: 1px solid #000; padding-bottom: 3px; }
    .item-name { font-weight: 700; }
    .item-detail { font-size: 10px; color: #333; }
    @media print {
        body { width: 78mm; }
        @page { margin: 0; size: 80mm auto; }
    }
</style>
</head>
<body>

    {{-- KOP --}}
    <div class="center xlarge">{{ mb_strtoupper(config('toko.nama')) }}</div>
    <div class="center small" style="margin:2px 0 6px;">Struk Pembelian</div>

    <div class="dashed"></div>

    {{-- INFO TRANSAKSI --}}
    <div class="row"><span>No. Nota</span><span class="bold">{{ $transaction->invoice_number }}</span></div>
    <div class="row"><span>Tanggal</span><span>{{ $transaction->created_at->translatedFormat('d M Y, H.i') }}</span></div>
    <div class="row"><span>Kasir</span><span>{{ $transaction->user->name ?? '-' }}</span></div>
    @if($transaction->customer_name)
    <div class="row"><span>Pelanggan</span><span class="bold">{{ $transaction->customer_name }}</span></div>
    @endif

    <div class="dashed"></div>

    {{-- ITEM --}}
    @foreach($transaction->items as $item)
    <div style="margin-bottom:5px;">
        <div class="item-name">{{ $item->product_name }}</div>
        <div class="row item-detail">
            <span>{{ rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->unit }}
                  × Rp {{ number_format((float)$item->price, 0, ',', '.') }}</span>
            <span class="bold">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</span>
        </div>
    </div>
    @endforeach

    <div class="dashed"></div>

    {{-- TOTALS --}}
    <div class="row"><span>Subtotal</span><span>Rp {{ number_format((float)$transaction->subtotal, 0, ',', '.') }}</span></div>
    <div class="row"><span>PPN (11%)</span><span>Rp {{ number_format((float)$transaction->tax, 0, ',', '.') }}</span></div>

    <div class="dashed"></div>

    <div class="row large" style="margin:3px 0;"><span>Total</span><span>Rp {{ number_format((float)$transaction->total, 0, ',', '.') }}</span></div>

    <div class="dashed"></div>

    <div class="row"><span>Bayar ({{ $transaction->paymentLabel() }})</span><span>Rp {{ number_format((float)$transaction->paid_amount, 0, ',', '.') }}</span></div>

    @if((float)$transaction->change_amount > 0)
    <div class="row"><span>Kembalian</span><span>Rp {{ number_format((float)$transaction->change_amount, 0, ',', '.') }}</span></div>
    @endif

    @if($cicilan > 0)
    <div class="row"><span>Cicilan masuk</span><span>Rp {{ number_format($cicilan, 0, ',', '.') }}</span></div>
    @endif

    @if($debt > 0)
    <div class="row red"><span>Belum dibayar</span><span>Rp {{ number_format($debt, 0, ',', '.') }}</span></div>
    @endif

    @if($transaction->note)
    <div class="dashed"></div>
    <div class="small">Catatan: {{ $transaction->note }}</div>
    @endif

    <div class="dashed"></div>

    {{-- FOOTER --}}
    <div class="center small">{{ config('toko.struk.penutup') }}</div>
    <div class="center small">{{ config('toko.struk.ketentuan') }}</div>
    <div class="center small" style="margin-top:4px; font-size:9px; color:#888;">
        Dicetak {{ now()->translatedFormat('d M Y, H.i') }}
    </div>

</body>
</html>
