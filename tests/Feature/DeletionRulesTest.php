<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DeletionRulesTest extends TestCase
{
    use RefreshDatabase, CreatesClinicData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_receptionist_cannot_delete_a_patient(): void
    {
        $patient = $this->makePatientUser();

        $this->actingAs($this->makeStaff('receptionist'))
            ->delete("/patients/{$patient->patient->id}")->assertForbidden();

        $this->assertNotSoftDeleted('patients', ['id' => $patient->patient->id]);
    }

    public function test_admin_deletes_a_patient_but_history_survives(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();
        $appt = $this->makeAppointment($patient, $doctor, $dept);
        $appt->update(['status' => 'completed']);
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin)->delete("/patients/{$patient->patient->id}")->assertSessionDoesntHaveErrors();

        $this->assertSoftDeleted('patients', ['id' => $patient->patient->id]);
        $this->assertSoftDeleted('users', ['id' => $patient->id]);
        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'deleted_at' => null]);
        $this->actingAs($admin)->get("/appointments/{$appt->id}")->assertOk()->assertSee($patient->name);
    }

    public function test_patient_with_upcoming_appointment_cannot_be_deleted(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $patient = $this->makePatientUser();
        $this->makeAppointment($patient, $doctor, $dept);

        $this->actingAs($this->makeStaff('admin'))
            ->delete("/patients/{$patient->patient->id}")->assertSessionHas('error');

        $this->assertNotSoftDeleted('patients', ['id' => $patient->patient->id]);
    }

    public function test_doctor_with_upcoming_appointments_cannot_be_deleted(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $this->makeAppointment($this->makePatientUser(), $doctor, $dept);

        $this->actingAs($this->makeStaff('admin'))
            ->delete("/doctors/{$doctor->doctor->id}")->assertSessionHas('error');

        $this->assertNotSoftDeleted('doctors', ['id' => $doctor->doctor->id]);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['deactivated_at' => now()]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_mid_session(): void
    {
        $user = User::factory()->create(['deactivated_at' => now()]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_only_admin_can_delete_appointments(): void
    {
        $dept = $this->makeDepartment();
        $doctor = $this->makeDoctorUser($dept);
        $appt = $this->makeAppointment($this->makePatientUser(), $doctor, $dept);

        $this->actingAs($this->makeStaff('receptionist'))->delete("/appointments/{$appt->id}")->assertForbidden();
        $this->actingAs($this->makeStaff('admin'))->delete("/appointments/{$appt->id}");

        $this->assertSoftDeleted('appointments', ['id' => $appt->id]);
    }
}