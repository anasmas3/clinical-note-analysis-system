<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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

    const STATUS_LABELS = ['confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'completed' => 'Completed', 'no_show' => 'No-show'];

    /** Confirmed and not started yet. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', 'confirmed')->where(fn ($q) => $q
            ->whereDate('appt_date', '>', today())
            ->orWhere(fn ($q) => $q->whereDate('appt_date', today())->where('start_time', '>', now()->format('H:i:s'))));
    }

    /** Started already (or a day gone by). */
    public function scopePast(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->whereDate('appt_date', '<', today())
            ->orWhere(fn ($q) => $q->whereDate('appt_date', today())->where('start_time', '<=', now()->format('H:i:s'))));
    }

    public function startsAt(): Carbon
    {
        return $this->appt_date->copy()->setTimeFromTimeString($this->start_time);
    }

    /** "Sun 20 Dec 2026, 10:20" */
    public function when(): string
    {
        return $this->startsAt()->format('D j M Y, H:i');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status];
    }

    /** The patient's name, from the clinic record or else the account. */
    public function patientName(): string
    {
        return $this->patient?->fullName() ?? $this->patientUser?->full_name ?? 'Unknown patient';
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
