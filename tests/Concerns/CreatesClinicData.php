<?php

namespace Tests\Concerns;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;

trait CreatesClinicData
{
    protected function makeDepartment(): Department
    {
        return Department::create(['name' => 'General Medicine '.uniqid(), 'description' => 'Test']);
    }

    protected function makeDoctorUser(Department $dept): User
    {
        $user = User::factory()->create(['role' => 'doctor']);
        Doctor::create([
            'user_id' => $user->id, 'department_id' => $dept->id,
            'specialization' => 'GP', 'phone' => '0700000000',
        ]);
        return $user->fresh();
    }

    protected function makePatientUser(): User
    {
        $user = User::factory()->create(['role' => 'patient']);
        Patient::create(['user_id' => $user->id, 'phone' => '07'.random_int(10000000, 99999999)]);
        return $user->fresh();
    }

    protected function makeStaff(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function makeAppointment(User $patientUser, User $doctorUser, Department $dept, int $hour = 10): Appointment
    {
        return Appointment::create([
            'patient_id' => $patientUser->patient->id,
            'doctor_id' => $doctorUser->doctor->id,
            'department_id' => $dept->id,
            'appointment_time' => now()->addDay()->setTime($hour, 0),
            'status' => 'scheduled',
        ]);
    }

    protected function makePayment(Appointment $appt): Payment
    {
        return Payment::create([
            'appointment_id' => $appt->id,
            'patient_id' => $appt->patient_id,
            'amount' => 50000,
            'payment_method' => 'Cash',
            'status' => 'pending',
        ]);
    }
}