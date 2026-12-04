<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    // amount_paid, paid_at, recorded_by, voided_at are set only through the methods below
    protected $fillable = ['appointment_id', 'patient_id', 'amount', 'payment_method', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',   // the amount DUE
            'amount_paid' => 'decimal:2',
            'paid_at'     => 'datetime',
            'voided_at'   => 'datetime',
        ];
    }

    public function appointment() { return $this->belongsTo(Appointment::class)->withTrashed(); }
    public function patient()     { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function recorder()    { return $this->belongsTo(User::class, 'recorded_by')->withTrashed(); }

    public function scopeActive($query) { return $query->whereNull('voided_at'); }

    public function getBalanceAttribute(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->amount_paid, 2));
    }

    /** Can more money still be received? */
    public function isOpen(): bool
    {
        return $this->voided_at === null && $this->status !== 'refunded' && $this->balance > 0;
    }

    public function receive(float $received, string $method, int $userId): void
    {
        $paid = round((float) $this->amount_paid + $received, 2);

        $this->forceFill([
            'amount_paid'    => $paid,
            'payment_method' => $method,
            'status'         => $paid >= (float) $this->amount - 0.001 ? 'paid' : 'partially_paid',
            'paid_at'        => now(),
            'recorded_by'    => $userId,
        ])->save();
    }

    public function markRefunded(string $reason, int $userId): void
    {
        $this->forceFill([
            'status'      => 'refunded',
            'recorded_by' => $userId,
            'notes'       => trim($this->notes."\nRefunded: ".$reason),
        ])->save();
    }

    public function markVoid(string $reason, int $userId): void
    {
        $this->forceFill([
            'voided_at'   => now(),
            'void_reason' => $reason,
            'recorded_by' => $userId,
        ])->save();
    }
}