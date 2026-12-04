<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase, CreatesClinicData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload($dept, $doctorUser, string $time = '10:00', array $override = []): array
    {
        return array_merge([
            'department_id'    => $dept->id,
            'doctor_id'        => $doctorUser?->doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => $time,
            'payment_method'   => 'Cash',
        ], $override);
    }

    public function test_fee_comes_from_the_department_not_the_request(): void
    {
        $dept = $this->makeDepartment();
        $dept->update(['consultation_fee' => 80000]);
        $doctor = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();

        $this->actingAs($patient)->post('/appointments', $this->payload($dept, $doctor, '10:00', ['amount' => 1]));

        $this->assertEquals(80000, (float) Payment::firstOrFail()->amount);
    }

    public function test_times_outside_clinic_hours_are_rejected(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($dept, $doctor, '03:00'))
            ->assertSessionHasErrors('appointment_time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_times_off_the_slot_grid_are_rejected(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($dept, $doctor, '10:15'))
            ->assertSessionHasErrors('appointment_time');
    }

    public function test_same_doctor_same_slot_is_rejected(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $this->makeAppointment($this->makePatientUser(), $doctor, $dept, 10);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($dept, $doctor, '10:00'))
            ->assertSessionHasErrors('appointment_time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_a_cancelled_slot_can_be_rebooked(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $old = $this->makeAppointment($this->makePatientUser(), $doctor, $dept, 10);
        $old->update(['status' => 'cancelled']);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($dept, $doctor, '10:00'))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(2, Appointment::count());   // used to throw a QueryException
    }

    public function test_card_is_not_an_accepted_payment_method(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($dept, $doctor, '10:00', ['payment_method' => 'Card']))
            ->assertSessionHasErrors('payment_method');
    }

    public function test_doctor_must_belong_to_the_chosen_department(): void
    {
        $deptA = $this->makeDepartment();
        $deptB = $this->makeDepartment();
        $doctorInB = $this->makeDoctorUser($deptB);

        $this->actingAs($this->makePatientUser())
            ->post('/appointments', $this->payload($deptA, $doctorInB))
            ->assertSessionHasErrors('doctor_id');
    }

    public function test_a_patient_cannot_hold_two_appointments_at_the_same_time(): void
    {
        $dept = $this->makeDepartment();
        $doctorA = $this->makeDoctorUser($dept);
        $doctorB = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $this->makeAppointment($alice, $doctorA, $dept, 10);

        $this->actingAs($alice)
            ->post('/appointments', $this->payload($dept, $doctorB, '10:00'))
            ->assertSessionHasErrors('appointment_time');
    }
}