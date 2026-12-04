<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    private function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist'], true);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return match ($user->role) {
            'admin', 'receptionist' => true,
            'doctor'  => $user->doctor && $appointment->doctor_id === $user->doctor->id,
            'patient' => $user->patient && $appointment->patient_id === $user->patient->id,
            default   => false,
        };
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'patient'], true);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->isStaff($user);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->role === 'admin';
    }
    
    // Writing diagnosis, notes and prescription
    public function consult(User $user, Appointment $appointment): bool
    {
        return $user->role === 'doctor'
            && $user->doctor
            && $appointment->doctor_id === $user->doctor->id;
    }
}