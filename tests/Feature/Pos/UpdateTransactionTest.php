<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTransactionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat transaksi awal langsung lewat model (bukan lewat endpoint checkout)
     * supaya total & kondisi awalnya bisa dikontrol persis di setiap test.
     */
    private function createInitialTransaction(
        Product $product,
        float $qty,
        float $paidAmount,
        ?Customer $customer = null,
    ): Transaction {
        $product->decrement('stock', $qty);

        $subtotal = round((float) $product->price * $qty, 2);
        $tax      = round($subtotal * 0.11, 2);
        $total    = round($subtotal + $tax, 2);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-0001',
            'customer_id'    => $customer?->id,
            'customer_name'  => $customer?->name,
            'user_id'        => User::factory()->create()->id,
            'subtotal'       => $subtotal,
            'tax'            => $tax,
            'total'          => $total,
            'payment_method' => 'cash',
            'paid_amount'    => $paidAmount,
            'change_amount'  => max(0, $paidAmount - $total),
            'status'         => 'paid',
            'queue_status'   => 'paid',
        ]);

        $transaction->items()->create([
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'unit'         => $product->unit,
            'price'        => $product->price,
            'quantity'     => $qty,
            'discount'     => 0,
            'subtotal'     => $subtotal,
        ]);

        return $transaction;
    }

    public function test_edit_nota_mengembalikan_stok_lama_dan_mengurangi_stok_baru(): void
    {
        $pemilik   = User::factory()->create(['role' => 'admin']);
        $productA  = Product::factory()->create(['price' => 10000, 'stock' => 100]);
        $productB  = Product::factory()->create(['price' => 20000, 'stock' => 50]);

        $productA->decrement('stock', 5); // stok jadi 95, seolah sudah kejual 5
        $transaction = Transaction::create([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-0001',
            'user_id'        => $pemilik->id,
            'subtotal'       => 50000,
            'tax'            => 5500,
            'total'          => 55500,
            'payment_method' => 'cash',
            'paid_amount'    => 55500,
            'change_amount'  => 0,
            'status'         => 'paid',
            'queue_status'   => 'paid',
        ]);
        $transaction->items()->create([
            'product_id' => $productA->id, 'product_name' => $productA->name,
            'unit' => $productA->unit, 'price' => $productA->price,
            'quantity' => 5, 'discount' => 0, 'subtotal' => 50000,
        ]);

        $response = $this->actingAs($pemilik)->putJson(route('pos.update', $transaction), [
            'items' => [
                ['id' => $productB->id, 'qty' => 3],
            ],
            'paid_amount' => 66600,
        ]);

        $response->assertOk();

        $productA->refresh();
        $productB->refresh();
        $this->assertSame(100.0, (float) $productA->stock); // dikembalikan penuh
        $this->assertSame(47.0, (float) $productB->stock);  // 50 - 3

        $transaction->refresh();
        $this->assertEquals(1, $transaction->items()->count());
        $this->assertEquals($productB->id, $transaction->items()->first()->product_id);
    }

    public function test_edit_nota_menyesuaikan_debt_terkait_secara_proporsional_dan_mempertahankan_cicilan(): void
    {
        $pemilik  = User::factory()->create(['role' => 'admin']);
        $customer = Customer::factory()->create();
        $productA = Product::factory()->create(['price' => 10000, 'stock' => 100]);
        $productB = Product::factory()->create(['price' => 20000, 'stock' => 50]);

        // Nota awal: total 55500, dibayar 30000 → kurang 25500 dicatat sebagai Debt
        $transaction = $this->createInitialTransaction($productA, 5, 30000, $customer);
        $debt = Debt::create([
            'customer_id'      => $customer->id,
            'transaction_id'   => $transaction->id,
            'created_by'       => $pemilik->id,
            'original_amount'  => 25500,
            'paid_amount'      => 0,
            'remaining_amount' => 25500,
            'status'           => 'open',
        ]);
        $customer->update(['total_debt' => 25500]);

        // Pelanggan sudah mencicil 10000 sebelum notanya diedit
        $debt->receivePayment(10000);
        $this->assertEquals(15500, $debt->fresh()->remaining_amount);
        $this->assertEquals('partial', $debt->fresh()->status);

        // Edit nota: ganti ke productB qty 3, total baru 66600, paid_amount diturunkan jadi 20000
        // → shortfall baru = 66600 - 20000 = 46600
        $response = $this->actingAs($pemilik)->putJson(route('pos.update', $transaction), [
            'items'         => [['id' => $productB->id, 'qty' => 3]],
            'customer_id'   => $customer->id,
            'customer_name' => $customer->name,
            'paid_amount'   => 20000,
        ]);

        $response->assertOk();

        $debt->refresh();
        $this->assertEquals(46600, $debt->original_amount);
        // Cicilan 10000 yang sudah dibayar tetap dipertahankan, bukan hilang/ter-reset
        $this->assertEquals(10000, $debt->paid_amount);
        $this->assertEquals(36600, $debt->remaining_amount);
        $this->assertEquals('partial', $debt->status);

        $customer->refresh();
        $this->assertEquals(36600, $customer->total_debt);
    }

    public function test_edit_nota_yang_awalnya_lunas_otomatis_membuat_debt_baru_jika_jadi_kurang_bayar(): void
    {
        $pemilik  = User::factory()->create(['role' => 'admin']);
        $customer = Customer::factory()->create();
        $product  = Product::factory()->create(['price' => 10000, 'stock' => 100]);

        // Nota awal lunas penuh, tidak ada Debt.
        $transaction = $this->createInitialTransaction($product, 5, 55500, $customer);
        $this->assertDatabaseCount('debts', 0);

        $response = $this->actingAs($pemilik)->putJson(route('pos.update', $transaction), [
            'items'         => [['id' => $product->id, 'qty' => 5]],
            'customer_id'   => $customer->id,
            'customer_name' => $customer->name,
            'paid_amount'   => 20000, // diturunkan → kurang bayar 35500
        ]);

        $response->assertOk();

        $debt = Debt::where('transaction_id', $transaction->id)->first();
        $this->assertNotNull($debt);
        $this->assertEquals(35500, $debt->original_amount);
        $this->assertEquals(35500, $debt->remaining_amount);
        $this->assertEquals('open', $debt->status);

        $customer->refresh();
        $this->assertEquals(35500, $customer->total_debt);
    }

    public function test_edit_nota_ditolak_jika_jadi_kurang_bayar_tanpa_customer_terdaftar(): void
    {
        $pemilik = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['price' => 10000, 'stock' => 100]);

        $transaction = $this->createInitialTransaction($product, 5, 55500);

        $response = $this->actingAs($pemilik)->putJson(route('pos.update', $transaction), [
            'items'       => [['id' => $product->id, 'qty' => 5]],
            'paid_amount' => 20000,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('debts', 0);

        // Stok dan total nota tidak boleh berubah karena keseluruhan edit di-rollback
        $product->refresh();
        $this->assertSame(95.0, (float) $product->stock);
        $this->assertEquals(55500, $transaction->fresh()->total);
    }

    public function test_edit_nota_memindahkan_debt_ke_customer_baru(): void
    {
        $pemilik     = User::factory()->create(['role' => 'admin']);
        $oldCustomer = Customer::factory()->create();
        $newCustomer = Customer::factory()->create();
        $product     = Product::factory()->create(['price' => 10000, 'stock' => 100]);

        $transaction = $this->createInitialTransaction($product, 5, 30000, $oldCustomer);
        $debt = Debt::create([
            'customer_id'      => $oldCustomer->id,
            'transaction_id'   => $transaction->id,
            'created_by'       => $pemilik->id,
            'original_amount'  => 25500,
            'paid_amount'      => 0,
            'remaining_amount' => 25500,
            'status'           => 'open',
        ]);
        $oldCustomer->update(['total_debt' => 25500]);

        $response = $this->actingAs($pemilik)->putJson(route('pos.update', $transaction), [
            'items'         => [['id' => $product->id, 'qty' => 5]],
            'customer_id'   => $newCustomer->id,
            'customer_name' => $newCustomer->name,
            'paid_amount'   => 30000,
        ]);

        $response->assertOk();

        $debt->refresh();
        $this->assertEquals($newCustomer->id, $debt->customer_id);

        $oldCustomer->refresh();
        $newCustomer->refresh();
        $this->assertEquals(0, $oldCustomer->total_debt);
        $this->assertEquals(25500, $newCustomer->total_debt);
    }
}
