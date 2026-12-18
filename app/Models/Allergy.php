<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** allergies (SDD 4.2). */
class Allergy extends Model
{
    const UPDATED_AT = null;

    const SEVERITIES = ['mild', 'moderate', 'severe'];

    protected $guarded = ['id'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
