<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    public $timestamps = false; // only created_at, set manually during seeding

    protected $fillable = [
        'mrn', 'name_hash', 'dob', 'gender', 'blood_type',
        'chronic_flag', 'vip_flag', 'created_at',
    ];

    protected $casts = [
        'dob' => 'date',
        'chronic_flag' => 'boolean',
        'vip_flag' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
