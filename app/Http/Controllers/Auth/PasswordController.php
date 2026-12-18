<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Change password from the profile page.
 */
class PasswordController extends Controller
{
    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update(['password_hash' => $validated['password']]);   // hashed by the model's cast

        $audit->log('update', $request->user());

        return back()->with('status', 'password-updated');
    }
}
