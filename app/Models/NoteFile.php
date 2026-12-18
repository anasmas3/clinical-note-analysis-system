<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** note_files (SDD 4.2): an uploaded file, stored on the private disk. */
class NoteFile extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ocr_used' => 'boolean', 'ocr_confidence' => 'float'];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'note_id');
    }
}
