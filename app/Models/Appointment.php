<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id', 'doctor_id', 'department_id',
        'appointment_time', 'status', 'notes',
        'diagnosis', 'consultation_notes', 'prescription',
    ];

    protected $casts = ['appointment_time' => 'datetime'];

    public function patient()    { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function doctor()     { return $this->belongsTo(Doctor::class)->withTrashed(); }
    public function department() { return $this->belongsTo(Department::class); }
    public function payment()    { return $this->hasOne(Payment::class); }
}