<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Sign-up (FR-01, FR-46). New accounts start as pending_email; Laravel then
 * emails a signed verification link (FR-02).
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['roles' => [Role::DOCTOR, Role::NURSE, Role::ADMIN, Role::PATIENT]]);
    }

    public function store(RegisterRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $isPatient = $data['role'] === Role::PATIENT;

        $user = User::create([
            'role_id' => Role::idFor($data['role']),
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],   // hashed by the model's cast
            'status' => User::STATUS_PENDING_EMAIL,
            'phone' => $isPatient ? $data['phone'] : null,
            'national_id' => $isPatient ? $data['national_id'] : null,
            'date_of_birth' => $isPatient ? $data['date_of_birth'] : null,
        ]);

        $audit->log('create', $user, $user->id);

        event(new Registered($user));   // sends the verification email

        // Logged in only so the "check your email" page can offer to resend the link.
        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
