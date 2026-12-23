<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="220" alt="Laravel Logo">
</p>

<h1 align="center">POS App</h1>
<p align="center"><b>Aplikasi Kasir (Point of Sale) Berbasis Web dengan Manajemen Gudang, Piutang, dan Laporan Penjualan</b></p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-Backend-red" alt="Laravel">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777bb4" alt="PHP">
  <img src="https://img.shields.io/badge/License-MIT-lightgrey" alt="License">
</p>

---

## 📖 Tentang Proyek

**POS App** adalah sistem kasir (Point of Sale) berbasis web yang dapat dipakai untuk berbagai jenis toko ritel. Sistem ini tidak hanya menangani transaksi penjualan, tetapi juga terintegrasi penuh dengan **manajemen inventaris (stok)**, **direktori pelanggan**, **pencatatan & pembayaran piutang (utang)**, serta **laporan penjualan** yang komprehensif — semuanya dalam satu aplikasi.

Setiap transaksi diproses secara atomik menggunakan database transaction, memastikan konsistensi data antara penjualan, pengurangan stok, dan pencatatan riwayat pergerakan stok (*stock movement*) meskipun terjadi kegagalan di tengah proses.

---

## ✨ Fitur Utama

### 🛒 Kasir (POS)
- Antarmuka kasir dengan filter kategori produk (mengikuti kategori yang ada di data barang) & pencarian cepat.
- Perhitungan otomatis subtotal, pajak (11%), kembalian, dan validasi stok/kuantitas (produk unit bulat tidak bisa dijual pecahan).
- **Sistem antrean** — transaksi yang sudah dibayar namun belum diserahkan barangnya ditandai `paid`, lalu dapat diselesaikan (`completed`) setelah diserahkan.
- **Edit Nota** — transaksi yang sudah tersimpan dapat diedit; stok item lama dikembalikan otomatis dan stok item baru dikurangi kembali, dengan pencatatan pergerakan stok yang lengkap.
- **Pembayaran Sebagian (Kasbon Otomatis)** — jika nominal bayar kurang dari total dan pelanggan terdaftar dipilih, sisa tagihan otomatis tercatat sebagai **utang**.
- Nomor invoice unik dengan format `INV-YYYYMMDD-XXXX` yang di-generate otomatis dan aman dari race condition (`lockForUpdate`).

### 📦 Manajemen Gudang (Inventory)
- CRUD produk lengkap (SKU, kategori, harga jual, harga modal, stok, stok minimum, gambar).
- Indikator **stok menipis** (*low stock*) berdasarkan perbandingan stok saat ini dengan stok minimum.
- **Riwayat Pergerakan Stok** per produk — mencatat setiap perubahan (masuk, keluar, penyesuaian) beserta sumber (penjualan, restock manual, koreksi edit nota, dll).
- **Restock cepat** tanpa perlu membuka form edit penuh.
- Ringkasan total produk, jumlah produk stok menipis, dan total nilai inventaris (berdasarkan harga modal).

### 👥 Direktori Pelanggan & Piutang (Debt)
- Direktori pelanggan dengan pencarian dan riwayat transaksi per pelanggan.
- Pencatatan piutang otomatis saat transaksi kurang bayar, lengkap dengan status (`open`, `partial`, `paid`) dan tanggal jatuh tempo.
- **Pembayaran cicilan** — piutang dapat dilunasi bertahap, dengan riwayat setiap pembayaran.
- **Lunasi Semua Utang** sekaligus untuk satu pelanggan dalam satu aksi.
- Ringkasan total piutang aktif, piutang sebagian, dan jumlah piutang jatuh tempo (overdue).

### 📊 Laporan Penjualan
- Ringkasan pendapatan, jumlah transaksi, total pajak, dan rata-rata nilai transaksi pada rentang tanggal yang dapat difilter (default: 7 hari terakhir).
- Grafik tren penjualan harian yang mengisi seluruh rentang tanggal (tanpa data kosong/bolong).
- **Produk Terlaris** — 5 produk dengan pendapatan tertinggi pada periode yang dipilih.
- Riwayat transaksi lengkap dengan paginasi dan detail per transaksi.

### 🔐 Autentikasi & Otorisasi
- Login berbasis sesi Laravel dengan middleware `admin` yang membatasi akses ke modul Gudang, Laporan, Pelanggan, dan Piutang hanya untuk peran administrator, sementara kasir tetap dapat mengakses modul POS.

---

## 🛠️ Tech Stack

| Komponen | Teknologi |
|---|---|
| Framework Backend | Laravel (PHP 8.2+) |
| Autentikasi & Otorisasi | Laravel Auth + Custom Middleware (`EnsureUserIsAdmin`) |
| Database | MySQL / SQLite (dikonfigurasi via `.env`) |
| Frontend | Blade Templates, Vite |
| Validasi | Form Request (`CheckoutRequest`, `ProductRequest`) |
| Penyimpanan File | Laravel Filesystem (`storage/app/public`) |
| Testing | PHPUnit |

---

## 🗄️ Struktur Data (Model Utama)

| Model | Deskripsi |
|---|---|
| `Product` | Data produk: nama, SKU, kategori, harga jual/modal, stok, stok minimum, tipe unit |
| `Transaction` | Data transaksi penjualan: invoice, subtotal, pajak, total, status, status antrean |
| `TransactionItem` | Rincian item per transaksi (produk, harga, kuantitas, subtotal) |
| `StockMovement` | Riwayat pergerakan stok (masuk/keluar/penyesuaian) beserta sumber & pengguna |
| `Customer` | Data pelanggan, total belanja, dan total utang |
| `Debt` | Piutang pelanggan: jumlah awal, terbayar, sisa, status, jatuh tempo |
| `DebtPayment` | Riwayat pembayaran/cicilan piutang |
| `User` | Akun pengguna (kasir/admin) |

---

## 📂 Struktur Proyek (Ringkas)

```
pos-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── DebtController.php
│   │   │   ├── InventoryController.php
│   │   │   ├── PosController.php
│   │   │   └── ReportController.php
│   │   ├── Middleware/EnsureUserIsAdmin.php
│   │   └── Requests/
│   │       ├── CheckoutRequest.php
│   │       └── ProductRequest.php
│   └── Models/
│       ├── Customer.php / Debt.php / DebtPayment.php
│       ├── Product.php / StockMovement.php
│       └── Transaction.php / TransactionItem.php / User.php
├── database/
│   ├── migrations/                # products, transactions, stock_movements, customers, debts, dll.
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── ProductSeeder.php
│       └── UserSeeder.php
├── resources/views/
│   ├── auth/login.blade.php
│   ├── pos/ (index, edit)
│   ├── inventory/ (index, create, edit, history, _form)
│   ├── customer/ (index, show)
│   ├── debt/ (index, show)
│   ├── report/ (index, show)
│   ├── components/ (cart, sidebar)
│   └── layouts/app.blade.php
└── routes/web.php
```

---

## 🚀 Instalasi & Menjalankan

### Prasyarat

- PHP ≥ 8.2
- Composer
- Node.js & NPM
- MySQL/SQLite

### Langkah Instalasi

```bash
# 1. Clone repository
git clone https://github.com/suryaandika3005/pos-app.git
cd pos-app

# 2. Install dependensi PHP & JS
composer install
npm install

# 3. Salin file environment & generate app key
cp .env.example .env
php artisan key:generate

# 4. Konfigurasi database pada .env, lalu jalankan migrasi & seeding
php artisan migrate --seed

# 5. Buat symbolic link storage agar gambar produk dapat diakses publik
php artisan storage:link

# 6. Jalankan aplikasi (server + queue + vite sekaligus)
composer run dev
```

Aplikasi akan berjalan pada `http://127.0.0.1:8000` dan otomatis mengarah ke halaman kasir (`/pos`).

> Alternatif menjalankan server saja tanpa Vite/queue: `php artisan serve`

### Identitas Toko

Nama toko diatur di `.env` lewat `TOKO_NAMA`, lalu tampil di halaman masuk, menu, kasir, dan struk.
Pilihan lain (`TOKO_INISIAL`, `TOKO_STRUK_PENUTUP`, `TOKO_STRUK_KETENTUAN`) ada di `config/toko.php`.

### Akun Default (Seeder)

`php artisan db:seed` (via `UserSeeder`) membuat dua akun default:

- `admin@buildpro.test` — role admin
- `kasir@buildpro.test` — role cashier

Di environment `local`, password keduanya adalah `password` untuk kemudahan development.
Di environment lain, password di-generate acak dan hanya dicetak sekali ke output console
saat seeding — **wajib dicatat dan diganti setelah login pertama**. Jangan pernah men-deploy
ke publik dengan password `password` yang masih aktif.

---

## 🔀 Alur Penggunaan Singkat

1. **Login** menggunakan akun kasir atau admin (lihat `UserSeeder` untuk kredensial awal).
2. **Kasir** memilih produk di halaman POS, memasukkan jumlah, memilih/menambah pelanggan (opsional), lalu melakukan checkout.
3. Jika pembayaran kurang dari total dan pelanggan terdaftar dipilih → sistem otomatis mencatat sisa sebagai **piutang**.
4. **Admin** dapat memantau & mengelola stok melalui menu **Gudang**, melihat **Laporan** penjualan, mengelola **Direktori Pelanggan**, serta memproses pembayaran **Piutang** — baik cicilan maupun pelunasan penuh.

---

## 🧪 Testing

```bash
composer test
```

Menjalankan pembersihan konfigurasi (`config:clear`) sebelum eksekusi test suite PHPUnit (`tests/Feature` & `tests/Unit`).

---

## 🔮 Pengembangan ke Depan

- Cetak struk/nota otomatis ke printer thermal.
- Dukungan multi-cabang/multi-gudang.
- Prediksi kebutuhan restock berbasis histori penjualan (kolom `prediction` pada tabel produk sudah disiapkan).
- Dashboard analitik peran admin dengan grafik yang lebih interaktif.

---

## 👤 Penulis

**Surya Andika**
Program Studi Informatika, Fakultas Teknologi Informasi, Universitas Andalas

---

## 📄 Lisensi

Proyek ini berbasis framework [Laravel](https://laravel.com) yang bersifat open-source di bawah [lisensi MIT](https://opensource.org/licenses/MIT).
