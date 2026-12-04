<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'department_id', 'specialization', 'phone', 'email'];

    public function user()         { return $this->belongsTo(User::class)->withTrashed(); }
    public function department()   { return $this->belongsTo(Department::class); }
    public function appointments() { return $this->hasMany(Appointment::class); }
}