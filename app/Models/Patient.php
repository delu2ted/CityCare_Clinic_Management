<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'phone', 'emergency_contact', 'emergency_phone',
        'date_of_birth', 'blood_group', 'medical_history',
    ];

    public function user()         { return $this->belongsTo(User::class)->withTrashed(); }
    public function appointments() { return $this->hasMany(Appointment::class); }
    public function payments()     { return $this->hasMany(Payment::class); }
}