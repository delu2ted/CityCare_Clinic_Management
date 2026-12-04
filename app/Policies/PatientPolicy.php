<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function view(User $user, Patient $patient): bool
    {
        return match ($user->role) {
            'admin', 'receptionist' => true,
            // Doctors only see patients they have an appointment with
            'doctor'  => $user->doctor && Appointment::where('doctor_id', $user->doctor->id)
                            ->where('patient_id', $patient->id)->exists(),
            'patient' => $user->patient && $user->patient->id === $patient->id,
            default   => false,
        };
    }
}