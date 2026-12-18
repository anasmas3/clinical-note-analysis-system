<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * clinical_notes (SDD 4.2). Status goes draft -> analyzed -> reviewed, or failed
 * when analysis throws (FR-19). Deleting a note deletes its files and results.
 */
class ClinicalNote extends Model
{
    const STATUS_DRAFT = 'draft';
    const STATUS_ANALYZED = 'analyzed';
    const STATUS_REVIEWED = 'reviewed';
    const STATUS_FAILED = 'failed';

    const TYPES = ['progress', 'admission', 'discharge', 'nursing'];

    protected $guarded = ['id'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(NoteFile::class, 'note_id');
    }

    public function entities(): HasMany
    {
        return $this->hasMany(ExtractedEntity::class, 'note_id');
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class, 'note_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'note_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(AnalysisFeedback::class, 'note_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(ClinicianObservation::class, 'note_id');
    }
}
