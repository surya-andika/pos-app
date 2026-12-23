<?php

namespace Tests\Feature\Pos;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentitasTokoTest extends TestCase
{
    use RefreshDatabase;

    public function test_nama_toko_mengikuti_pengaturan(): void
    {
        config(['toko.nama' => 'Warung Uji', 'toko.inisial' => 'WU']);

        $this->get(route('login'))->assertOk()->assertSee('Warung Uji')->assertSee('WU');
        $this->actingAs(User::factory()->create())->get(route('pos.index'))->assertOk()->assertSee('Warung Uji');
    }

    public function test_kategori_kasir_mengikuti_barang_yang_masih_dijual(): void
    {
        Product::factory()->create(['category' => 'Alat Tulis', 'is_active' => true]);
        Product::factory()->create(['category' => 'Barang Lama', 'is_active' => false]);

        $kategori = $this->actingAs(User::factory()->create())->get(route('pos.index'))
            ->assertOk()->viewData('categories');

        $this->assertSame(['Semua', 'Alat Tulis'], array_column($kategori, 'label'));
    }
}
