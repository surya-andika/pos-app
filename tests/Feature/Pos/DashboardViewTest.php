<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_pos_render_dengan_panel_antrean_dan_modal_edit(): void
    {
        $user     = User::factory()->create();
        $customer = Customer::factory()->create();
        $product  = Product::factory()->create(['price' => 10000, 'stock' => 50]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-0001',
            'customer_id'    => $customer->id,
            'customer_name'  => $customer->name,
            'user_id'        => $user->id,
            'subtotal'       => 10000,
            'tax'            => 1100,
            'total'          => 11100,
            'payment_method' => 'cash',
            'paid_amount'    => 11100,
            'change_amount'  => 0,
            'status'         => 'paid',
            'queue_status'   => 'paid', // masih "sedang disiapkan"
        ]);
        $transaction->items()->create([
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'unit'         => $product->unit,
            'price'        => $product->price,
            'quantity'     => 1,
            'discount'     => 0,
            'subtotal'     => 10000,
        ]);

        $response = $this->actingAs($user)->get(route('pos.index'));

        $response->assertOk();
        $response->assertSee($transaction->invoice_number);
        $response->assertSee('Pesanan sedang disiapkan', false);
        $response->assertSee('Sudah diserahkan', false);
        $response->assertSee('queue-modal-data', false);
    }
}
