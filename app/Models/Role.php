<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * roles (SDD 4.2): admin, doctor, nurse, patient.
 */
class Role extends Model
{
    public const ADMIN = 'admin';
    public const DOCTOR = 'doctor';
    public const NURSE = 'nurse';
    public const PATIENT = 'patient';

    /** Labels shown on screen. */
    public const LABELS = [
        self::ADMIN => 'Admin',
        self::DOCTOR => 'Doctor',
        self::NURSE => 'Nurse',
        self::PATIENT => 'Patient',
    ];

    const UPDATED_AT = null;

    protected $fillable = ['name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->name] ?? ucfirst($this->name);
    }

    public static function idFor(string $name): int
    {
        return static::where('name', $name)->value('id');
    }
}
