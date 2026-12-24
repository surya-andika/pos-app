import Alpine from 'alpinejs';

// Tema terang atau gelap, diingat per perangkat.
const tema = () => {
    try { return localStorage.getItem('theme') === 'dark'; } catch { return false; }
};

// Hitungan nota dalam rupiah utuh. Harus sama dengan PosController (rupiah() dan TAX_PERCENT).
const rupiah = (n) => Math.round(Number(n.toFixed(4)));
const hitungNota = (items) => {
    const subtotal = items.reduce((s, i) => s + rupiah(i.price * i.qty), 0);
    const tax = rupiah(subtotal * 11 / 100);
    return { subtotal, tax, total: subtotal + tax };
};

const toast = (msg, type) => window.dispatchEvent(new CustomEvent('toast', { detail: { msg, type } }));

/*
 * Bagian nota yang sama di keranjang kasir, jendela pesanan, dan halaman ubah nota.
 * Pemakai mengisi `items`; barang yang punya `stock` dibatasi sampai stoknya.
 */
const dasarNota = () => ({
    get subtotal() { return hitungNota(this.items).subtotal; },
    get tax() { return hitungNota(this.items).tax; },
    get total() { return hitungNota(this.items).total; },

    formatRupiah: (n) => new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0)),
    formatQty: (q) => parseFloat(Number(q).toFixed(2)).toString(),

    langkah: (item) => (item.unit_type === 'decimal' ? 0.5 : 1),
    aturJumlah(item, qty) {
        const q = Math.round((Math.min(qty, item.stock ?? Infinity) + Number.EPSILON) * 100) / 100;
        if (q > 0) item.qty = q; else this.removeItem(item.id);
    },
    tambahBarang(barang) {
        const ada = this.items.find((i) => i.id === barang.id);
        if (ada) this.aturJumlah(ada, ada.qty + this.langkah(ada));
        else this.items.push({ ...barang, qty: Math.min(this.langkah(barang), barang.stock ?? Infinity) });
    },
    increment(item) { this.aturJumlah(item, item.qty + this.langkah(item)); },
    decrement(item) { this.aturJumlah(item, item.qty - this.langkah(item)); },
    updateQty(item, nilai) {
        const qty = parseFloat(nilai);
        if (qty > item.stock) toast(`Stok tinggal ${item.stock} ${item.unit}`, 'error');
        this.aturJumlah(item, qty);
    },
    removeItem(id) { this.items = this.items.filter((i) => i.id !== id); },

    async searchCustomer(q, suggestions, selesai) {
        try {
            const data = !q || q.length < 2 ? [] : await fetch('/customers/search?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then((r) => r.json());
            suggestions.splice(0, suggestions.length, ...data);
            selesai();
        } catch { /* saran pelanggan boleh gagal, nama tetap bisa diketik */ }
    },
});

// Dipakai saat mengubah nota yang sudah tersimpan.
const dasarUbahNota = () => ({
    onPaidInput(e) {
        this.paidAmount = parseInt(e.target.value.replace(/\D/g, ''), 10) || 0;
        this.paidAmountDisplay = this.paidAmount ? new Intl.NumberFormat('id-ID').format(this.paidAmount) : '';
    },
    async kirimPerubahan(url, selesai, confirmRefund = false) {
        if (this.processing) return;
        if (!this.items.length) { toast('Nota tidak boleh kosong. Tambahkan minimal satu barang.', 'error'); return; }
        this.processing = true;
        try {
            const res = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    items: this.items.map((i) => ({ id: i.id, qty: i.qty })),
                    customer_name: this.customerName || null,
                    customer_id: this.customerId || null,
                    payment_method: this.paymentMethod,
                    paid_amount: this.paidAmount,
                    note: this.note || null,
                    confirm_refund: confirmRefund,
                }),
            });
            const data = await res.json();
            if (data.errors?.confirm_refund) {
                this.processing = false;
                if (window.confirm(data.message)) await this.kirimPerubahan(url, selesai, true);
                return;
            }
            if (!res.ok || !data.success) throw new Error(data.message || 'Perubahan belum tersimpan. Coba lagi.');
            selesai();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            this.processing = false;
        }
    },
});

// Object.assign akan membekukan getter seperti `total`, jadi digabung lewat descriptor.
const gabung = (...bagian) => bagian.reduce((hasil, b) => Object.defineProperties(hasil, Object.getOwnPropertyDescriptors(b)), {});
window.buatNota = (khusus) => gabung(dasarNota(), khusus);
window.buatUbahNota = (khusus) => gabung(dasarNota(), dasarUbahNota(), khusus);

document.addEventListener('alpine:init', () => {
    Alpine.data('globalApp', () => ({
        darkMode: tema(),
        menuOpen: false,
        lebar: (() => { try { return localStorage.getItem('menu') === 'lebar'; } catch { return false; } })(),
        toasts: [],
        init() {
            document.documentElement.classList.toggle('dark', this.darkMode);
            this.$watch('darkMode', (val) => {
                document.documentElement.classList.toggle('dark', val);
                try { localStorage.setItem('theme', val ? 'dark' : 'light'); } catch { /* abaikan */ }
            });
            this.$watch('lebar', (val) => {
                try { localStorage.setItem('menu', val ? 'lebar' : 'ramping'); } catch { /* abaikan */ }
            });
            window.addEventListener('toast', (e) => this.addToast(e.detail.msg, e.detail.type));
        },
        addToast(msg, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, msg, type });
            setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 3500);
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();
