<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Bug yang ditemukan di audit 24 Des 2026; tiap tes gagal kalau bug-nya kembali. */
class AuditFixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function barang(array $data = []): Product
    {
        return Product::factory()->create($data + ['price' => 10000, 'stock' => 40, 'unit_type' => 'integer', 'is_active' => true]);
    }

    private function jual(Product $barang, float $qty = 1, array $data = []): TestResponse
    {
        return $this->actingAs($this->admin)
            ->postJson(route('pos.checkout'), ['items' => [['id' => $barang->id, 'qty' => $qty]]] + $data);
    }

    private function ubahNota(int $id, Product $barang, float $qty, array $data = []): TestResponse
    {
        return $this->actingAs($this->admin)
            ->putJson(route('pos.update', $id), ['items' => [['id' => $barang->id, 'qty' => $qty]]] + $data);
    }

    private function simpanBarang(Product $barang, array $data): TestResponse
    {
        return $this->actingAs($this->admin)->put(route('inventory.update', $barang), $data + [
            'name' => $barang->name, 'price' => 12000, 'unit' => 'pcs', 'unit_type' => 'integer', 'min_stock' => 1,
        ]);
    }

    public function test_menyimpan_harga_tidak_menimpa_stok_yang_baru_terjual(): void
    {
        $barang = $this->barang();
        $this->jual($barang, 5)->assertOk();

        $this->simpanBarang($barang, ['stock' => 40, 'stock_awal' => 40])->assertSessionHasNoErrors();

        $this->assertEquals(35, $barang->fresh()->stock);
        $this->assertEquals(12000, $barang->fresh()->price);
    }

    public function test_ubah_stok_ditolak_kalau_stok_sudah_berubah_sejak_formulir_dibuka(): void
    {
        $barang = $this->barang();
        $this->jual($barang, 5)->assertOk();

        $this->simpanBarang($barang, ['stock' => 50, 'stock_awal' => 40])->assertSessionHasErrors('stock');
        $this->assertEquals(35, $barang->fresh()->stock);

        $this->simpanBarang($barang, ['stock' => 50, 'stock_awal' => 35])->assertSessionHasNoErrors();
        $this->assertEquals(50, $barang->fresh()->stock);
    }

    public function test_total_selalu_rupiah_utuh_sehingga_uang_pas_diterima(): void
    {
        $this->jual($this->barang(['price' => 1665]), 1, ['paid_amount' => 1848])
            ->assertOk()->assertJson(['has_debt' => false, 'transaction' => ['tax' => '183.00', 'total' => '1848.00']]);

        $this->jual($this->barang(['price' => 4501, 'unit_type' => 'decimal']), 0.37)
            ->assertOk()->assertJsonPath('transaction.subtotal', '1665.00');
    }

    public function test_ubah_nota_memakai_harga_di_nota_dan_harga_sekarang_untuk_barang_tambahan(): void
    {
        $lama = $this->barang();
        $tambahan = $this->barang(['price' => 2000]);
        $id = $this->jual($lama)->json('transaction.id');
        $lama->update(['price' => 15000]);

        $this->ubahNota($id, $lama, 1, ['paid_amount' => 11100])
            ->assertOk()->assertJsonPath('transaction.total', '11100.00');

        $this->actingAs($this->admin)->putJson(route('pos.update', $id), [
            'items' => [['id' => $lama->id, 'qty' => 1], ['id' => $tambahan->id, 'qty' => 1]],
        ])->assertOk()->assertJsonPath('transaction.subtotal', '12000.00');
        $this->assertSame(0, Debt::count());
    }

    public function test_piutang_tidak_bisa_dibayar_dua_kali_dari_data_yang_sudah_basi(): void
    {
        $piutang = Debt::create([
            'customer_id' => Customer::factory()->create()->id,
            'original_amount' => 100, 'remaining_amount' => 100, 'paid_amount' => 0, 'status' => 'open',
        ]);
        [$pertama, $kedua] = [Debt::find($piutang->id), Debt::find($piutang->id)];
        $pertama->receivePayment(100);

        try {
            $kedua->receivePayment(100);
            $this->fail('Pembayaran kedua seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $this->assertEquals(100, DebtPayment::sum('amount'));
    }

    public function test_piutang_pelanggan_yang_dihapus_tetap_bisa_dibuka(): void
    {
        $pelanggan = Customer::factory()->create(['name' => 'Budi']);
        $piutang = Debt::create([
            'customer_id' => $pelanggan->id,
            'original_amount' => 100, 'remaining_amount' => 0, 'paid_amount' => 100, 'status' => 'paid',
        ]);
        $pelanggan->delete();

        $this->actingAs($this->admin)->get(route('debt.index', ['status' => 'paid']))->assertOk()->assertSee('Budi');
        $this->get(route('debt.show', $piutang))->assertOk()->assertSee('Budi');
    }

    public function test_nomor_hp_pelanggan_yang_dihapus_bisa_dipakai_lagi(): void
    {
        $budi = Customer::factory()->create(['phone' => '0811']);
        $budi->delete();
        $this->jual($this->barang(), 1, ['paid_amount' => 0, 'customer_name' => 'Budi', 'customer_phone' => '0811'])->assertOk();
        $this->assertNotSoftDeleted($budi);

        $budi->fresh()->delete();
        $this->post(route('customer.store'), ['name' => 'budi baru', 'phone' => '0811'])->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($budi);
        $this->assertSame('Budi Baru', $budi->fresh()->name);
    }

    public function test_kasir_bisa_mencari_pelanggan_tapi_tidak_membuka_datanya(): void
    {
        $pelanggan = Customer::factory()->create(['name' => 'Budi']);
        $this->actingAs(User::factory()->create(['role' => 'cashier']));

        $this->getJson(route('customer.search', ['q' => 'budi']))->assertOk()->assertJsonPath('0.name', 'Budi');
        $this->getJson(route('customer.show', $pelanggan))->assertForbidden();
    }

    public function test_kelebihan_cicilan_harus_dikonfirmasi_lalu_dicatat_sebagai_pengembalian(): void
    {
        $pelanggan = Customer::factory()->create();
        $barang = $this->barang();
        $id = $this->jual($barang, 2, ['customer_id' => $pelanggan->id, 'paid_amount' => 0])->json('transaction.id');
        $piutang = Debt::sole();
        $piutang->receivePayment(20000);
        $data = ['customer_id' => $pelanggan->id, 'customer_name' => $pelanggan->name, 'paid_amount' => 0];

        $this->ubahNota($id, $barang, 1, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_refund');
        $this->assertEquals(22200, Transaction::find($id)->total);
        $this->assertEquals(38, $barang->fresh()->stock);

        $this->ubahNota($id, $barang, 1, $data + ['confirm_refund' => true])->assertOk();
        $piutang->refresh();
        $this->assertEquals([11100, 11100, 'paid'], [$piutang->original_amount, $piutang->paid_amount, $piutang->status]);
        $this->assertEquals(11100, $piutang->payments()->sum('amount'));
    }

    public function test_nota_berisi_barang_terhapus_tetap_bisa_diubah(): void
    {
        $barang = $this->barang();
        $id = $this->jual($barang, 3)->json('transaction.id');
        $barang->delete();

        $this->ubahNota($id, $barang, 1, ['note' => 'baru'])->assertOk()->assertJsonPath('transaction.note', 'baru');
        $this->assertEquals(39, Product::withTrashed()->find($barang->id)->stock);
    }

    public function test_barang_terhapus_tidak_bisa_ditambahkan_ke_nota(): void
    {
        $barang = $this->barang();
        $terhapus = $this->barang();
        $id = $this->jual($barang)->json('transaction.id');
        $terhapus->delete();

        $this->ubahNota($id, $terhapus, 1)->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertEquals(39, $barang->fresh()->stock);
    }

    public function test_jumlah_lebih_dari_dua_desimal_ditolak(): void
    {
        $barang = $this->barang(['unit_type' => 'decimal']);
        $this->jual($barang, 0.004)->assertUnprocessable();
        $id = $this->jual($barang, 0.25)->assertOk()->json('transaction.id');
        $this->ubahNota($id, $barang, 0.255)->assertUnprocessable();
        $this->assertEquals(39.75, $barang->fresh()->stock);
    }

    public function test_kasir_bisa_mencari_barang_dengan_kode(): void
    {
        $this->barang(['name' => 'Beras', 'sku' => 'ZZ-778']);
        $this->barang(['name' => 'Gula', 'sku' => 'ZZ-778-MATI', 'is_active' => false]);

        $hasil = $this->actingAs($this->admin)->get(route('pos.index', ['q' => 'ZZ-778']))->viewData('products');
        $this->assertSame(['Beras'], $hasil->pluck('name')->all());
    }

    public function test_total_belanja_pelanggan_lama_ikut_dihitung_ulang(): void
    {
        [$lama, $baru] = Customer::factory()->count(2)->create(['total_spent' => 0]);
        $barang = $this->barang();
        $id = $this->jual($barang, 1, ['customer_id' => $lama->id])->json('transaction.id');

        $this->ubahNota($id, $barang, 1, ['customer_id' => $baru->id, 'customer_name' => $baru->name])->assertOk();
        $this->assertEquals([0, 11100], [$lama->fresh()->total_spent, $baru->fresh()->total_spent]);

        $this->ubahNota($id, $barang, 1)->assertOk();
        $this->assertEquals(0, $baru->fresh()->total_spent);
    }

    public function test_struk_mengikuti_sisa_piutang(): void
    {
        $id = $this->jual($this->barang(), 1, ['customer_id' => Customer::factory()->create()->id, 'paid_amount' => 0])->json('transaction.id');
        $piutang = Debt::sole();

        $piutang->receivePayment(5000);
        $this->get(route('pos.print', $id))->assertSeeInOrder(['Cicilan', 'Rp 5.000', 'Belum dibayar', 'Rp 6.100']);

        $piutang->receivePayment(6100);
        $this->get(route('pos.print', $id))->assertSee('Rp 11.100')->assertDontSee('Belum dibayar');
    }

    public function test_tenggat_dari_kasir_dihitung_lewat_mulai_sehari_sesudahnya(): void
    {
        $data = ['customer_id' => Customer::factory()->create()->id, 'paid_amount' => 0];
        $this->jual($this->barang(), 1, $data + ['due_date' => today()->toDateString()])->assertUnprocessable();
        $this->jual($this->barang(), 1, $data + ['due_date' => today()->addWeek()->toDateString()])->assertOk();
        $piutang = Debt::sole();

        $this->travelTo(today()->addWeek()->setTime(15, 0));
        $this->assertFalse($piutang->isOverdue());
        $this->get(route('debt.index'))->assertSee('0 nota')->assertDontSee('badge-danger">Lewat tenggat', false);

        $this->travelTo(today()->addDay()->setTime(8, 0));
        $this->assertTrue($piutang->isOverdue());
        $this->get(route('debt.index'))->assertSee('1 nota')->assertSee('badge-danger">Lewat tenggat', false);
    }

    public function test_hanya_admin_yang_bisa_mengubah_tenggat_piutang_yang_belum_lunas(): void
    {
        $piutang = Debt::create([
            'customer_id' => Customer::factory()->create()->id,
            'original_amount' => 100, 'remaining_amount' => 100, 'paid_amount' => 0, 'status' => 'open',
        ]);
        $ubah = fn (User $user, ?string $tanggal) => $this->actingAs($user)->patch(route('debt.due-date', $piutang), ['due_date' => $tanggal]);
        $besok = today()->addDay()->toDateString();

        $ubah(User::factory()->create(['role' => 'cashier']), $besok);
        $this->assertNull($piutang->fresh()->due_date);

        $ubah($this->admin, today()->toDateString())->assertSessionHasErrors('due_date');
        $ubah($this->admin, $besok)->assertSessionHasNoErrors();
        $this->assertSame($besok, $piutang->fresh()->due_date->toDateString());

        $ubah($this->admin, null)->assertSessionHasNoErrors();
        $this->assertNull($piutang->fresh()->due_date);

        $piutang->receivePayment(100);
        $ubah($this->admin, $besok)->assertForbidden();
    }

    public function test_saringan_lewat_tenggat_hanya_menampilkan_yang_belum_lunas_dan_paling_lama_di_atas(): void
    {
        $buat = fn (string $nama, ?int $hari, string $status = 'open') => Debt::create([
            'customer_id' => Customer::factory()->create(['name' => $nama])->id, 'status' => $status,
            'original_amount' => 100, 'remaining_amount' => 100, 'paid_amount' => 0,
            'due_date' => $hari === null ? null : today()->addDays($hari),
        ]);
        $buat('Lama', -9);
        $buat('Baru', -1, 'partial');
        $buat('Lunas', -5, 'paid');
        $buat('Hari Ini', 0);
        $buat('Tanpa Tenggat', null);

        $halaman = $this->actingAs($this->admin)->get(route('debt.index', ['status' => 'overdue']))->assertOk()->assertSee('2 nota');
        $this->assertSame(['Lama', 'Baru'], $halaman->viewData('debts')->pluck('customer.name')->all());
    }
}
