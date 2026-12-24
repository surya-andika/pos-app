<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    private const TAX_PERCENT = 11;

    public function index(Request $request)
    {
        $categories = [
            ['label' => 'Semua', 'value' => null],
            ...Product::kategori(aktifSaja: true)->map(fn ($nama) => ['label' => $nama, 'value' => $nama]),
        ];

        $products = Product::query()
            ->where('is_active', true)
            ->when($request->filled('q'), fn ($q) =>
                $q->where(fn ($q) => $q
                    ->where('name', 'like', '%' . $request->string('q') . '%')
                    ->orWhere('sku', 'like', '%' . $request->string('q') . '%'))
            )
            ->when($request->filled('category'), fn ($q) =>
                $q->where('category', $request->string('category'))
            )
            ->orderBy('name')
            ->get();

        $queue = Transaction::with('items.product')
            ->where('queue_status', 'paid')
            ->latest()
            ->get();

        // Katalog lengkap (tidak terpengaruh filter pencarian/kategori di atas) —
        // dipakai modal edit nota di panel antrean supaya kasir bisa tambah produk apa saja.
        $allProducts = Product::where('is_active', true)->orderBy('name')->get();

        return view('pos.index', compact('products', 'categories', 'queue', 'allProducts'));
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $simpan = fn () => DB::transaction(function () use ($data) {
                $this->kunciPelanggan([$data['customer_id'] ?? null]);
                $this->kunciBarang(array_column($data['items'], 'id'));
                ['subtotal' => $subtotal, 'tax' => $tax, 'total' => $total, 'items' => $items, 'stok' => $stok] = $this->ambilBarang($data['items']);

                $paid   = isset($data['paid_amount']) ? (float) $data['paid_amount'] : $total;
                $paid   = max(0, $paid);
                $change = max(0, round($paid - $total, 2));
                $debt   = round($total - min($paid, $total), 2);

                // ── Resolve Customer ──────────────────────────────────────────
                // Jika kasir memilih dari dropdown → link ke akun pelanggan (customer_id terisi)
                // Jika kasir ketik nama manual & bayar lunas → simpan nama teks saja, tidak link ke akun manapun
                $customer      = null;
                $customerId    = null;
                $customerName  = isset($data['customer_name']) ? trim($data['customer_name']) : null;
                $customerPhone = isset($data['customer_phone']) ? trim($data['customer_phone']) : null;

                if (! empty($data['customer_id'])) {
                    $customer = Customer::find($data['customer_id']);
                    if ($customer) {
                        $customerName = $customer->name; // pakai nama resmi dari direktori
                        $customerId   = $customer->id;
                    }
                }

                // ── Kurang bayar → wajib teridentifikasi (nama + no. HP) demi keamanan
                // pencatatan utang. Dicocokkan ke pelanggan yang sudah ada lewat no. HP,
                // atau otomatis didaftarkan baru kalau belum pernah tercatat.
                if ($debt > 0 && ! $customer) {
                    if (! $customerName || ! $customerPhone) {
                        throw ValidationException::withMessages([
                            'paid_amount' => 'Pembayaran kurang dari total. Isi nama dan nomor HP pelanggan untuk mencatat utang.',
                        ]);
                    }

                    // Nomor HP pelanggan yang sudah dihapus masih tersimpan; pulihkan datanya.
                    $customer = Customer::withTrashed()->firstOrCreate(
                        ['phone' => $customerPhone],
                        ['name' => $customerName]
                    );
                    if ($customer->trashed()) {
                        $customer->restore();
                    }
                    $customerName = $customer->name; // pakai nama resmi yang sudah tercatat kalau sudah ada
                    $customerId   = $customer->id;
                }

                $transaction = Transaction::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'customer_name'  => $customerName ?: null,
                    'customer_id'    => $customerId,          // FIX: pastikan selalu terisi jika ada customer
                    'user_id'        => Auth::id(),
                    'subtotal'       => $subtotal,
                    'discount'       => 0,
                    'tax'            => $tax,
                    'total'          => $total,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'paid_amount'    => $paid,
                    'change_amount'  => $change,
                    'status'         => 'paid',
                    'queue_status'   => 'paid',
                    'note'           => $data['note'] ?? null,
                ]);

                $transaction->items()->createMany($items);
                $this->catatStokKeluar($stok, $transaction, 'sale');

                // ── Auto-buat Utang jika kurang bayar ────────────────────────
                // Di titik ini $customer sudah pasti terisi kalau $debt > 0 (lihat
                // blok "Resolve Customer" di atas — sudah dicocokkan/didaftarkan).
                $debtRecord = null;
                if ($debt > 0) {
                    $debtRecord = Debt::create([
                        'customer_id'      => $customer->id,
                        'transaction_id'   => $transaction->id,
                        'created_by'       => Auth::id(),
                        'original_amount'  => $debt,
                        'paid_amount'      => 0,
                        'remaining_amount' => $debt,
                        'status'           => 'open',
                        'note'             => "Kurang bayar dari {$transaction->invoice_number}",
                        'due_date'         => $data['due_date'] ?? null,
                    ]);
                    $customer->increment('total_debt', $debt);
                }

                if ($customer) {
                    $customer->increment('total_spent', $total);
                }

                return [
                    'transaction' => $transaction->load('items'),
                    'debt'        => $debtRecord,
                    'debt_amount' => $debt,
                ];
            }, 3); // ulangi kalau dua transaksi saling mengunci (deadlock)

            // Nota baru disimpan bergiliran supaya kasir tidak berebut nomor nota yang sama.
            $result = Cache::lock('nota-baru', 10)->betweenBlockedAttemptsSleepFor(20)->block(10, $simpan);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success'        => true,
            'message'        => 'Transaksi berhasil disimpan.',
            'invoice_number' => $result['transaction']->invoice_number,
            'transaction'    => $result['transaction'],
            'debt_amount'    => $result['debt_amount'],
            'has_debt'       => $result['debt_amount'] > 0,
        ]);
    }

    public function complete(Transaction $transaction): JsonResponse
    {
        if ($transaction->queue_status === 'completed') {
            return response()->json(['success' => false, 'message' => 'Sudah selesai.'], 422);
        }
        $transaction->update(['queue_status' => 'completed']);
        return response()->json([
            'success' => true,
            'message' => "#{$transaction->invoice_number} sudah diserahkan.",
        ]);
    }

    public function edit(Transaction $transaction)
    {
        if ($transaction->status === 'void') {
            return redirect()->route('report.show', $transaction)
                ->with('status', 'Transaksi yang sudah dibatalkan tidak bisa diedit.');
        }
        $transaction->load('items.product');
        $products = Product::where('is_active', true)->orderBy('name')->get();
        return view('pos.edit', compact('transaction', 'products'));
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $data = $request->validate([
            'items'          => ['required', 'array', 'min:1'],
            'items.*.id'     => ['required', 'integer', 'exists:products,id'],
            'items.*.qty'    => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'customer_name'  => ['nullable', 'string', 'max:100'],
            'customer_id'    => ['nullable', 'integer', 'exists:customers,id'],
            'payment_method' => ['nullable', 'in:cash,qris,transfer,debit'],
            'paid_amount'    => ['nullable', 'numeric', 'min:0'],
            'note'           => ['nullable', 'string', 'max:500'],
            'confirm_refund' => ['nullable', 'boolean'],
        ], [
            'items.*.qty.decimal' => 'Jumlah barang paling banyak dua angka di belakang koma.',
        ]);

        if ($transaction->status === 'void') {
            return response()->json(['success' => false, 'message' => 'Transaksi void tidak bisa diedit.'], 422);
        }

        try {
            $pelangganPiutang = $transaction->debt?->customer_id;

            $result = DB::transaction(function () use ($data, $transaction, $pelangganPiutang) {
                // Kunci nota supaya dua perubahan bersamaan tidak mengembalikan stok dua kali.
                $transaction = Transaction::lockForUpdate()->findOrFail($transaction->id);
                $this->kunciPelanggan([$transaction->customer_id, $pelangganPiutang, $data['customer_id'] ?? null]);
                $this->kunciBarang([...$transaction->items->pluck('product_id'), ...array_column($data['items'], 'id')]);
                $hargaNota   = $transaction->items->pluck('price', 'product_id');
                $pelangganLama = $transaction->customer_id;

                // Kembalikan stok item lama
                foreach ($transaction->items as $oldItem) {
                    if ($oldItem->product_id) {
                        $product = Product::withTrashed()->lockForUpdate()->find($oldItem->product_id);
                        if ($product) {
                            $stockBefore = (float) $product->stock;
                            $product->increment('stock', (float) $oldItem->quantity);
                            StockMovement::create([
                                'product_id'     => $product->id,
                                'user_id'        => Auth::id(),
                                'type'           => 'in',
                                'quantity'       => (float) $oldItem->quantity,
                                'stock_before'   => $stockBefore,
                                'stock_after'    => $stockBefore + (float) $oldItem->quantity,
                                'source'         => 'edit_reversal',
                                'transaction_id' => $transaction->id,
                                'note'           => 'Koreksi edit nota ' . $transaction->invoice_number,
                            ]);
                        }
                    }
                }

                $transaction->items()->delete();

                ['subtotal' => $subtotal, 'tax' => $tax, 'total' => $total, 'items' => $items, 'stok' => $stok] = $this->ambilBarang($data['items'], $hargaNota);

                $paid   = isset($data['paid_amount']) ? (float) $data['paid_amount'] : $total;
                $paid   = max(0, $paid);
                $change = max(0, round($paid - $total, 2));

                $customer     = null;
                $customerId   = null;
                $customerName = isset($data['customer_name']) ? trim($data['customer_name']) : null;

                if ($customerName && ! empty($data['customer_id'])) {
                    $customer     = Customer::find($data['customer_id']);
                    $customerId   = $customer?->id;
                    $customerName = $customer?->name ?? $customerName;
                }

                $transaction->update([
                    'customer_name'  => $customerName ?: null,
                    'customer_id'    => $customerId,
                    'subtotal'       => $subtotal,
                    'tax'            => $tax,
                    'total'          => $total,
                    'payment_method' => $data['payment_method'] ?? $transaction->payment_method,
                    'paid_amount'    => $paid,
                    'change_amount'  => $change,
                    'note'           => $data['note'] ?? null,
                ]);

                $transaction->items()->createMany($items);
                $this->catatStokKeluar($stok, $transaction, 'edit_sale', 'Item dari edit nota ' . $transaction->invoice_number);

                Customer::withTrashed()->findMany(array_filter([$pelangganLama, $customerId]))->each->recalculateSpent();

                // ── Sinkronkan Debt terkait transaksi ini ────────────────────
                // Total transaksi bisa berubah setelah edit, jadi utang yang
                // sudah tercatat (jika ada) harus disesuaikan supaya tidak
                // menyimpang dari nota aslinya.
                $debt         = $transaction->debt()->lockForUpdate()->first();
                $newShortfall = max(0, round($total - $paid, 2));

                if ($debt) {
                    $oldDebtCustomer = $debt->customer;

                    // Kasir mengganti pelanggan nota → pindahkan utang ke pelanggan baru
                    if ($customerId && $customerId !== $debt->customer_id) {
                        $debt->customer_id = $customerId;
                    }

                    $newOriginal  = $newShortfall;

                    // Cicilan yang sudah masuk melebihi piutang baru → selisihnya harus dikembalikan.
                    $refund = round((float) $debt->paid_amount - $newOriginal, 2);
                    if ($refund >= 1) {
                        if (empty($data['confirm_refund'])) {
                            throw ValidationException::withMessages([
                                'confirm_refund' => 'Cicilan yang sudah dibayar lebih Rp' . number_format($refund, 0, ',', '.')
                                    . ' dari piutang yang baru. Kembalikan uang itu ke pelanggan, lalu simpan perubahan ini?',
                            ]);
                        }
                        $debt->payments()->create([
                            'customer_id' => $debt->customer_id,
                            'received_by' => Auth::id(),
                            'amount'      => -$refund,
                            'method'      => 'cash',
                            'note'        => 'Kelebihan cicilan dikembalikan setelah nota diubah',
                        ]);
                        $debt->paid_amount = $newOriginal;
                    }

                    $newRemaining = max(0, round($newOriginal - (float) $debt->paid_amount, 2));
                    $newStatus    = $newRemaining <= 0
                        ? 'paid'
                        : (((float) $debt->paid_amount > 0) ? 'partial' : 'open');

                    $debt->original_amount  = $newOriginal;
                    $debt->remaining_amount = $newRemaining;
                    $debt->status           = $newStatus;
                    $debt->save();

                    $debt->fresh()->customer?->recalculateDebt();
                    if ($oldDebtCustomer && $oldDebtCustomer->id !== $debt->customer_id) {
                        $oldDebtCustomer->recalculateDebt();
                    }
                } elseif ($newShortfall > 0) {
                    // Nota awalnya lunas, tapi setelah diedit jadi kurang bayar.
                    if (! $customer) {
                        throw ValidationException::withMessages([
                            'paid_amount' => 'Pembayaran kurang dari total. Pilih pelanggan terdaftar untuk mencatat utang.',
                        ]);
                    }

                    Debt::create([
                        'customer_id'      => $customer->id,
                        'transaction_id'   => $transaction->id,
                        'created_by'       => Auth::id(),
                        'original_amount'  => $newShortfall,
                        'paid_amount'      => 0,
                        'remaining_amount' => $newShortfall,
                        'status'           => 'open',
                        'note'             => "Kurang bayar dari edit nota {$transaction->invoice_number}",
                    ]);
                    $customer->recalculateDebt();
                }

                return $transaction->load('items');
            }, 3); // ulangi kalau dua transaksi saling mengunci (deadlock)
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Nota berhasil diperbarui.',
            'transaction' => $result,
        ]);
    }

    /**
     * Halaman khusus cetak struk — hanya return HTML struk, tanpa layout aplikasi.
     * Dibuka di tab/window baru sehingga tidak ada background biru, sidebar, dll.
     */
    public function printReceipt(Transaction $transaction)
    {
        $transaction->load('items', 'user', 'debt');
        $debt    = (float) $transaction->debt?->remaining_amount;
        $cicilan = (float) $transaction->debt?->paid_amount;
        return view('pos.receipt', compact('transaction', 'debt', 'cicilan'));
    }

    /*
     * Urutan mengunci di semua proses: nota, pelanggan, barang, lalu piutang. Kalau urutannya berbeda, dua proses bisa
     * saling menunggu. Pelanggan dikunci sebelum membaca data lain, supaya total belanja dan piutangnya tidak dihitung
     * dari data lama.
     */
    private function kunciPelanggan(array $ids): void
    {
        Customer::withTrashed()->whereKey(array_filter($ids))->orderBy('id')->lockForUpdate()->get();
    }

    private function kunciBarang(array $ids): void
    {
        Product::withTrashed()->whereKey(array_filter($ids))->orderBy('id')->lockForUpdate()->get();
    }

    /**
     * Periksa dan kurangi stok tiap barang, lalu hitung nilainya. Dipakai untuk nota baru dan nota yang diubah.
     *
     * @param  Collection|null  $hargaNota  harga per barang yang sudah ada di nota; barang itu tetap memakai harga saat dijual
     */
    private function ambilBarang(array $lines, ?Collection $hargaNota = null): array
    {
        $subtotal = 0.0;
        $items    = [];
        $stok     = [];

        foreach ($lines as $line) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($line['id']);
            $qty     = (float) $line['qty'];

            $salah = match (true) {
                $product->trashed() && ! isset($hargaNota[$product->id])
                    => "{$product->name} sudah dihapus dari daftar barang, jadi tidak bisa dijual.",
                $product->unit_type === 'integer' && floor($qty) != $qty
                    => "Produk {$product->name} hanya bisa dijual dalam jumlah bulat.",
                (float) $product->stock < $qty
                    => "Stok {$product->name} tidak mencukupi (tersisa {$product->stock} {$product->unit}).",
                default => null,
            };
            if ($salah) {
                throw ValidationException::withMessages(['items' => $salah]);
            }

            $price        = $hargaNota[$product->id] ?? $product->price;
            $lineSubtotal = $this->rupiah((float) $price * $qty);
            $subtotal    += $lineSubtotal;

            $items[] = [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'unit'         => $product->unit,
                'price'        => $price,
                'quantity'     => $qty,
                'discount'     => 0,
                'subtotal'     => $lineSubtotal,
            ];

            $stockBefore = (float) $product->stock;
            $product->decrement('stock', $qty);
            $stok[] = [
                'product_id'   => $product->id,
                'quantity'     => $qty,
                'stock_before' => $stockBefore,
                'stock_after'  => $stockBefore - $qty,
            ];
        }

        $tax   = $this->rupiah($subtotal * self::TAX_PERCENT / 100);
        $total = $subtotal + $tax;

        return compact('subtotal', 'tax', 'total', 'items', 'stok');
    }

    private function catatStokKeluar(array $stok, Transaction $transaction, string $source, ?string $note = null): void
    {
        foreach ($stok as $perubahan) {
            StockMovement::create($perubahan + [
                'user_id'        => Auth::id(),
                'type'           => 'out',
                'source'         => $source,
                'transaction_id' => $transaction->id,
                'note'           => $note,
            ]);
        }
    }

    /** Bulatkan ke rupiah utuh. Harus sama dengan hitungNota() di resources/js/app.js. */
    private function rupiah(float $nilai): float
    {
        return round(round($nilai, 4));
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $lastNumber = Transaction::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
        $sequence = $lastNumber ? ((int) substr($lastNumber, -4)) + 1 : 1;
        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}