<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

/**
 * "My Profile": name, email and password. Accounts are never deleted by their
 * owner; an Admin suspends them instead (SDD 4: users are deactivated, not deleted).
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;   // the new address must be verified again
        }

        $user->save();

        if ($user->email_verified_at === null) {
            $user->sendEmailVerificationNotification();
        }

        $audit->log('update', $user);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}
