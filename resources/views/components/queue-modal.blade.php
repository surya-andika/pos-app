{{--
    Jendela lihat dan ubah nota — dipicu dari kartu "Sedang Disiapkan" di dashboard POS.
    Scope Alpine ("queueModal") sengaja dipisah dari posCart supaya tidak
    bentrok dengan state keranjang aktif kasir.
--}}
<div x-data="queueModal()" x-cloak>

    @php
        // Hanya pemilik toko yang boleh mengubah pesanan yang sudah dibayar. Kasir hanya melihat dan mencetak.
        $bolehUbah = (bool) auth()->user()?->isAdmin();

        $queueItemsPayload = $queue->mapWithKeys(function ($t) {
            return [$t->id => [
                'id'             => $t->id,
                'invoice_number' => $t->invoice_number,
                'created_at'     => $t->created_at->translatedFormat('d M Y, H.i'),
                'customer_name'  => $t->customer_name,
                'customer_id'    => $t->customer_id,
                'payment_method' => $t->payment_method,
                'paid_amount'    => (float) $t->paid_amount,
                'note'           => $t->note,
                'items'          => $t->items->map(fn ($i) => [
                    'id'        => $i->product_id,
                    'name'      => $i->product_name,
                    'price'     => (float) $i->price,
                    'unit'      => $i->unit,
                    'unit_type' => $i->product->unit_type ?? 'integer',
                    'qty'       => (float) $i->quantity,
                ])->values(),
            ]];
        });

        $catalogPayload = $products->map(fn ($p) => [
            'id'        => $p->id,
            'name'      => $p->name,
            'price'     => (float) $p->price,
            'unit'      => $p->unit,
            'unit_type' => $p->unit_type,
        ]);
    @endphp

    {{-- FIX: data PHP diletakkan sebagai data-attribute (bukan langsung di <script>)
         supaya kurung kurawal Blade & JS tidak bentrok — pola yang sama dipakai di pos/edit.blade.php --}}
    <div id="queue-modal-data" style="display:none"
         data-queue="{{ $queueItemsPayload->toJson() }}"
         data-products="{{ $catalogPayload->toJson() }}"></div>

    <div x-show="open" x-cloak class="modal-backdrop z-[60]" @keydown.escape.window="close()">
        <div class="modal-panel sm:max-w-3xl flex flex-col" @click.outside="close()" role="dialog" aria-modal="true" aria-labelledby="judulNota">
            <div class="card-header">
                <div>
                    <h3 id="judulNota" class="card-title">{{ $bolehUbah ? 'Ubah pesanan' : 'Rincian pesanan' }} <span x-text="invoiceNumber"></span></h3>
                    <p class="hint" x-text="'Dibuat ' + createdAt"></p>
                </div>
                <button type="button" @click="close()" class="btn btn-ghost btn-icon btn-sm" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            @if ($bolehUbah)
            <div class="card-body grid md:grid-cols-3 gap-5">
                {{-- Barang di nota --}}
                <div class="md:col-span-2 flex flex-col gap-4 min-w-0">
                    <div class="field">
                        <label for="cariTambah" class="label">Tambah barang</label>
                        <input type="search" id="cariTambah" x-model="search" placeholder="Cari nama barang" class="input">
                        <div class="grid grid-cols-2 gap-2 max-h-36 overflow-y-auto">
                            <template x-for="p in filteredCatalog" :key="p.id">
                                <button type="button" @click="addItem(p)" class="text-left rounded-md border border-line px-3 py-2 hover:border-brand">
                                    <span class="block text-sm font-medium truncate" x-text="p.name"></span>
                                    <span class="block text-xs text-subtle" x-text="'Rp' + formatRupiah(p.price) + ' per ' + p.unit"></span>
                                </button>
                            </template>
                            <p x-show="filteredCatalog.length === 0" class="col-span-2 hint py-2">Barang tidak ditemukan.</p>
                        </div>
                    </div>

                    <div class="rounded-md border border-line">
                        <template x-for="item in items" :key="item.id">
                            <div class="flex flex-wrap items-center gap-3 px-3 py-2.5 border-b border-line last:border-b-0">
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
                        <p x-show="items.length === 0" class="hint px-3 py-4 text-center">Nota masih kosong. Tambahkan barang dari pencarian di atas.</p>
                    </div>
                </div>

                {{-- Pelanggan dan pembayaran --}}
                <div class="flex flex-col gap-4 min-w-0">
                    <div class="field relative">
                        <label for="notaPelanggan" class="label">Pelanggan</label>
                        <input type="text" id="notaPelanggan" x-model="customerName" autocomplete="off"
                               @input.debounce.300ms="customerId = null; searchCustomer($event.target.value)"
                               @focus="if (suggestions.length) suggestOpen = true" @blur.debounce.200ms="suggestOpen = false"
                               placeholder="Boleh dikosongkan" class="input">
                        <div x-show="suggestOpen" x-cloak class="absolute z-10 left-0 right-0 top-full mt-1 card shadow-lg overflow-hidden">
                            <template x-for="s in suggestions" :key="s.id">
                                <button type="button" @click="customerName = s.name; customerId = s.id; suggestOpen = false" class="w-full text-left px-3 py-2 hover:bg-surface-2">
                                    <span class="block text-sm font-medium" x-text="s.name"></span>
                                    <span class="block text-xs text-subtle" x-text="s.phone ?? ''"></span>
                                </button>
                            </template>
                        </div>
                        <span x-show="customerId" x-cloak class="hint">Terhubung ke pelanggan terdaftar</span>
                    </div>

                    <div class="field">
                        <label for="notaBayar" class="label">Cara bayar</label>
                        <select id="notaBayar" x-model="paymentMethod" class="input">
                            <option value="cash">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                            <option value="debit">Kartu debit</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="notaDibayar" class="label">Jumlah dibayar</label>
                        <input type="text" id="notaDibayar" x-model="paidAmountDisplay" @input="onPaidInput($event)" @focus="$event.target.select()" inputmode="numeric" class="input money">
                    </div>

                    <div x-show="paidAmount < total" x-cloak class="alert alert-info">
                        <span>Kekurangan <b x-text="'Rp' + formatRupiah(total - paidAmount)"></b> dicatat sebagai piutang. Nama pelanggan wajib diisi.</span>
                    </div>

                    <dl class="rounded-md border border-line bg-surface-2 px-3 py-2 text-sm flex flex-col gap-1">
                        <div class="flex justify-between text-muted"><dt>Subtotal</dt><dd class="money" x-text="'Rp' + formatRupiah(subtotal)"></dd></div>
                        <div class="flex justify-between text-muted"><dt>PPN 11%</dt><dd class="money" x-text="'Rp' + formatRupiah(tax)"></dd></div>
                        <div class="flex justify-between font-semibold pt-1 border-t border-line"><dt>Total</dt><dd class="money" x-text="'Rp' + formatRupiah(total)"></dd></div>
                    </dl>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-t border-line">
                <button type="button" @click="printReceipt()" class="btn btn-secondary">Cetak struk</button>
                <div class="flex-1"></div>
                <button type="button" @click="close()" class="btn btn-secondary">Batal</button>
                <button type="button" @click="save()" :disabled="processing || items.length === 0" class="btn btn-primary">
                    <span x-text="processing ? 'Menyimpan...' : 'Simpan perubahan'"></span>
                </button>
            </div>
            @else
            <div class="card-body grid md:grid-cols-3 gap-5">
                <div class="md:col-span-2 min-w-0">
                    <div class="rounded-md border border-line">
                        <template x-for="item in items" :key="item.id">
                            <div class="flex items-center justify-between gap-3 px-3 py-2.5 border-b border-line last:border-b-0">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium truncate" x-text="item.name"></div>
                                    <div class="text-xs text-subtle" x-text="formatQty(item.qty).replace('.', ',') + ' ' + item.unit + ' x Rp' + formatRupiah(item.price)"></div>
                                </div>
                                <div class="text-sm font-semibold money" x-text="'Rp' + formatRupiah(item.price * item.qty)"></div>
                            </div>
                        </template>
                    </div>
                    <div class="alert alert-info mt-4">
                        <span>Pesanan yang sudah dibayar hanya bisa diubah oleh pemilik toko. Kalau ada yang salah, sampaikan ke pemilik.</span>
                    </div>
                </div>
                <div class="flex flex-col gap-4 min-w-0">
                    <dl class="text-sm flex flex-col gap-2">
                        <div><dt class="label">Pelanggan</dt><dd x-text="customerName || 'Tidak dicatat'"></dd></div>
                        <div><dt class="label">Cara bayar</dt><dd x-text="{{ \Illuminate\Support\Js::from(\App\Models\Transaction::PAYMENT_LABELS) }}[paymentMethod] || paymentMethod"></dd></div>
                        <div><dt class="label">Dibayar</dt><dd class="money" x-text="'Rp' + formatRupiah(paidAmount)"></dd></div>
                    </dl>

                    <dl class="rounded-md border border-line bg-surface-2 px-3 py-2 text-sm flex flex-col gap-1">
                        <div class="flex justify-between text-muted"><dt>Subtotal</dt><dd class="money" x-text="'Rp' + formatRupiah(subtotal)"></dd></div>
                        <div class="flex justify-between text-muted"><dt>PPN 11%</dt><dd class="money" x-text="'Rp' + formatRupiah(tax)"></dd></div>
                        <div class="flex justify-between font-semibold pt-1 border-t border-line"><dt>Total</dt><dd class="money" x-text="'Rp' + formatRupiah(total)"></dd></div>
                    </dl>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 px-5 py-4 border-t border-line">
                <button type="button" @click="close()" class="btn btn-secondary">Tutup</button>
                <button type="button" @click="printReceipt()" class="btn btn-primary">Cetak struk</button>
            </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    const CSRF   = document.querySelector('meta[name="csrf-token"]').content;
    const dataEl = document.getElementById('queue-modal-data');
    const QUEUE_DATA = JSON.parse(dataEl.dataset.queue);
    const CATALOG    = JSON.parse(dataEl.dataset.products);

    Alpine.data('queueModal', () => ({
        open: false, processing: false,
        transactionId: null, invoiceNumber: '', createdAt: '',
        items: [], search: '',
        customerName: '', customerId: null,
        suggestions: [], suggestOpen: false,
        paymentMethod: 'cash', paidAmount: 0, paidAmountDisplay: '',
        note: '', taxRate: 0.11,

        init() {
            // Dipicu dari kartu antrean di pos/index.blade.php — scope Alpine terpisah
            // jadi dihubungkan lewat custom event global, sama seperti pola toast di layouts/app.blade.php.
            window.addEventListener('open-queue-modal', (e) => this.openFor(e.detail.id));
        },

        get filteredCatalog() {
            const q = this.search.trim().toLowerCase();
            const list = q ? CATALOG.filter(p => p.name.toLowerCase().includes(q)) : CATALOG;
            return list.slice(0, 12);
        },
        get subtotal() { return this.items.reduce((s, i) => s + i.price * i.qty, 0); },
        get tax()      { return Math.round(this.subtotal * this.taxRate * 100) / 100; },
        get total()    { return Math.round((this.subtotal + this.tax) * 100) / 100; },

        formatRupiah(n) { return new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0)); },
        formatQty(q)    { return parseFloat(Number(q).toFixed(3)).toString(); },
        clean(n)        { return Math.round((Number(n) + Number.EPSILON) * 1000) / 1000; },

        openFor(id) {
            const data = QUEUE_DATA[id];
            if (!data) return;
            this.transactionId     = data.id;
            this.invoiceNumber     = data.invoice_number;
            this.createdAt         = data.created_at;
            this.items             = JSON.parse(JSON.stringify(data.items));
            this.customerName      = data.customer_name || '';
            this.customerId        = data.customer_id;
            this.paymentMethod     = data.payment_method;
            this.paidAmount        = data.paid_amount;
            this.paidAmountDisplay = new Intl.NumberFormat('id-ID').format(data.paid_amount);
            this.note               = data.note || '';
            this.search             = '';
            this.suggestions        = [];
            this.suggestOpen        = false;
            this.open = true;
        },
        close() { this.open = false; },

        onPaidInput(e) {
            const raw = e.target.value.replace(/\D/g, '');
            this.paidAmount = raw ? parseInt(raw, 10) : 0;
            this.paidAmountDisplay = this.paidAmount ? new Intl.NumberFormat('id-ID').format(this.paidAmount) : '';
        },

        addItem(p) {
            const found = this.items.find(i => i.id === p.id);
            const step = p.unit_type === 'decimal' ? 0.5 : 1;
            if (found) {
                found.qty = this.clean(found.qty + step);
            } else {
                this.items.push({ id: p.id, name: p.name, price: p.price, unit: p.unit, unit_type: p.unit_type, qty: step });
            }
        },
        increment(item) { const s = item.unit_type === 'decimal' ? 0.5 : 1; item.qty = this.clean(item.qty + s); },
        decrement(item) { const s = item.unit_type === 'decimal' ? 0.5 : 1; const n = this.clean(item.qty - s); if (n <= 0) { this.removeItem(item.id); return; } item.qty = n; },
        updateQty(item, v) { const q = parseFloat(v); if (isNaN(q) || q <= 0) { this.removeItem(item.id); return; } item.qty = this.clean(q); },
        removeItem(id) { this.items = this.items.filter(i => i.id !== id); },

        async searchCustomer(q) {
            if (!q || q.length < 2) { this.suggestions = []; this.suggestOpen = false; return; }
            try {
                const res = await fetch('{{ route('customer.search') }}?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                this.suggestions = await res.json();
                this.suggestOpen = this.suggestions.length > 0;
            } catch { this.suggestOpen = false; }
        },

        printReceipt() {
            if (this.transactionId) window.open(`/pos/transactions/${this.transactionId}/print`, '_blank');
        },

        async save() {
            if (this.processing || !this.transactionId) return;
            if (!this.items.length) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Nota tidak boleh kosong. Tambahkan minimal satu barang.', type: 'error' } }));
                return;
            }
            if (this.paidAmount < this.total && !this.customerName.trim()) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Uang kurang dari total. Isi nama pelanggan supaya sisanya dicatat sebagai piutang.', type: 'error' } }));
                return;
            }
            this.processing = true;
            try {
                const res = await fetch(`/pos/transactions/${this.transactionId}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        items:          this.items.map(i => ({ id: i.id, qty: i.qty })),
                        customer_name:  this.customerName || null,
                        customer_id:    this.customerId   || null,
                        payment_method: this.paymentMethod,
                        paid_amount:    this.paidAmount,
                        note:           this.note || null,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Perubahan belum tersimpan. Coba lagi.');
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Perubahan nota tersimpan', type: 'success' } }));
                window.location.reload();
            } catch (err) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: err.message, type: 'error' } }));
            } finally {
                this.processing = false;
            }
        },
    }));
});
</script>
@endpush
