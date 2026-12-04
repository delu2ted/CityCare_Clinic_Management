<?php

namespace Tests\Feature;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase, CreatesClinicData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function openPayment(): Payment
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);

        return $this->makePayment($this->makeAppointment($this->makePatientUser(), $doctor, $dept));   // due: 50,000
    }

    private function receive($user, Payment $pay, int $amount)
    {
        return $this->actingAs($user)->post("/payments/{$pay->id}/receive", [
            'received' => $amount, 'payment_method' => 'Cash',
        ]);
    }

    public function test_partial_then_full_payment(): void
    {
        $pay = $this->openPayment();
        $cashier = $this->makeStaff('cashier');

        $this->receive($cashier, $pay, 20000)->assertSessionDoesntHaveErrors();
        $pay->refresh();
        $this->assertSame('partially_paid', $pay->status);
        $this->assertEquals(20000, (float) $pay->amount_paid);

        $this->receive($cashier, $pay, 30000)->assertSessionDoesntHaveErrors();
        $pay->refresh();
        $this->assertSame('paid', $pay->status);
        $this->assertNotNull($pay->paid_at);
        $this->assertSame($cashier->id, $pay->recorded_by);
    }

    public function test_cannot_receive_more_than_the_balance(): void
    {
        $pay = $this->openPayment();

        $this->receive($this->makeStaff('cashier'), $pay, 60000)->assertSessionHasErrors('received');

        $this->assertEquals(0, (float) $pay->fresh()->amount_paid);
    }

    public function test_only_admin_can_refund(): void
    {
        $pay = $this->openPayment();
        $cashier = $this->makeStaff('cashier');
        $admin = $this->makeStaff('admin');
        $this->receive($cashier, $pay, 50000);

        $this->actingAs($cashier)->post("/payments/{$pay->id}/refund", ['refund_reason' => 'x'])->assertForbidden();
        $this->actingAs($admin)->post("/payments/{$pay->id}/refund", ['refund_reason' => 'Duplicate charge'])
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('refunded', $pay->fresh()->status);
    }

    public function test_unpaid_payment_can_be_voided_but_not_after_money_is_received(): void
    {
        $unpaid = $this->openPayment();
        $partial = $this->openPayment();
        $admin = $this->makeStaff('admin');
        $this->receive($this->makeStaff('cashier'), $partial, 10000);

        $this->actingAs($admin)->post("/payments/{$unpaid->id}/void", ['void_reason' => 'Booked in error'])
            ->assertSessionDoesntHaveErrors();
        $this->actingAs($admin)->post("/payments/{$partial->id}/void", ['void_reason' => 'oops'])
            ->assertSessionHasErrors('void_reason');

        $this->assertNotNull($unpaid->fresh()->voided_at);
        $this->assertNull($partial->fresh()->voided_at);
    }

    public function test_patient_can_view_own_payment_page(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $pay = $this->makePayment($this->makeAppointment($alice, $doctor, $dept));

        $this->actingAs($alice)->get("/payments/{$pay->id}")->assertOk();
    }
}