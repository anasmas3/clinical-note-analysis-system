<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test users. Default: an active, verified Doctor whose password is "password".
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role_id' => fn () => Role::idFor(Role::DOCTOR),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'status' => User::STATUS_ACTIVE,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn () => ['role_id' => Role::idFor($role)]);
    }

    public function admin(): static
    {
        return $this->role(Role::ADMIN);
    }

    public function nurse(): static
    {
        return $this->role(Role::NURSE);
    }

    public function patient(): static
    {
        return $this->role(Role::PATIENT)->state(fn () => [
            'phone' => '01000000000',
            'national_id' => fake()->unique()->numerify('##############'),
            'date_of_birth' => '1990-05-05',
        ]);
    }

    /** Signed up but has not used the email link yet. */
    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
            'status' => User::STATUS_PENDING_EMAIL,
        ]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_PENDING_APPROVAL]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_SUSPENDED]);
    }
}
