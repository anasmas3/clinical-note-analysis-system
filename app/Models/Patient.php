<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * patients (SDD 4.2): a clinic record. A patient's own account (users row)
 * links to it once the clinic checks their national ID card (FR-47).
 */
class Patient extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'created_at' => 'datetime'];
    }

    /** A new, unused 6-digit MRN, e.g. 111364 (SDD 4.2). */
    public static function newMrn(): string
    {
        do {
            $mrn = (string) random_int(100000, 999999);
        } while (static::where('mrn', $mrn)->exists());

        return $mrn;
    }

    /** Patient list and search: an MRN, or words that each match the first or last name. */
    public function scopeSearch(Builder $query, string $text): void
    {
        $query->where(function (Builder $query) use ($text) {
            $query->where('mrn', 'like', "%$text%")->orWhere(function (Builder $names) use ($text) {
                foreach (preg_split('/\s+/', trim($text)) as $word) {
                    $names->where(fn ($w) => $w->where('first_name', 'like', "%$word%")->orWhere('last_name', 'like', "%$word%"));
                }
            });
        });
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function age(): int
    {
        return $this->date_of_birth->age;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(Allergy::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
