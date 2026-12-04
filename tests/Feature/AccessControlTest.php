<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase, CreatesClinicData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();   // views use @vite; skip the manifest in tests
    }

    // ---------- Appointments ----------

    public function test_patient_can_view_own_appointment_but_not_someone_elses(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $bob = $this->makePatientUser();
        $aliceAppt = $this->makeAppointment($alice, $doctor, $dept, 10);
        $bobAppt = $this->makeAppointment($bob, $doctor, $dept, 11);

        $this->actingAs($alice)->get("/appointments/{$aliceAppt->id}")->assertOk();
        $this->actingAs($alice)->get("/appointments/{$bobAppt->id}")->assertForbidden();
    }

    public function test_patient_cannot_edit_update_or_delete_any_appointment(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $appt = $this->makeAppointment($alice, $doctor, $dept);

        $this->actingAs($alice)->get("/appointments/{$appt->id}/edit")->assertForbidden();
        $this->actingAs($alice)->put("/appointments/{$appt->id}", ['status' => 'completed'])->assertForbidden();
        $this->actingAs($alice)->delete("/appointments/{$appt->id}")->assertForbidden();
        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'status' => 'scheduled']);
    }

    public function test_doctor_cannot_view_another_doctors_appointment(): void
    {
        $dept = $this->makeDepartment();
        $doctorA = $this->makeDoctorUser($dept);
        $doctorB = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();
        $appt = $this->makeAppointment($patient, $doctorA, $dept);

        $this->actingAs($doctorA)->get("/appointments/{$appt->id}")->assertOk();
        $this->actingAs($doctorB)->get("/appointments/{$appt->id}")->assertForbidden();
    }

    public function test_only_the_assigned_doctor_can_open_or_save_a_consultation(): void
    {
        $dept = $this->makeDepartment();
        $doctorA = $this->makeDoctorUser($dept);
        $doctorB = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();
        $appt = $this->makeAppointment($patient, $doctorA, $dept);

        $payload = ['diagnosis' => 'x', 'status' => 'completed'];

        $this->actingAs($doctorA)->get("/appointments/{$appt->id}/consultation")->assertOk();
        $this->actingAs($doctorB)->get("/appointments/{$appt->id}/consultation")->assertForbidden();
        $this->actingAs($doctorB)->put("/appointments/{$appt->id}/consultation", $payload)->assertForbidden();
        $this->actingAs($patient)->put("/appointments/{$appt->id}/consultation", $payload)->assertForbidden();
        $this->actingAs($this->makeStaff('receptionist'))
            ->put("/appointments/{$appt->id}/consultation", $payload)->assertForbidden();
    }

    public function test_doctor_without_a_doctor_record_sees_no_appointments_and_no_server_error(): void
    {
        $dept = $this->makeDepartment();
        $realDoctor = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();
        $appt = $this->makeAppointment($patient, $realDoctor, $dept);

        $orphan = $this->makeStaff('doctor');   // role=doctor, no doctors row

        $this->actingAs($orphan)->get('/appointments')->assertOk()->assertDontSee($patient->name);
        $this->actingAs($orphan)->get("/appointments/{$appt->id}/consultation")->assertForbidden();
    }

    public function test_patient_booking_is_always_for_themselves(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $bob = $this->makePatientUser();
        $day = now()->addDay();

        $this->actingAs($alice)->post('/appointments', [
            'patient_id' => $bob->patient->id,            // attempt to book as Bob
            'department_id' => $dept->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => $day->toDateString(),
            'appointment_time' => '10:00',
            'amount' => 50000,
            'payment_method' => 'Cash',
        ]);

        $this->assertSame(1, Appointment::count());
        $this->assertSame($alice->patient->id, Appointment::first()->patient_id);
    }

    // ---------- Patients ----------

    public function test_patient_can_view_own_record_but_not_another_patients(): void
    {
        $alice = $this->makePatientUser();
        $bob = $this->makePatientUser();

        $this->actingAs($alice)->get("/patients/{$alice->patient->id}")->assertOk();
        $this->actingAs($alice)->get("/patients/{$bob->patient->id}")->assertForbidden();
    }

    public function test_doctor_can_view_only_patients_they_have_an_appointment_with(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $mine = $this->makePatientUser();
        $other = $this->makePatientUser();
        $this->makeAppointment($mine, $doctor, $dept);

        $this->actingAs($doctor)->get("/patients/{$mine->patient->id}")->assertOk();
        $this->actingAs($doctor)->get("/patients/{$other->patient->id}")->assertForbidden();
    }

    public function test_patient_search_is_staff_only(): void
    {
        $patient = $this->makePatientUser();

        $this->actingAs($patient)->getJson('/api/patients/search?q=07')->assertForbidden();
        $this->actingAs($this->makeStaff('cashier'))->getJson('/api/patients/search?q=07')->assertForbidden();
        $this->actingAs($this->makeStaff('receptionist'))->getJson('/api/patients/search?q=07')->assertOk();
    }

    public function test_cashier_and_patient_cannot_open_the_patient_list(): void
    {
        $this->actingAs($this->makeStaff('cashier'))->get('/patients')->assertForbidden();
        $this->actingAs($this->makePatientUser())->get('/patients')->assertForbidden();
    }

    // ---------- Payments ----------

    public function test_patient_can_view_own_payment_but_not_someone_elses(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $bob = $this->makePatientUser();
        $alicePay = $this->makePayment($this->makeAppointment($alice, $doctor, $dept, 10));
        $bobPay = $this->makePayment($this->makeAppointment($bob, $doctor, $dept, 11));

        $this->actingAs($alice)->get("/payments/{$alicePay->id}")->assertOk();
        $this->actingAs($alice)->get("/payments/{$bobPay->id}")->assertForbidden();
        $this->actingAs($this->makeStaff('cashier'))->get("/payments/{$bobPay->id}")->assertOk();
    }

    public function test_patient_cannot_receive_refund_or_void_payments(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $alice = $this->makePatientUser();
        $pay = $this->makePayment($this->makeAppointment($alice, $doctor, $dept));

        $this->actingAs($alice)->post("/payments/{$pay->id}/receive", ['received' => 1000, 'payment_method' => 'Cash'])->assertForbidden();
        $this->actingAs($alice)->post("/payments/{$pay->id}/refund", ['refund_reason' => 'x'])->assertForbidden();
        $this->actingAs($alice)->post("/payments/{$pay->id}/void", ['void_reason' => 'x'])->assertForbidden();

        $this->assertDatabaseHas('payments', ['id' => $pay->id, 'status' => 'pending']);
    }
}