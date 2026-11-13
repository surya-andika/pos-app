<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Debt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cicilan_mengubah_status_dari_open_ke_partial_ke_paid_dan_sinkron_total_debt_customer(): void
    {
        $customer = Customer::factory()->create(['total_debt' => 100000]);
        $debt = Debt::create([
            'customer_id'      => $customer->id,
            'original_amount'  => 100000,
            'paid_amount'      => 0,
            'remaining_amount' => 100000,
            'status'           => 'open',
        ]);

        // Cicilan pertama: sebagian
        $debt->receivePayment(40000);
        $debt->refresh();
        $customer->refresh();

        $this->assertEquals(40000, $debt->paid_amount);
        $this->assertEquals(60000, $debt->remaining_amount);
        $this->assertEquals('partial', $debt->status);
        $this->assertEquals(60000, $customer->total_debt);

        // Cicilan kedua: melunasi sisanya
        $debt->receivePayment(60000);
        $debt->refresh();
        $customer->refresh();

        $this->assertEquals(100000, $debt->paid_amount);
        $this->assertEquals(0, $debt->remaining_amount);
        $this->assertEquals('paid', $debt->status);
        $this->assertEquals(0, $customer->total_debt);
    }

    public function test_pembayaran_tidak_boleh_melebihi_sisa_utang(): void
    {
        $customer = Customer::factory()->create(['total_debt' => 50000]);
        $debt = Debt::create([
            'customer_id'      => $customer->id,
            'original_amount'  => 50000,
            'paid_amount'      => 0,
            'remaining_amount' => 50000,
            'status'           => 'open',
        ]);

        $payment = $debt->receivePayment(80000); // bayar lebih dari sisa utang

        $this->assertEquals(50000, $payment->amount); // di-clamp ke sisa utang
        $this->assertEquals(0, $debt->fresh()->remaining_amount);
        $this->assertEquals('paid', $debt->fresh()->status);
    }
}
