{{-- Formulir terima pembayaran piutang. Dipakai di rincian piutang dan rincian pelanggan. --}}
<form method="POST" action="{{ route('debt.pay', $debt) }}" class="flex flex-col gap-3" x-data="{ jumlah: {{ (float) $debt->remaining_amount }}, terkirim: false }"
      @submit="terkirim ? $event.preventDefault() : terkirim = true">
    @csrf
    <div class="field">
        <label for="bayar-{{ $debt->id }}" class="label">Jumlah dibayar (Rp)</label>
        <input type="number" id="bayar-{{ $debt->id }}" name="amount" x-model="jumlah" step="1" min="1" max="{{ (float) $debt->remaining_amount }}" required class="input money">
        <button type="button" class="text-left text-xs text-brand hover:underline" @click="jumlah = {{ (float) $debt->remaining_amount }}">
            Isi semua sisa: Rp{{ number_format($debt->remaining_amount, 0, ',', '.') }}
        </button>
    </div>
    <div class="field">
        <label for="cara-{{ $debt->id }}" class="label">Cara bayar</label>
        <select id="cara-{{ $debt->id }}" name="method" class="input">
            @foreach (\App\Models\Transaction::PAYMENT_LABELS as $nilai => $nama)
                <option value="{{ $nilai }}">{{ $nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="catatan-{{ $debt->id }}" class="label">Catatan <span class="text-subtle font-normal">(boleh kosong)</span></label>
        <input type="text" id="catatan-{{ $debt->id }}" name="note" class="input">
    </div>
    <button type="submit" class="btn btn-primary">Catat pembayaran</button>
</form>
