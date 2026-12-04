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

    public function receive(User $user, Payment $payment): bool
    {
        return in_array($user->role, ['admin', 'cashier'], true);
    }

    public function refund(User $user, Payment $payment): bool
    {
        return $user->role === 'admin';
    }

    public function voidPayment(User $user, Payment $payment): bool
    {
        return $user->role === 'admin';
    }
}