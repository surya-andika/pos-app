<?php

namespace Tests\Feature\Pos;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan toko (13 Nov 2026): nota yang sudah dibayar hanya boleh diubah oleh pemilik.
 * Kasir hanya boleh melihat, mencetak struk, dan menandai pesanan sudah diserahkan.
 */
class EditPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function nota(User $kasir, Product $barang): Transaction
    {
        $barang->decrement('stock', 2);

        $nota = Transaction::create([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-0001',
            'user_id'        => $kasir->id,
            'subtotal'       => 20000,
            'tax'            => 2200,
            'total'          => 22200,
            'payment_method' => 'cash',
            'paid_amount'    => 22200,
            'change_amount'  => 0,
            'status'         => 'paid',
            'queue_status'   => 'paid',
        ]);
        $nota->items()->create([
            'product_id'   => $barang->id,
            'product_name' => $barang->name,
            'unit'         => $barang->unit,
            'price'        => 10000,
            'quantity'     => 2,
            'discount'     => 0,
            'subtotal'     => 20000,
        ]);

        return $nota;
    }

    public function test_kasir_tidak_bisa_menyimpan_perubahan_nota_dan_stok_tidak_berubah(): void
    {
        $kasir  = User::factory()->create(['role' => 'cashier']);
        $barang = Product::factory()->create(['price' => 10000, 'stock' => 50]);
        $nota   = $this->nota($kasir, $barang);

        $this->actingAs($kasir)->putJson(route('pos.update', $nota), [
            'items'          => [['id' => $barang->id, 'qty' => 5]],
            'payment_method' => 'cash',
            'paid_amount'    => 55500,
        ])->assertForbidden()->assertJson(['success' => false]);

        $this->assertSame(48.0, (float) $barang->fresh()->stock);
        $this->assertSame(2.0, (float) $nota->items()->first()->quantity);
        $this->assertSame(22200.0, (float) $nota->fresh()->total);
    }

    public function test_kasir_yang_membuka_halaman_ubah_nota_dialihkan_ke_kasir_dengan_pesan(): void
    {
        $kasir = User::factory()->create(['role' => 'cashier']);
        $nota  = $this->nota($kasir, Product::factory()->create(['price' => 10000, 'stock' => 50]));

        $this->actingAs($kasir)->get(route('pos.edit', $nota))
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('error', 'Bagian ini khusus pemilik toko.');
    }

    public function test_pemilik_bisa_membuka_halaman_ubah_nota(): void
    {
        $pemilik = User::factory()->create(['role' => 'admin']);
        $nota    = $this->nota($pemilik, Product::factory()->create(['price' => 10000, 'stock' => 50]));

        $this->actingAs($pemilik)->get(route('pos.edit', $nota))->assertOk()->assertSee('Simpan perubahan');
    }

    public function test_jendela_pesanan_hanya_bisa_dilihat_oleh_kasir(): void
    {
        $kasir = User::factory()->create(['role' => 'cashier']);
        $this->nota($kasir, Product::factory()->create(['price' => 10000, 'stock' => 50]));

        $this->actingAs($kasir)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Rincian pesanan')
            ->assertDontSee('Simpan perubahan');
    }

    public function test_jendela_pesanan_bisa_diubah_oleh_pemilik(): void
    {
        $pemilik = User::factory()->create(['role' => 'admin']);
        $this->nota($pemilik, Product::factory()->create(['price' => 10000, 'stock' => 50]));

        $this->actingAs($pemilik)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Ubah pesanan')
            ->assertSee('Simpan perubahan');
    }
}
