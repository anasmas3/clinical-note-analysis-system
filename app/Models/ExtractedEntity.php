<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** extracted_entities (SDD 4.2): one finding in a note, with its position for highlighting. */
class ExtractedEntity extends Model
{
    const UPDATED_AT = null;

    const CATEGORIES = ['symptom', 'diagnosis', 'medication', 'vital', 'procedure', 'body_part', 'treatment_plan', 'history'];
    const SECTIONS = ['history', 'medications', 'exam', 'assessment', 'plan', 'none'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_negated' => 'boolean', 'confidence' => 'float'];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'note_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(MedicalTerm::class, 'term_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
