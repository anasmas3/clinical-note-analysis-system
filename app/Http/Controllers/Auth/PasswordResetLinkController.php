<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * "Forgot password" (FR-05). The reply is the same whether or not the email exists,
 * so nobody can use this page to find out who has an account.
 */
class PasswordResetLinkController extends Controller
{
    public const SENT_MESSAGE = 'If an account exists for that email address, we have sent a link to reset the password. The link is valid for 1 hour.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        return back()->with('status', self::SENT_MESSAGE);
    }
}
