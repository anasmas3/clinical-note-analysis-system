<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * users (SDD 4.2). Account status follows the SDD state diagram (6.7):
 * pending_email -> pending_approval (staff) or active (patient) -> active <-> suspended.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_PENDING_EMAIL = 'pending_email';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    /** Labels shown on screen. */
    public const STATUS_LABELS = [
        self::STATUS_PENDING_EMAIL => 'Email not verified',
        self::STATUS_PENDING_APPROVAL => 'Waiting for approval',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_SUSPENDED => 'Suspended',
    ];

    /** FR-04: 5 wrong passwords in a row lock the account for 15 minutes. */
    public const MAX_FAILED_LOGINS = 5;
    public const LOCKOUT_MINUTES = 15;

    /** The SDD has created_at only. */
    const UPDATED_AT = null;

    /** The SDD names the password column password_hash. */
    protected $authPasswordName = 'password_hash';

    protected $fillable = [
        'role_id', 'full_name', 'email', 'phone', 'national_id', 'date_of_birth', 'password_hash', 'status',
    ];

    protected $hidden = ['password_hash', 'remember_token'];

    /** Every page needs the role, so load it with the user. */
    protected $with = ['role'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login' => 'datetime',
            'date_of_birth' => 'date',
            'created_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // ----- Roles (FR-07) -----

    public function roleName(): string
    {
        return $this->role->name;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleName(), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isPatient(): bool
    {
        return $this->hasRole(Role::PATIENT);
    }

    /** The name to greet the user by: "Dr. Sarah Mitchell" gives "Sarah", "James Rodriguez, RN" gives "James". */
    public function firstName(): string
    {
        $name = trim(preg_replace('/^Dr\.?\s+/i', '', explode(',', $this->full_name)[0]));

        return explode(' ', $name)[0] ?: $this->full_name;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim(preg_replace('/^Dr\.?\s+/i', '', $this->full_name)));

        return mb_strtoupper(collect($words)->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    // ----- Email verification (FR-02, FR-03) -----

    /**
     * Called by Laravel when the signed verification link is used.
     * Staff accounts then wait for an Admin; patient accounts become active.
     */
    public function markEmailAsVerified(): bool
    {
        $this->email_verified_at = $this->freshTimestamp();

        if ($this->status === self::STATUS_PENDING_EMAIL) {
            $this->status = $this->isPatient() ? self::STATUS_ACTIVE : self::STATUS_PENDING_APPROVAL;
        }

        return $this->save();
    }

    // ----- Lockout (FR-04) -----

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Counts a wrong password; returns true when this attempt locks the account. */
    public function recordFailedLogin(): bool
    {
        $this->failed_login_count++;

        if ($this->failed_login_count >= self::MAX_FAILED_LOGINS) {
            $this->failed_login_count = 0;
            $this->locked_until = now()->addMinutes(self::LOCKOUT_MINUTES);
            $this->save();

            return true;
        }

        $this->save();

        return false;
    }

    public function recordSuccessfulLogin(): void
    {
        $this->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login' => now(),
        ])->save();
    }

    public function clearLockout(): void
    {
        $this->forceFill(['failed_login_count' => 0, 'locked_until' => null])->save();
    }

    // ----- Admin actions (FR-03, FR-08) -----

    public function approve(): void
    {
        $this->update(['status' => self::STATUS_ACTIVE]);
    }

    public function suspend(): void
    {
        $this->update(['status' => self::STATUS_SUSPENDED]);
    }

    public function reactivate(): void
    {
        $this->update(['status' => self::STATUS_ACTIVE]);
    }
    /** The clinic record a patient account is linked to (FR-47), if any. */
    public function patientRecord(): HasOne
    {
        return $this->hasOne(Patient::class, 'user_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class, 'author_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class, 'doctor_id');
    }

    /** Appointments with this doctor. */
    public function doctorAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    /** Appointments this patient booked online. */
    public function bookedAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_user_id');
    }
}
