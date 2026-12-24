# Panduan Tampilan

Panduan ini wajib diikuti setiap kali menambah atau mengubah halaman, supaya tampilan sama dari pembaruan pertama
sampai seterusnya. Pengguna sistem ini adalah pemilik toko dan kasir, bukan programmer.

## 1. Prinsip

1. **Jelas dulu, baru indah.** Setiap halaman punya satu tujuan utama yang terlihat tanpa perlu menggulir.
2. **Bahasa toko, bukan bahasa program.** Tulis seperti pemilik toko berbicara. Lihat Daftar Kata di bagian 5.
3. **Sama di mana-mana.** Tombol, tabel, label status, dan formulir selalu memakai kelas yang sama (bagian 3).
4. **Lembut dan lapang.** Sudut membulat, bayangan tipis, tanpa gradasi. Tanpa emoji; kategori memakai ikon garis (`<x-ikon-kategori>`).
5. **Bisa di laptop dan HP.** Setiap halaman dicek di lebar HP (sekitar 400 px) dan laptop.

## 2. Token (resources/css/app.css)

Warna, huruf, dan sudut **hanya** diambil dari token. Jangan menulis kode warna langsung seperti `#4f46e5`,
`bg-indigo-500`, atau `text-slate-400` di halaman. Tema gelap berjalan otomatis lewat token.

| Token (kelas Tailwind) | Dipakai untuk |
|---|---|
| `bg-canvas` | latar halaman |
| `bg-surface`, `bg-surface-2` | kartu, tabel, kepala tabel, latar halus |
| `border-line`, `border-line-strong` | garis pemisah, garis kolom isian |
| `text-ink`, `text-muted`, `text-subtle` | teks utama, teks kedua, keterangan kecil |
| `bg-brand`, `text-brand`, `bg-brand-soft` | tombol utama, tautan, menu aktif |
| `success`, `warning`, `danger` (+ `-soft`) | status: aman/lunas, perlu perhatian, habis/bahaya |

- **Huruf:** Quicksand (disimpan di aplikasi sendiri, tetap jalan tanpa internet). Ukuran dasar 14 px.
  Judul halaman `text-2xl font-bold` (kelas `page-title`), judul kartu `text-base font-semibold`.
- **Sudut:** `rounded-sm` (8 px) untuk label, `rounded-md` (12 px) untuk tombol dan isian, `rounded-lg` (18 px)
  untuk kartu, `rounded-full` untuk pil kategori (`pill`), pencarian di kasir, titik, dan inisial pengguna.
- **Nama toko:** selalu dari `config('toko.nama')` (diatur di `.env`), jangan ditulis langsung di halaman.
- **Menu samping:** ramping (ikon saja) di laptop, bisa dibentangkan lewat tombol bulat di tepi kanan atasnya.
- **Angka:** nominal dan jumlah memakai kelas `money` atau berada di `.tbl` (angka rata kanan, lebar sama).

## 3. Komponen (kelas yang sudah tersedia)

| Kebutuhan | Kelas |
|---|---|
| Kerangka halaman | `page` > `page-head` (`page-title`, `page-desc`) lalu isi |
| Kartu | `card`, `card-header` + `card-title`, `card-body` |
| Tombol | `btn` + `btn-primary` (aksi utama, maksimal satu per bagian), `btn-secondary`, `btn-danger`, `btn-ghost`; ukuran `btn-sm`, `btn-lg`; `btn-icon` untuk ikon saja |
| Formulir | `field` > `label` + `input` (+ `hint` / `error-text`); isian salah: `input-error` |
| Label status | `badge` + `badge-neutral` / `badge-brand` / `badge-success` / `badge-warning` / `badge-danger`, boleh dengan `<span class="badge-dot">` |
| Tabel | `table-wrap` > `table.tbl`; kolom angka diberi `num` |
| Angka ringkasan | `stat` > `stat-label`, `stat-value`, `stat-hint` |
| Pemberitahuan | `alert` + `alert-success` / `alert-danger` / `alert-info`; pemberitahuan singkat: event `toast` |
| Jendela | `modal-backdrop` > `modal-panel` |
| Kosong | `empty` (selalu jelaskan apa yang akan muncul dan cara menambah yang pertama) |

Bagian yang sudah jadi dan wajib dipakai ulang (jangan dibuat ulang di halaman lain):

| Bagian | Berkas |
|---|---|
| Navigasi halaman (Sebelumnya / Berikutnya) | `partials/pagination.blade.php` (otomatis lewat `->links()`) |
| Label keadaan piutang | `@include('debt._status')` |
| Formulir terima pembayaran piutang | `@include('debt._pay-form')` |
| Nama cara bayar (Tunai, QRIS, Transfer, Kartu debit) | `$transaction->paymentLabel()` atau `Transaction::PAYMENT_LABELS` |
| Grafik | `resources/js/grafik.js` (Chart.js tersimpan di aplikasi, warna dari token) |
| Halaman galat (404, 403, 419, 500) | `errors/layout.blade.php` |
| Pesan kesalahan isian | `lang/id/validation.php` (nama isian di bagian `attributes`) |

Arti warna status selalu sama di seluruh aplikasi:

| Warna | Arti |
|---|---|
| hijau (`success`) | aman, lunas, selesai |
| kuning tua (`warning`) | perlu perhatian, segera, sebagian |
| merah (`danger`) | habis, terlambat, belum bayar, hapus |
| biru (`brand`) | sedang berjalan, informasi |
| abu (`neutral`) | lain-lain, nonaktif |

## 4. Aturan tulisan

- **Tombol menyebut hasilnya:** "Simpan barang", "Tambah ke keranjang", "Catat penerimaan". Hindari "Submit", "OK", "Proses".
- **Pemberitahuan menyebut apa yang terjadi:** "Barang tersimpan", "Pembayaran dicatat". Kesalahan menyebut cara
  memperbaikinya: "Jumlah harus lebih dari 0".
- **Tanpa istilah teknis** di layar: jangan "SKU", "invoice", "queue", "ROP", "lead time", "error 500".
- **Tanggal:** `13 Nov 2026`; dengan jam `13 Nov 2026, 14.05`. **Uang:** `Rp1.250.000`. **Jumlah:** `2,5 meter`, `3 lembar`.
- **Huruf kapital:** hanya di awal judul dan awal tombol ("Simpan barang", bukan "Simpan Barang").
- **Konfirmasi hapus** selalu dijelaskan akibatnya: "Barang ini akan dihapus dari daftar. Riwayat penjualannya tetap ada."

## 5. Daftar kata (pakai yang kiri, jangan yang kanan)

| Pakai | Jangan |
|---|---|
| Barang | Produk, item, SKU |
| Stok | Inventori |
| Kasir | POS, terminal |
| Transaksi / Nota | Invoice |
| Antrean | Queue |
| Pelanggan | Customer |
| Piutang (utang pelanggan ke toko) | Debt |
| Pesanan ke pemasok | Purchase order, PO |
| Penerimaan barang | Goods receipt |
| Waktu tunggu kiriman | Lead time |
| Batas pesan ulang | Reorder point, ROP |
| Stok cadangan | Safety stock |
| Satuan (meter, lembar, pcs) | UOM |
| Isi kemasan pemasok | Pack size, MOQ |

## 6. Daftar periksa sebelum halaman dianggap selesai

- [ ] Memakai `page`, `page-head`, dan komponen di bagian 3. Tidak ada warna langsung.
- [ ] Tulisan mengikuti bagian 4 dan 5.
- [ ] Rapi di lebar HP (tidak ada geser ke samping, kecuali di dalam tabel) dan di laptop.
- [ ] Rapi di tampilan gelap.
- [ ] Semua tombol dan isian bisa dipakai dengan keyboard dan terlihat saat difokuskan.
- [ ] Ada keadaan kosong yang menjelaskan langkah berikutnya.
- [ ] `php artisan test` lulus dan `npm run build` sudah dijalankan.
