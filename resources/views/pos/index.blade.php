@extends('layouts.app')

@section('title', 'Kasir')
<?php $activeMenu = 'pos'; ?>

@section('content')
@php
    $labelBayar = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'debit' => 'Kartu debit'];
@endphp
<div x-data="posCart" @keydown.window="handleKeydown" class="lg:h-screen flex min-w-0">

    {{-- ===================== DAFTAR BARANG ===================== --}}
    <section class="flex-1 min-w-0 flex flex-col lg:h-screen">
        <div class="px-4 sm:px-6 pt-5 pb-3 flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[28px] font-bold leading-tight tracking-tight">{{ config('toko.nama') }}.</h1>
                    <p class="text-xs font-bold text-subtle mt-1" x-text="currentTime"></p>
                </div>
                <form action="{{ route('pos.index') }}" method="GET" class="w-full sm:w-96" role="search">
                    @if (request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                    <label for="searchInput" class="sr-only">Cari barang</label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-4 top-3.5 text-subtle" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M21 21l-5-5m2-6a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
                        <input type="search" id="searchInput" name="q" value="{{ request('q') }}" placeholder="Cari barang atau pindai kode (tekan /)" class="input pl-10 h-11 rounded-full">
                    </div>
                </form>
            </div>
            <nav class="flex gap-2 overflow-x-auto -mx-1 px-1 pb-1" aria-label="Kategori">
                @foreach ($categories as $cat)
                    @php $aktif = request('category') == $cat['value']; @endphp
                    <a href="{{ route('pos.index', array_filter(['category' => $cat['value'], 'q' => request('q')])) }}"
                       class="pill {{ $aktif ? 'pill-active' : '' }}" @if ($aktif) aria-current="page" @endif><x-ikon-kategori :kategori="$cat['value']" :semua="! $cat['value']" class="w-4 h-4" />{{ $cat['label'] }}</a>
                @endforeach
            </nav>
        </div>

        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-5 pb-28 lg:pb-6 flex flex-col gap-5">
            {{-- Pesanan yang sudah dibayar, barangnya sedang disiapkan --}}
            @if ($queue->count())
            <div class="card">
                <div class="card-header py-3">
                    <h2 class="card-title flex items-center gap-2"><span class="badge badge-warning"><span class="badge-dot"></span>{{ $queue->count() }}</span> Pesanan sedang disiapkan</h2>
                    <span class="hint">Sudah dibayar, barang belum diserahkan ke pembeli</span>
                </div>
                <div class="flex gap-3 overflow-x-auto p-4">
                    @foreach ($queue as $q)
                    <div class="queue-card shrink-0 w-56 rounded-md border border-line p-3 flex flex-col gap-2">
                        <div class="flex justify-between items-baseline gap-2">
                            <span class="text-xs font-semibold text-muted">{{ $q->invoice_number }}</span>
                            <span class="text-xs text-subtle">{{ $q->created_at->format('H.i') }}</span>
                        </div>
                        <div class="font-medium truncate">{{ $q->customer_name ?? 'Tanpa nama' }}</div>
                        <div class="text-xs text-muted">{{ $q->items->count() }} barang · Rp{{ number_format($q->total, 0, ',', '.') }}</div>
                        <div class="flex gap-2">
                            <button type="button" @click="$dispatch('open-queue-modal', { id: {{ $q->id }} })" class="btn btn-secondary btn-sm flex-1">Lihat</button>
                            <button type="button" onclick="completeQueue({{ $q->id }}, '{{ $q->invoice_number }}', this)" class="btn btn-primary btn-sm flex-1">Sudah diserahkan</button>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-base font-semibold">{{ request('category') ?: 'Barang tersedia' }}</h2>
                <span class="hint">{{ $products->count() }} barang{{ request('q') ? ' untuk "'.request('q').'"' : '' }}</span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
                @forelse ($products as $product)
                    @php
                        $habis = $product->stock <= 0;
                        $menipis = ! $habis && $product->stock <= $product->min_stock;
                        $stokTampil = rtrim(rtrim(number_format($product->stock, 2, ',', '.'), '0'), ',');
                    @endphp
                    <button type="button"
                            data-id="{{ $product->id }}" data-sku="{{ $product->sku ?? $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->price }}" data-unit="{{ $product->unit }}" data-unit-type="{{ $product->unit_type }}" data-stock="{{ $product->stock }}"
                            @click="addItem($event.currentTarget.dataset)" @disabled($habis)
                            class="group card text-left p-3 flex flex-col gap-2 hover:border-brand hover:shadow-md transition-all disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:border-line"
                            aria-label="Tambah {{ $product->name }} ke keranjang">
                        <div class="relative w-full h-28 rounded-md bg-surface-2 grid place-items-center overflow-hidden">
                            @if ($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="" class="w-full h-full object-cover">
                            @else
                                <x-ikon-kategori :kategori="$product->category" class="w-10 h-10 text-subtle" />
                            @endif
                            @if ($habis)
                                <span class="badge badge-danger absolute top-2 right-2">Habis</span>
                            @elseif ($menipis)
                                <span class="badge badge-warning absolute top-2 right-2">Sisa {{ $stokTampil }}</span>
                            @endif
                        </div>
                        <div class="flex-1 flex flex-col gap-1 min-w-0">
                            <span class="font-medium leading-snug line-clamp-2">{{ $product->name }}</span>
                            <span class="text-xs text-subtle">{{ $product->category ?: 'Tanpa kategori' }}</span>
                        </div>
                        <div class="flex items-end justify-between gap-2 pt-2 border-t border-line">
                            <div class="min-w-0">
                                <div class="text-xs text-subtle">per {{ $product->unit }} · stok {{ $stokTampil }}</div>
                                <div class="text-base font-bold money">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
                            </div>
                            <span class="w-9 h-9 shrink-0 rounded-md bg-surface-2 text-muted grid place-items-center group-enabled:group-hover:bg-brand group-enabled:group-hover:text-on-brand transition-colors" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                            </span>
                        </div>
                    </button>
                @empty
                    <div class="col-span-full card empty">
                        <p class="font-medium text-ink">Barang tidak ditemukan</p>
                        <p class="text-sm">Coba kata lain, atau pilih kategori "Semua".</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ===================== KERANJANG ===================== --}}
    <div x-show="cartOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-overlay lg:hidden" @click="cartOpen = false"></div>
    <x-cart />

    {{-- Bilah bawah di HP --}}
    <div class="lg:hidden fixed inset-x-0 bottom-0 z-30 bg-surface border-t border-line px-4 py-3 flex items-center gap-3"
         style="padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px))">
        <div class="flex-1 min-w-0">
            <div class="text-xs text-subtle"><span x-text="items.length"></span> barang di keranjang</div>
            <div class="font-semibold money" x-text="'Rp' + formatRupiah(total)"></div>
        </div>
        <button type="button" class="btn btn-secondary" @click="cartOpen = true">Lihat keranjang</button>
    </div>

    {{-- Jendela lihat/ubah pesanan yang sedang disiapkan --}}
    <x-queue-modal :queue="$queue" :products="$allProducts" />

    {{-- ===================== PEMBAYARAN ===================== --}}
    <div x-show="showModal" x-cloak class="modal-backdrop" @keydown.escape.window="showModal = false">
        <div class="modal-panel" @click.outside="showModal = false" role="dialog" aria-modal="true" aria-labelledby="judulBayar">
            <template x-if="!result">
                <div>
                    <div class="card-header">
                        <h3 id="judulBayar" class="card-title">Pembayaran</h3>
                        <button type="button" class="btn btn-ghost btn-icon btn-sm" @click="showModal = false" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>
                    <div class="card-body flex flex-col gap-4">
                        <div class="flex items-baseline justify-between rounded-md bg-surface-2 border border-line px-4 py-3">
                            <span class="text-sm text-muted">Total yang harus dibayar</span>
                            <span class="text-xl font-semibold money" x-text="'Rp' + formatRupiah(total)"></span>
                        </div>

                        <div class="field">
                            <span class="label">Cara bayar</span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach ($labelBayar as $kode => $nama)
                                    <button type="button" @click="paymentMethod = '{{ $kode }}'" class="btn btn-sm"
                                            :class="paymentMethod === '{{ $kode }}' ? 'btn-primary' : 'btn-secondary'">{{ $nama }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="field">
                            <label for="uangDiterima" class="label">Uang diterima</label>
                            <input type="text" id="uangDiterima" x-model="formattedPaidAmount" @input="updatePaidAmount($event.target.value)" @focus="$event.target.select()"
                                   inputmode="numeric" placeholder="0" class="input h-12 text-lg font-semibold money">
                            <div class="grid grid-cols-4 gap-2">
                                <button type="button" @click="setPaidAmount(Math.round(total))" class="btn btn-secondary btn-sm">Uang pas</button>
                                <button type="button" @click="setPaidAmount(50000)" class="btn btn-secondary btn-sm">Rp50.000</button>
                                <button type="button" @click="setPaidAmount(100000)" class="btn btn-secondary btn-sm">Rp100.000</button>
                                <button type="button" @click="setPaidAmount(200000)" class="btn btn-secondary btn-sm">Rp200.000</button>
                            </div>
                        </div>

                        <div class="flex items-baseline justify-between text-sm font-semibold" :class="paidAmount >= total ? 'text-success' : 'text-danger'">
                            <span x-text="paidAmount >= total ? 'Kembalian' : 'Kurang'"></span>
                            <span class="money" x-text="'Rp' + formatRupiah(Math.abs(paidAmount - total))"></span>
                        </div>

                        <div x-show="paidAmount < total" x-cloak class="alert alert-info">
                            <span>Kekurangan <b x-text="'Rp' + formatRupiah(total - paidAmount)"></b> akan dicatat sebagai piutang pelanggan. Isi nama dan nomor HP pelanggan.</span>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div class="field">
                                <label for="bayarNama" class="label">Nama pelanggan <span x-show="paidAmount < total" x-cloak class="text-danger">(wajib)</span></label>
                                <input type="text" id="bayarNama" x-model="customerName" @input="customerId = null" placeholder="Boleh dikosongkan" class="input"
                                       :class="paidAmount < total && !customerName.trim() ? 'input-error' : ''">
                            </div>
                            <div class="field">
                                <label for="bayarHp" class="label">Nomor HP <span x-show="paidAmount < total" x-cloak class="text-danger">(wajib)</span></label>
                                <input type="tel" id="bayarHp" x-model="customerPhone" @input="customerId = null" placeholder="08..." class="input"
                                       :class="paidAmount < total && !customerPhone.trim() ? 'input-error' : ''">
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-3 px-5 py-4 border-t border-line">
                        <button type="button" @click="showModal = false" class="btn btn-secondary">Batal</button>
                        <button type="button" @click="checkout()" class="btn btn-primary flex-1"
                                :disabled="processing || (paidAmount < total && (!customerName.trim() || !customerPhone.trim()))">
                            <span x-text="processing ? 'Menyimpan...' : (paidAmount < total ? 'Simpan, sisanya jadi piutang' : 'Simpan transaksi')"></span>
                        </button>
                    </div>
                </div>
            </template>

            <template x-if="result">
                <div class="card-body flex flex-col items-center gap-3 text-center py-8">
                    <span class="badge" :class="result.has_debt ? 'badge-warning' : 'badge-success'" x-text="result.has_debt ? 'Tersimpan, ada piutang' : 'Tersimpan'"></span>
                    <h3 class="text-lg font-semibold">Transaksi <span x-text="result.invoice_number"></span></h3>
                    <p x-show="result.has_debt" class="text-sm text-muted">Piutang pelanggan: <b class="money" x-text="'Rp' + formatRupiah(result.debt_amount)"></b></p>
                    <div class="flex gap-3 w-full mt-3">
                        <button type="button" @click="printReceipt()" class="btn btn-secondary flex-1">Cetak struk</button>
                        <button type="button" @click="closeModal()" class="btn btn-primary flex-1">Transaksi baru</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const COMPLETE_URL = '{{ url("/pos/queue") }}';
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

async function completeQueue(id, invoice, btn) {
    btn.disabled = true; btn.textContent = 'Menyimpan...';
    try {
        const res = await fetch(`${COMPLETE_URL}/${id}/complete`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        });
        const data = await res.json();
        if (data.success) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { msg: data.message, type: 'success' } }));
            btn.closest('.queue-card').remove();
        } else { btn.disabled = false; btn.textContent = 'Sudah diserahkan'; }
    } catch { btn.disabled = false; btn.textContent = 'Sudah diserahkan'; }
}

document.addEventListener('alpine:init', () => {
    Alpine.data('posCart', () => ({
        carts: [{
            id: 1,
            name: 'Antrean 1',
            items: [],
            customerId: null,
            customerName: '',
            customerPhone: '',
            customerDebt: 0,
        }],
        activeCartIndex: 0,
        editingCartIndex: null,
        editingName: '',

        taxRate: 0.11,
        showModal: false, processing: false, result: null, cartOpen: false,
        paymentMethod: 'cash',

        // Pelanggan & Pembayaran
        customerName: '',
        customerPhone: '',
        customerId: null,
        paidAmount: 0,
        formattedPaidAmount: '',

        barcodeBuffer: '', barcodeTimer: null,
        currentTime: '',

        init() {
            this.updateTime();
            setInterval(() => this.updateTime(), 1000);
        },
        updateTime() {
            const now = new Date();
            this.currentTime = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) + ', ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        // FIX: Format titik ribuan otomatis
        updatePaidAmount(val) {
            const raw = val.toString().replace(/\D/g, '');
            this.paidAmount = parseInt(raw) || 0;
            this.formattedPaidAmount = this.paidAmount ? new Intl.NumberFormat('id-ID').format(this.paidAmount) : '';
        },
        setPaidAmount(amount) {
            this.paidAmount = amount;
            this.formattedPaidAmount = new Intl.NumberFormat('id-ID').format(this.paidAmount);
        },

        get activeCart() { return this.carts[this.activeCartIndex]; },
        get items()      { return this.activeCart ? this.activeCart.items : []; },
        set items(val)   { if (this.activeCart) this.activeCart.items = val; },

        clean(n)          { return Math.round((Number(n) + Number.EPSILON) * 1000) / 1000; },
        get subtotal()    { return this.items.reduce((s, i) => s + i.price * i.qty, 0); },
        get tax()         { return this.subtotal * this.taxRate; },
        get total()       { return this.subtotal + this.tax; },
        formatRupiah(n)   { return new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0)); },
        formatQty(q)      { return parseFloat(Number(q).toFixed(3)).toString(); },

        beep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator(); const gain = ctx.createGain();
                osc.connect(gain); gain.connect(ctx.destination);
                osc.type = 'sine'; osc.frequency.value = 800;
                gain.gain.setValueAtTime(0.05, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.1);
                osc.start(); osc.stop(ctx.currentTime + 0.1);
            } catch(e) {}
        },

        newCart() {
            const nextId = this.carts.length ? Math.max(...this.carts.map(c => c.id)) + 1 : 1;
            this.carts.push({
                id: nextId,
                name: 'Antrean ' + nextId,
                items: [],
                customerId: null,
                customerName: '',
                customerPhone: '',
                customerDebt: 0,
            });
            this.activeCartIndex = this.carts.length - 1;
            window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Antrean baru dibuka', type: 'info' } }));
        },
        closeCart(idx) {
            this.carts.splice(idx, 1);
            if (this.carts.length === 0) this.newCart();
            if (this.activeCartIndex >= this.carts.length) this.activeCartIndex = this.carts.length - 1;
        },
        startRename(index) {
            this.editingCartIndex = index;
            this.editingName = this.carts[index]?.name || '';
            this.$nextTick(() => this.$refs.renameInput?.focus());
        },
        commitRename() {
            if (this.editingCartIndex === null) return;

            const name = this.editingName.trim();
            if (name) this.carts[this.editingCartIndex].name = name;

            this.editingCartIndex = null;
            this.editingName = '';
        },

        addItem(data) {
            this.beep();
            const id = parseInt(data.id); const stock = parseFloat(data.stock);
            const isDecimal = data.unitType === 'decimal'; const stepAdd = isDecimal ? 0.5 : 1;
            const found = this.items.find(i => i.id === id);
            if (found) {
                const next = this.clean(found.qty + stepAdd);
                found.qty = next > stock ? stock : next;
            } else {
                this.items.push({ id, name: data.name, price: parseFloat(data.price), unit: data.unit, unit_type: data.unitType, stock, qty: isDecimal ? 0.5 : 1 });
            }
            window.dispatchEvent(new CustomEvent('toast', { detail: { msg: `${data.name} ditambahkan`, type: 'success' } }));
        },
        increment(item) { this.beep(); const step = item.unit_type === 'decimal' ? 0.5 : 1; item.qty = this.clean(item.qty + step) > item.stock ? item.stock : this.clean(item.qty + step); },
        decrement(item) { const step = item.unit_type === 'decimal' ? 0.5 : 1; const next = this.clean(item.qty - step); if (next <= 0) { this.removeItem(item.id); return; } item.qty = next; },
        updateQty(item, value) {
            let q = parseFloat(value); if (isNaN(q) || q < 0) q = 0;
            if (q > item.stock) { q = item.stock; window.dispatchEvent(new CustomEvent('toast', { detail: { msg: `Stok tinggal ${item.stock} ${item.unit}`, type: 'error' } })); }
            item.qty = this.clean(q); if (item.qty === 0) this.removeItem(item.id);
        },
        openNumpad(item) {
            const value = window.prompt(`Jumlah ${item.name} (maks. ${item.stock} ${item.unit})`, this.formatQty(item.qty));
            if (value !== null) this.updateQty(item, value.replace(',', '.'));
        },
        removeItem(id) { this.items = this.items.filter(i => i.id !== id); },
        clearCart()    { this.items = []; },

        // FIX: sebelumnya dipanggil dari cart.blade.php tapi belum pernah didefinisikan,
        // jadi autocomplete pelanggan di panel keranjang diam-diam tidak pernah bekerja.
        async searchCustomer(q, suggestions, cb) {
            if (!q || q.length < 2) { suggestions.length = 0; return; }
            try {
                const res  = await fetch('{{ route('customer.search') }}?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                const data = await res.json();
                suggestions.splice(0, suggestions.length, ...data);
                cb();
            } catch {}
        },
        selectCustomer(s) {
            this.activeCart.customerName = s.name;
            this.activeCart.customerPhone = s.phone || '';
            this.activeCart.customerId   = s.id;
            this.activeCart.customerDebt = s.total_debt || 0;
        },

        openCheckout() {
            if (this.items.length === 0) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Keranjang masih kosong. Pilih barang dulu.', type: 'error' } }));
                return;
            }
            this.result = null;
            this.customerId = this.activeCart.customerId || null;
            this.customerName = this.activeCart.customerName || '';
            this.customerPhone = this.activeCart.customerPhone || '';
            this.setPaidAmount(Math.round(this.total));
            this.cartOpen = false;
            this.showModal = true;
        },

        handleKeydown(e) {
            if (e.key === 'Escape') { this.showModal = false; this.cartOpen = false; return; }
            if (e.key === 'F2') { e.preventDefault(); this.openCheckout(); return; }
            if (e.key === '/' && e.target.tagName !== 'INPUT') { e.preventDefault(); document.getElementById('searchInput').focus(); return; }
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            if (e.key.length === 1) { this.barcodeBuffer += e.key; }
            else if (e.key === 'Enter' && this.barcodeBuffer.length > 2) {
                const btn = document.querySelector(`button[data-sku="${this.barcodeBuffer}"]`);
                if (btn) btn.click(); else window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Barang dengan kode itu tidak ditemukan', type: 'error' } }));
                this.barcodeBuffer = '';
            }
            clearTimeout(this.barcodeTimer); this.barcodeTimer = setTimeout(() => { this.barcodeBuffer = ''; }, 50);
        },

        async checkout() {
            if (this.processing) return;
            // Kurang bayar boleh asal nama & no. HP pelanggan sudah diisi (identitas penjamin utang)
            if (this.paidAmount < this.total && (!this.customerName.trim() || !this.customerPhone.trim())) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'Uang kurang dari total. Isi nama dan nomor HP pelanggan supaya sisanya dicatat sebagai piutang.', type: 'error' } }));
                return;
            }
            this.processing = true;
            try {
                const res = await fetch('{{ route('pos.checkout') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        payment_method:  this.paymentMethod,
                        paid_amount:     this.paidAmount,
                        customer_id:     this.customerId,
                        customer_name:   this.customerName || null,
                        customer_phone:  this.customerPhone || null,
                        items: this.items.map(i => ({ id: i.id, qty: i.qty }))
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Transaksi belum tersimpan. Coba lagi.');
                this.result = data;
            } catch (err) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: err.message, type: 'error' } }));
            } finally { this.processing = false; }
        },

        // FIX: Cetak buka tab baru ke halaman struk khusus
        printReceipt() {
            if (this.result?.transaction?.id) {
                window.open(`/pos/transactions/${this.result.transaction.id}/print`, '_blank');
            }
        },

        closeModal() {
            this.showModal = false;
            this.result = null;
            this.clearCart();
            this.customerName = '';
            this.customerPhone = '';
            this.customerId = null;
        },
    }));
});
</script>
@endpush
