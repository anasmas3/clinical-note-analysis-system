<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** analysis_feedback (SDD 4.2): one rating per user per note (FR-34). */
class AnalysisFeedback extends Model
{
    const UPDATED_AT = null;

    protected $table = 'analysis_feedback';

    protected $guarded = ['id'];

    public function note(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'note_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
