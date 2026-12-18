<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** doctor_schedules (SDD 4.2, final phase): weekly working hours (FR-48). */
class DoctorSchedule extends Model
{
    const UPDATED_AT = null;

    const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $guarded = ['id'];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week];
    }
}
