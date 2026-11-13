{{--
    Modal Lihat / Edit Nota — dipicu dari kartu "Sedang Disiapkan" di dashboard POS.
    Scope Alpine ("queueModal") sengaja dipisah dari posCart supaya tidak
    bentrok dengan state keranjang aktif kasir.
--}}
<div x-data="queueModal()" x-cloak>

    @php
        $queueItemsPayload = $queue->mapWithKeys(function ($t) {
            return [$t->id => [
                'id'             => $t->id,
                'invoice_number' => $t->invoice_number,
                'created_at'     => $t->created_at->format('d M Y, H:i'),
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

    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 dark:bg-black/60 backdrop-blur-sm p-4" @keydown.escape.window="close()">
        <div class="bg-white dark:bg-slate-800 w-full max-w-3xl max-h-[90vh] rounded-[28px] shadow-2xl border dark:border-slate-700 flex flex-col overflow-hidden" @click.outside="close()" x-transition.scale.origin.center>

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-700 shrink-0">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="invoiceNumber"></h3>
                    <p class="text-xs font-semibold text-slate-400" x-text="createdAt"></p>
                </div>
                <button type="button" @click="close()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto hide-scrollbar p-6 grid grid-cols-3 gap-5">

                {{-- Kolom kiri: tambah produk + daftar item --}}
                <div class="col-span-2 flex flex-col gap-4 min-h-0">
                    <div class="bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-700 rounded-2xl p-3">
                        <input type="text" x-model="search" placeholder="Cari produk untuk ditambahkan..."
                               class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold dark:text-white focus:outline-none focus:border-indigo-500">
                        <div class="grid grid-cols-2 gap-2 max-h-32 overflow-y-auto mt-2 hide-scrollbar">
                            <template x-for="p in filteredCatalog" :key="p.id">
                                <button type="button" @click="addItem(p)"
                                        class="text-left p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-all">
                                    <p class="font-bold text-[11px] text-slate-800 dark:text-white truncate" x-text="p.name"></p>
                                    <p class="text-[10px] text-slate-400 font-semibold" x-text="formatRupiah(p.price) + ' / ' + p.unit"></p>
                                </button>
                            </template>
                            <template x-if="filteredCatalog.length === 0">
                                <p class="col-span-2 text-center text-[11px] text-slate-400 font-semibold py-2">Produk tidak ditemukan.</p>
                            </template>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto hide-scrollbar">
                        <template x-for="item in items" :key="item.id">
                            <div class="flex items-center gap-3 py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-800 dark:text-white truncate" x-text="item.name"></p>
                                    <p class="text-xs text-slate-400 font-semibold" x-text="'Rp ' + formatRupiah(item.price) + ' / ' + item.unit"></p>
                                </div>
                                <div class="flex items-center bg-slate-50 dark:bg-slate-900 rounded-lg p-0.5 border border-slate-200 dark:border-slate-600">
                                    <button type="button" @click="decrement(item)" class="w-7 h-7 rounded flex items-center justify-center text-slate-500 font-bold hover:text-red-500 hover:bg-slate-100 dark:hover:bg-slate-700">-</button>
                                    <input type="text" :value="formatQty(item.qty)" @change="updateQty(item, $event.target.value)"
                                           class="w-12 bg-transparent text-center text-sm font-bold text-slate-800 dark:text-white focus:outline-none">
                                    <button type="button" @click="increment(item)" class="w-7 h-7 rounded flex items-center justify-center text-slate-500 font-bold hover:text-indigo-500 hover:bg-slate-100 dark:hover:bg-slate-700">+</button>
                                </div>
                                <p class="text-sm font-black text-indigo-500 w-24 text-right" x-text="'Rp ' + formatRupiah(item.price * item.qty)"></p>
                                <button type="button" @click="removeItem(item.id)" class="text-slate-300 hover:text-red-500 transition-colors">✕</button>
                            </div>
                        </template>
                        <template x-if="items.length === 0">
                            <p class="text-center text-sm text-slate-400 font-semibold py-4">Nota kosong — tambahkan produk dari katalog di atas.</p>
                        </template>
                    </div>
                </div>

                {{-- Kolom kanan: pelanggan, pembayaran, ringkasan --}}
                <div class="flex flex-col gap-4">
                    <div class="relative">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 block">Pelanggan</label>
                        <input type="text" x-model="customerName"
                               @input.debounce.300ms="customerId = null; searchCustomer($event.target.value)"
                               @focus="if (suggestions.length) suggestOpen = true"
                               @blur.debounce.200ms="suggestOpen = false"
                               placeholder="Nama pelanggan (opsional)"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold dark:text-white focus:outline-none focus:border-indigo-500">
                        <div x-show="suggestOpen" x-cloak class="absolute z-10 left-0 right-0 mt-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg overflow-hidden">
                            <template x-for="s in suggestions" :key="s.id">
                                <div @click="customerName = s.name; customerId = s.id; suggestOpen = false"
                                     class="px-3 py-2 hover:bg-indigo-50 dark:hover:bg-slate-700 cursor-pointer">
                                    <p class="text-xs font-bold text-slate-800 dark:text-white" x-text="s.name"></p>
                                    <p class="text-[10px] text-slate-400" x-text="s.phone ?? ''"></p>
                                </div>
                            </template>
                        </div>
                        <p x-show="customerId" x-cloak class="text-[10px] text-indigo-500 font-bold mt-1">✓ Terikat ke akun pelanggan terdaftar</p>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 block">Metode Bayar</label>
                        <select x-model="paymentMethod" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold dark:text-white focus:outline-none focus:border-indigo-500">
                            <option value="cash">Cash</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                            <option value="debit">Debit</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 block">Jumlah Dibayar</label>
                        <input type="text" x-model="paidAmountDisplay" @input="onPaidInput($event)" @focus="$event.target.select()" inputmode="numeric"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-bold dark:text-white focus:outline-none focus:border-indigo-500">
                    </div>

                    <div x-show="paidAmount < total" x-cloak class="px-3 py-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/50 rounded-xl text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                        ⚠️ Kurang bayar <span x-text="'Rp ' + formatRupiah(total - paidAmount)"></span> akan dicatat sebagai utang. Nama pelanggan terdaftar wajib diisi.
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-900/50 rounded-2xl p-3 border border-slate-100 dark:border-slate-700 text-xs">
                        <div class="flex justify-between mb-1"><span class="text-slate-400 font-semibold">Subtotal</span><span class="font-bold text-slate-800 dark:text-white" x-text="'Rp ' + formatRupiah(subtotal)"></span></div>
                        <div class="flex justify-between mb-1"><span class="text-slate-400 font-semibold">PPN 11%</span><span class="font-bold text-slate-800 dark:text-white" x-text="'Rp ' + formatRupiah(tax)"></span></div>
                        <div class="flex justify-between pt-1 border-t border-slate-200 dark:border-slate-700"><span class="font-bold text-slate-700 dark:text-white">Total</span><span class="font-black text-indigo-500" x-text="'Rp ' + formatRupiah(total)"></span></div>
                    </div>
                </div>
            </div>

            {{-- Footer aksi --}}
            <div class="flex items-center gap-3 px-6 py-4 border-t border-slate-100 dark:border-slate-700 shrink-0">
                <button type="button" @click="printReceipt()"
                        class="px-4 py-3 rounded-xl font-bold text-sm text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">Cetak Struk</button>
                <div class="flex-1"></div>
                <button type="button" @click="close()"
                        class="px-5 py-3 rounded-xl font-bold text-sm text-slate-500 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">Batal</button>
                <button type="button" @click="save()" :disabled="processing || items.length === 0"
                        class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-slate-900 dark:bg-indigo-500 hover:bg-indigo-600 transition-colors disabled:opacity-50 flex items-center gap-2">
                    <svg x-show="processing" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4l3-3-3-3v2a8 8 0 100 16v-2"></path></svg>
                    <span x-text="processing ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
            </div>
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
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Nota tidak boleh kosong!', type: 'error' } }));
                return;
            }
            if (this.paidAmount < this.total && !this.customerName.trim()) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Isi nama pelanggan jika pembayaran kurang!', type: 'error' } }));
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
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan.');
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Nota berhasil diperbarui.', type: 'success' } }));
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
