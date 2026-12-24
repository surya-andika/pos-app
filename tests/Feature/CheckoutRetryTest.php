<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use RuntimeException;
use Tests\TestCase;

/** Terpisah karena RefreshDatabase membungkus tes dalam transaksi, sehingga percobaan ulang tidak berjalan. */
class CheckoutRetryTest extends TestCase
{
    use DatabaseMigrations;

    private int $gagal = 0;

    private function gagalkanSekali(): void
    {
        if ($this->gagal++ === 0) {
            throw new RuntimeException('Deadlock found when trying to get lock; try restarting transaction');
        }
    }

    public function test_penjualan_dan_ubah_nota_dicoba_ulang_saat_database_saling_mengunci(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $barang = Product::factory()->create(['price' => 10000, 'stock' => 40, 'unit_type' => 'integer', 'is_active' => true]);
        Transaction::creating(fn () => $this->gagalkanSekali());
        Transaction::updating(fn () => $this->gagalkanSekali());

        $id = $this->postJson(route('pos.checkout'), ['items' => [['id' => $barang->id, 'qty' => 5]]])
            ->assertOk()->json('transaction.id');
        $this->assertSame([1, 2], [Transaction::count(), $this->gagal]);
        $this->assertEquals(35, $barang->fresh()->stock);

        $this->gagal = 0;
        $this->putJson(route('pos.update', $id), ['items' => [['id' => $barang->id, 'qty' => 2]]])->assertOk();
        $this->assertSame(2, $this->gagal);
        $this->assertEquals(38, $barang->fresh()->stock);
    }
}
