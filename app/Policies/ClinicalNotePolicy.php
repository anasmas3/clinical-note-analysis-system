<?php

namespace App\Policies;

use App\Models\ClinicalNote;
use App\Models\User;

/**
 * Who may change a note (SDD 8.2). Doctors and Nurses can open every note
 * (the routes check the role); only the author or a Doctor can edit it, and
 * only a Doctor reviews it (FR-31).
 */
class ClinicalNotePolicy
{
    public function update(User $user, ClinicalNote $note): bool
    {
        return $note->author_id === $user->id || $user->hasRole('doctor');
    }

    public function review(User $user, ClinicalNote $note): bool
    {
        return $user->hasRole('doctor');
    }
}
