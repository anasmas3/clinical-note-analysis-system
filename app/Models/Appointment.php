<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * appointments (SDD 4.2, final phase).
 * A live booking has slot_lock 1; cancelling sets it to NULL so the slot frees up (FR-53).
 */
class Appointment extends Model
{
    const UPDATED_AT = null;

    const STATUSES = ['confirmed', 'cancelled', 'completed', 'no_show'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['appt_date' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function patientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_user_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }
}
