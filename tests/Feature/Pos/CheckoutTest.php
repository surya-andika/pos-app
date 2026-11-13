<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_berhasil_mengurangi_stok_mencatat_pergerakan_stok_dan_membuat_invoice(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 50]);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            'payment_method' => 'cash',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true, 'has_debt' => false]);
        $response->assertJsonStructure(['invoice_number']);
        $this->assertMatchesRegularExpression(
            '/^INV-\d{8}-\d{4}$/',
            $response->json('invoice_number')
        );

        $product->refresh();
        $this->assertSame(47.0, (float) $product->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'   => $product->id,
            'type'         => 'out',
            'source'       => 'sale',
            'stock_before' => 50,
            'stock_after'  => 47,
        ]);

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertEquals(30000, $transaction->subtotal);
        $this->assertEquals(3300, $transaction->tax);
        $this->assertEquals(33300, $transaction->total);
    }

    public function test_checkout_gagal_dan_stok_tidak_berubah_jika_stok_tidak_cukup(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 2]);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 5],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);

        $product->refresh();
        $this->assertSame(2.0, (float) $product->stock);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_checkout_kurang_bayar_dengan_customer_terdaftar_membuat_debt(): void
    {
        $user     = User::factory()->create();
        $product  = Product::factory()->create(['price' => 10000, 'stock' => 50]);
        $customer = Customer::factory()->create();

        // subtotal 30000, tax 3300, total 33300 → dibayar 20000 → kurang 13300
        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            'customer_id'   => $customer->id,
            'customer_name' => $customer->name,
            'paid_amount'   => 20000,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true, 'has_debt' => true, 'debt_amount' => 13300]);

        $transaction = Transaction::first();
        $debt = Debt::where('transaction_id', $transaction->id)->first();

        $this->assertNotNull($debt);
        $this->assertEquals(13300, $debt->original_amount);
        $this->assertEquals(13300, $debt->remaining_amount);
        $this->assertEquals('open', $debt->status);

        $customer->refresh();
        $this->assertEquals(13300, $customer->total_debt);
    }

    public function test_checkout_kurang_bayar_tanpa_customer_ditolak(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 50]);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            'paid_amount' => 20000, // total 33300, kurang bayar, tidak ada customer
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('debts', 0);

        $product->refresh();
        $this->assertSame(50.0, (float) $product->stock);
    }

    public function test_checkout_kurang_bayar_dengan_nama_dan_hp_otomatis_membuat_customer_baru(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 50]);

        $this->assertDatabaseCount('customers', 0);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            'customer_name'  => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'paid_amount'    => 20000, // total 33300, kurang 13300
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true, 'has_debt' => true]);

        $customer = Customer::where('phone', '081234567890')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('Budi Santoso', $customer->name);
        $this->assertEquals(13300, $customer->total_debt);

        $transaction = Transaction::first();
        $this->assertEquals($customer->id, $transaction->customer_id);

        $debt = Debt::where('transaction_id', $transaction->id)->first();
        $this->assertNotNull($debt);
        $this->assertEquals($customer->id, $debt->customer_id);
        $this->assertEquals(13300, $debt->original_amount);
    }

    public function test_checkout_kurang_bayar_dengan_hp_yang_sudah_terdaftar_mencocokkan_customer_lama(): void
    {
        $user     = User::factory()->create();
        $product  = Product::factory()->create(['price' => 10000, 'stock' => 50]);
        $customer = Customer::factory()->create(['name' => 'Nama Resmi', 'phone' => '081111111111']);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            // Kasir ketik nama beda (typo/panggilan), tapi HP sama dengan yang sudah terdaftar
            'customer_name'  => 'Nama Beda',
            'customer_phone' => '081111111111',
            'paid_amount'    => 20000,
        ]);

        $response->assertOk();

        $this->assertDatabaseCount('customers', 1); // tidak duplikat
        $transaction = Transaction::first();
        $this->assertEquals($customer->id, $transaction->customer_id);
        $this->assertEquals('Nama Resmi', $transaction->customer_name); // pakai nama resmi yang sudah tercatat

        $customer->refresh();
        $this->assertEquals(13300, $customer->total_debt);
    }

    public function test_checkout_kurang_bayar_ditolak_jika_hp_tidak_diisi(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000, 'stock' => 50]);

        $response = $this->actingAs($user)->postJson(route('pos.checkout'), [
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
            'customer_name' => 'Budi Santoso', // nama diisi, tapi HP tidak
            'paid_amount'   => 20000,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('customers', 0);
    }
}
