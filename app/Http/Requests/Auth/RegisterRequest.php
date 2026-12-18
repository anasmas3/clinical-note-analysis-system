<?php

namespace App\Http\Requests\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Sign-up form (FR-01 for staff, FR-46 for patients).
 * The password rule (8+ characters, letters and digits) is set once in AppServiceProvider.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatient = $this->input('role') === Role::PATIENT;

        return [
            'role' => ['required', Rule::in([Role::DOCTOR, Role::NURSE, Role::ADMIN, Role::PATIENT])],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],

            // Patients only (FR-46)
            'phone' => [Rule::requiredIf($isPatient), 'nullable', 'string', 'max:20'],
            'national_id' => [Rule::requiredIf($isPatient), 'nullable', 'digits:14', Rule::unique(User::class)],
            'date_of_birth' => [Rule::requiredIf($isPatient), 'nullable', 'date', 'before:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'national_id.digits' => 'The national ID must be exactly 14 digits.',
            'national_id.unique' => 'An account with this national ID already exists.',
        ];
    }
}
