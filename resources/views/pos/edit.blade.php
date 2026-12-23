@extends('layouts.app')
@section('title', 'Ubah nota ' . $transaction->invoice_number)
<?php $activeMenu = 'pos'; ?>

@section('content')
<div class="page" x-data="editNota()" @keydown.window="handleKeydown($event)">

    <div class="page-head">
        <div class="flex items-start gap-3">
            <a href="{{ route('report.show', $transaction) }}" class="btn btn-secondary btn-icon" aria-label="Kembali ke detail transaksi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="page-title">Ubah nota {{ $transaction->invoice_number }}</h1>
                <p class="page-desc">Dibuat {{ $transaction->created_at->translatedFormat('d M Y, H.i') }}</p>
            </div>
        </div>
    </div>

    <div class="alert alert-info mb-5">
        <span>Stok barang ikut disesuaikan otomatis setelah perubahan disimpan.</span>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        {{-- Barang --}}
        <div class="lg:col-span-2 flex flex-col gap-5 min-w-0">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Tambah barang</h2></div>
                <div class="card-body flex flex-col gap-3">
                    <input type="search" x-model="search" placeholder="Cari nama barang" class="input" aria-label="Cari barang">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-64 overflow-y-auto">
                        @foreach ($products as $product)
                        <button type="button" @click="addItem({
                                    id: {{ $product->id }},
                                    name: {{ json_encode($product->name) }},
                                    price: {{ (float) $product->price }},
                                    unit: {{ json_encode($product->unit) }},
                                    unitType: {{ json_encode($product->unit_type) }},
                                    stock: {{ (float) $product->stock }}
                                })"
                                x-show="search === '' || {{ json_encode(strtolower($product->name)) }}.includes(search.toLowerCase())"
                                class="text-left rounded-md border border-line px-3 py-2 hover:border-brand">
                            <span class="block text-sm font-medium truncate">{{ $product->name }}</span>
                            <span class="block text-xs text-subtle">
                                Rp{{ number_format($product->price, 0, ',', '.') }} per {{ $product->unit }} ·
                                <span class="{{ $product->isLowStock() ? 'text-danger' : '' }}">sisa {{ str_replace('.', ',', rtrim(rtrim(number_format($product->stock, 2, '.', ''), '0'), '.')) }}</span>
                            </span>
                        </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Barang di nota</h2></div>
                <template x-for="item in items" :key="item.id">
                    <div class="flex flex-wrap items-center gap-3 px-5 py-3 border-b border-line last:border-b-0">
                        <div class="flex-1 min-w-[140px]">
                            <div class="text-sm font-medium truncate" x-text="item.name"></div>
                            <div class="text-xs text-subtle" x-text="'Rp' + formatRupiah(item.price) + ' per ' + item.unit"></div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="decrement(item)" class="btn btn-secondary btn-icon btn-sm" :aria-label="'Kurangi ' + item.name">&minus;</button>
                            <input type="text" inputmode="decimal" :value="formatQty(item.qty).replace('.', ',')" @change="updateQty(item, $event.target.value.replace(',', '.'))"
                                   class="input h-8 w-16 text-center money" :aria-label="'Jumlah ' + item.name">
                            <button type="button" @click="increment(item)" class="btn btn-secondary btn-icon btn-sm" :aria-label="'Tambah ' + item.name">+</button>
                        </div>
                        <div class="w-28 text-right text-sm font-semibold money" x-text="'Rp' + formatRupiah(item.price * item.qty)"></div>
                        <button type="button" @click="removeItem(item.id)" class="btn btn-ghost btn-icon btn-sm hover:text-danger" :aria-label="'Hapus ' + item.name">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                        </button>
                    </div>
                </template>
                <template x-if="items.length === 0">
                    <p class="empty">Nota masih kosong. Tambahkan barang dari daftar di atas.</p>
                </template>
            </div>
        </div>

        {{-- Pelanggan dan pembayaran --}}
        <div class="flex flex-col gap-5 min-w-0">
            <div class="card card-body flex flex-col gap-4">
                <div class="field relative" x-data="{ open: false, suggestions: [] }">
                    <label for="ubahPelanggan" class="label">Pelanggan</label>
                    <input type="text" id="ubahPelanggan" x-model="customerName" autocomplete="off"
                           @input.debounce.300ms="customerId = null; searchCustomer($event.target.value, suggestions, () => open = suggestions.length > 0)"
                           @focus="if (suggestions.length) open = true" @blur.debounce.200ms="open = false"
                           placeholder="Boleh dikosongkan" class="input">
                    <div x-show="open" x-cloak class="absolute z-20 left-0 right-0 top-full mt-1 card shadow-lg overflow-hidden">
                        <template x-for="s in suggestions" :key="s.id">
                            <button type="button" @click="customerName = s.name; customerId = s.id; open = false" class="w-full text-left px-3 py-2 hover:bg-surface-2">
                                <span class="block text-sm font-medium" x-text="s.name"></span>
                                <span class="block text-xs text-subtle" x-text="s.phone ?? ''"></span>
                            </button>
                        </template>
                    </div>
                    <span x-show="customerId" x-cloak class="hint">Terhubung ke pelanggan terdaftar</span>
                </div>

                <div class="field">
                    <label for="ubahBayar" class="label">Cara bayar</label>
                    <select id="ubahBayar" x-model="paymentMethod" class="input">
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                        <option value="debit">Kartu debit</option>
                    </select>
                </div>

                <div class="field">
                    <label for="ubahDibayar" class="label">Jumlah dibayar</label>
                    <input type="text" id="ubahDibayar" x-model="paidAmountDisplay" @input="onPaidInput($event)" @focus="$event.target.select()"
                           inputmode="numeric" placeholder="0" class="input money">
                </div>

                <div class="field">
                    <label for="ubahCatatan" class="label">Catatan</label>
                    <input type="text" id="ubahCatatan" x-model="note" placeholder="Boleh dikosongkan" class="input">
                </div>
            </div>

            <div class="card card-body">
                <dl class="text-sm flex flex-col gap-1.5">
                    <div class="flex justify-between text-muted"><dt>Subtotal</dt><dd class="money" x-text="'Rp' + formatRupiah(subtotal)"></dd></div>
                    <div class="flex justify-between text-muted"><dt>PPN 11%</dt><dd class="money" x-text="'Rp' + formatRupiah(tax)"></dd></div>
                    <div class="flex justify-between text-base font-semibold pt-2 border-t border-line"><dt>Total</dt><dd class="money" x-text="'Rp' + formatRupiah(total)"></dd></div>
                    <div x-show="paidAmount >= total" class="flex justify-between text-success"><dt>Kembalian</dt><dd class="money" x-text="'Rp' + formatRupiah(paidAmount - total)"></dd></div>
                    <div x-show="paidAmount < total" class="flex justify-between text-warning"><dt>Kurang, jadi piutang</dt><dd class="money" x-text="'Rp' + formatRupiah(total - paidAmount)"></dd></div>
                </dl>
                <button type="button" @click="saveChanges()" :disabled="processing || items.length === 0" class="btn btn-primary btn-lg w-full mt-4">
                    <span x-text="processing ? 'Menyimpan...' : 'Simpan perubahan'"></span>
                </button>
                <a href="{{ route('report.show', $transaction) }}" class="btn btn-ghost w-full mt-2">Batal</a>
            </div>
        </div>
    </div>

    {{--
        FIX: Semua data PHP diletakkan di sini sebagai data-attribute HTML.
        Ini menghindari konflik kurung kurawal Blade vs JS di dalam tag <script>.
    --}}
    @php
        $initialItems = $transaction->items->map(function ($i) {
            return [
                'id'        => $i->product_id,
                'name'      => $i->product_name,
                'price'     => (float) $i->price,
                'unit'      => $i->unit,
                'unit_type' => 'integer',
                'stock'     => 9999,
                'qty'       => (float) $i->quantity,
            ];
        })->values()->toArray();
    @endphp

    <div id="edit-initial-data"
         style="display:none"
         data-items="{{ json_encode($initialItems) }}"
         data-customer-name="{{ $transaction->customer_name ?? '' }}"
         data-customer-id="{{ json_encode($transaction->customer_id) }}"
         data-payment-method="{{ $transaction->payment_method }}"
         data-paid-amount="{{ (float) $transaction->paid_amount }}"
         data-paid-amount-display="{{ number_format((float) $transaction->paid_amount, 0, ',', '.') }}"
         data-note="{{ $transaction->note ?? '' }}">
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const CSRF       = document.querySelector('meta[name="csrf-token"]').content;
    const UPDATE_URL = '{{ route("pos.update", $transaction) }}';
    const REDIRECT   = '{{ route("report.show", $transaction) }}';

    /*
     * FIX: Bangun INITIAL_ITEMS di PHP sebelum render,
     * simpan ke data-attribute hidden agar tidak ada konflik
     * antara kurung kurawal PHP/Blade dengan JS di dalam <script>.
     */
    const INITIAL_ITEMS = JSON.parse(
        document.getElementById('edit-initial-data').dataset.items
    );

    const INIT_CUSTOMER_ID = JSON.parse(
        document.getElementById('edit-initial-data').dataset.customerId
    );

    document.addEventListener('alpine:init', () => {
        Alpine.data('editNota', () => ({
            items:             JSON.parse(JSON.stringify(INITIAL_ITEMS)),
            search:            '',
            customerName:      document.getElementById('edit-initial-data').dataset.customerName,
            customerId:        INIT_CUSTOMER_ID,
            paymentMethod:     document.getElementById('edit-initial-data').dataset.paymentMethod,
            paidAmount:        parseFloat(document.getElementById('edit-initial-data').dataset.paidAmount),
            paidAmountDisplay: document.getElementById('edit-initial-data').dataset.paidAmountDisplay,
            note:              document.getElementById('edit-initial-data').dataset.note,
            processing:        false,
            taxRate:           0.11,

            get subtotal() { return this.items.reduce((s, i) => s + i.price * i.qty, 0); },
            get tax()      { return Math.round(this.subtotal * this.taxRate * 100) / 100; },
            get total()    { return Math.round((this.subtotal + this.tax) * 100) / 100; },

            formatRupiah(n) {
                return new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0));
            },
            formatQty(q) {
                return parseFloat(Number(q).toFixed(3)).toString();
            },
            clean(n) {
                return Math.round((Number(n) + Number.EPSILON) * 1000) / 1000;
            },

            onPaidInput(e) {
                const raw = e.target.value.replace(/\D/g, '');
                if (!raw) { this.paidAmount = 0; this.paidAmountDisplay = ''; return; }
                const num = parseInt(raw, 10);
                this.paidAmount = num;
                this.paidAmountDisplay = new Intl.NumberFormat('id-ID').format(num);
                this.$nextTick(() => {
                    e.target.setSelectionRange(e.target.value.length, e.target.value.length);
                });
            },

            addItem(data) {
                const id    = parseInt(data.id);
                const found = this.items.find(i => i.id === id);
                const step  = data.unitType === 'decimal' ? 0.5 : 1;
                if (found) {
                    found.qty = this.clean(found.qty + step);
                } else {
                    this.items.push({
                        id,
                        name:      data.name,
                        price:     parseFloat(data.price),
                        unit:      data.unit,
                        unit_type: data.unitType,
                        stock:     parseFloat(data.stock),
                        qty:       data.unitType === 'decimal' ? 0.5 : 1,
                    });
                }
            },
            increment(item) {
                const s = item.unit_type === 'decimal' ? 0.5 : 1;
                item.qty = this.clean(item.qty + s);
            },
            decrement(item) {
                const s = item.unit_type === 'decimal' ? 0.5 : 1;
                const n = this.clean(item.qty - s);
                if (n <= 0) { this.removeItem(item.id); return; }
                item.qty = n;
            },
            updateQty(item, v) {
                const q = parseFloat(v);
                if (isNaN(q) || q <= 0) { this.removeItem(item.id); return; }
                item.qty = this.clean(q);
            },
            removeItem(id) {
                this.items = this.items.filter(i => i.id !== id);
            },

            async searchCustomer(q, suggestions, cb) {
                if (!q || q.length < 2) { suggestions.length = 0; return; }
                try {
                    const res  = await fetch(
                        '{{ route("customer.search") }}?q=' + encodeURIComponent(q),
                        { headers: { Accept: 'application/json' } }
                    );
                    const data = await res.json();
                    suggestions.splice(0, suggestions.length, ...data);
                    cb();
                } catch {}
            },

            handleKeydown(e) {
                if (e.key === 'Escape') window.history.back();
            },

            async saveChanges() {
                if (this.processing) return;
                if (!this.items.length) { window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Nota tidak boleh kosong. Tambahkan minimal satu barang.', type: 'error' } })); return; }
                this.processing = true;
                try {
                    const res = await fetch(UPDATE_URL, {
                        method:  'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': CSRF,
                        },
                        body: JSON.stringify({
                            items:          this.items.map(i => ({ id: i.id, qty: i.qty })),
                            customer_name:  this.customerName || null,
                            customer_id:    this.customerId   || null,
                            payment_method: this.paymentMethod,
                            paid_amount:    this.paidAmount,
                            note:           this.note         || null,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) throw new Error(data.message || 'Perubahan belum tersimpan. Coba lagi.');
                    window.location.href = REDIRECT + '?edited=1';
                } catch (err) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { msg: err.message, type: 'error' } }));
                } finally {
                    this.processing = false;
                }
            },
        }));
    });
})();
</script>
@endpush