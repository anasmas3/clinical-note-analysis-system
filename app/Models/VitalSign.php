<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** vital_signs (SDD 4.2): from a note, or entered directly by a nurse (note_id NULL). */
class VitalSign extends Model
{
    const UPDATED_AT = null;

    const TYPES = ['bp', 'hr', 'temp', 'spo2', 'rr', 'glucose'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_abnormal' => 'boolean', 'recorded_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'note_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
