<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** alerts (SDD 4.2, rules in 5.3). Open until acknowledged (FR-32). */
class Alert extends Model
{
    const UPDATED_AT = null;

    const TYPES = ['high_bp', 'low_spo2', 'fever', 'abnormal_hr', 'drug_allergy', 'critical_term'];
    const SEVERITIES = ['low', 'medium', 'high'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime'];
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('acknowledged_at');
    }

    /** High first, then medium, then low; newest first within each (FR-32). */
    public function scopeMostSevereFirst(Builder $query): void
    {
        $query->orderByRaw("CASE severity WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")->latest('id');
    }

    public function isOpen(): bool
    {
        return $this->acknowledged_at === null;
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'note_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
