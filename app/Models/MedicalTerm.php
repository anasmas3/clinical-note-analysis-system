<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** medical_terms (SDD 4.2): the dictionary the analysis engine matches against. */
class MedicalTerm extends Model
{
    const UPDATED_AT = null;

    const CATEGORIES = ['symptom', 'diagnosis', 'medication', 'procedure', 'body_part'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_critical' => 'boolean'];
    }

    public function synonyms(): HasMany
    {
        return $this->hasMany(TermSynonym::class, 'term_id');
    }

    public function entities(): HasMany
    {
        return $this->hasMany(ExtractedEntity::class, 'term_id');
    }
}
