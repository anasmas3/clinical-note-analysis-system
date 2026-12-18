<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** forum_threads (SDD 4.2). An attached note is shown anonymised. */
class ForumThread extends Model
{
    const UPDATED_AT = null;

    const STATUSES = ['open', 'locked', 'hidden'];

    protected $guarded = ['id'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function attachedNote(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'attached_note_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'thread_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ForumReport::class, 'thread_id');
    }
}
