<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** term_synonyms (SDD 4.2): abbreviations and other names, e.g. SOB, HTN. */
class TermSynonym extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function term(): BelongsTo
    {
        return $this->belongsTo(MedicalTerm::class, 'term_id');
    }
}
