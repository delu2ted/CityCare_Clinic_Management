<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return match ($user->role) {
            'admin', 'cashier' => true,
            'patient' => $user->patient && $payment->patient_id === $user->patient->id,
            default   => false,
        };
    }
}