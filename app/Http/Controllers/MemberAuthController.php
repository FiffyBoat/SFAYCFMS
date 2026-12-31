<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class MemberAuthController extends Controller
{
    public function create(): View
    {
        return view('auth.member-login');
    }

    public function forgot(): View
    {
        return view('auth.member-forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);
        $user = User::query()->where('email', $validated['email'])->where('is_active', true)->whereNotNull('member_id')->first();

        if ($user !== null) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', 'If an active member account exists for that email, a password reset link has been sent.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.member-reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'string', 'min:12'],
        ]);

        $status = Password::reset($validated, function (User $user, string $password): void {
            if ($user->is_active && $user->member_id !== null) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('member.login')->with('status', 'Your password has been reset. You can now sign in.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], false)) {
            return back()->withErrors(['email' => 'Those credentials do not match an active member account.'])->onlyInput('email');
        }

        if ($request->user()->member_id === null) {
            Auth::logout();

            return back()->withErrors(['email' => 'This account is not linked to a member profile.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'string', 'min:12'],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return redirect()->route('portal.dashboard')->with('status', 'Your password has been changed successfully.');
    }
}
