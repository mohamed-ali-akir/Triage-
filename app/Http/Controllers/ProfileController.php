<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            // Secret generated, but no valid code entered yet.
            'twoFactorPending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            // The recovery codes log in without the phone: like Fortify's own route for them, they are
            // shown only after the password was typed again recently, not to anyone at an open session.
            'recoveryCodesVisible' => $this->passwordRecentlyConfirmed($request),
        ]);
    }

    /**
     * Reached through the password.confirm middleware: once the password is confirmed,
     * back to the profile, where the recovery codes are now displayed.
     */
    public function recoveryCodes(): RedirectResponse
    {
        return to_route('profile.show');
    }

    private function passwordRecentlyConfirmed(Request $request): bool
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return time() - $confirmedAt < (int) config('auth.password_timeout', 10800);
    }
}
