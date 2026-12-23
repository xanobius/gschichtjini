<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** Invitations and password resets are the same flow with different tokens and wording. */
class PasswordController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);

        try {
            Password::broker('users')->sendResetLink(['email' => strtolower($request->input('email'))]);
        } catch (Throwable $e) {
            report($e);
        }

        // Same answer whether or not the address exists.
        return back()->with('status', __('app.auth.reset_sent'));
    }

    public function reset(Request $request, string $token): View
    {
        return $this->form($request, $token, 'reset', route('password.update'));
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->setPassword($request, 'users');
    }

    public function invitation(Request $request, string $token): View
    {
        return $this->form($request, $token, 'invitation', route('invitation.accept'));
    }

    public function accept(Request $request): RedirectResponse
    {
        return $this->setPassword($request, 'invitations');
    }

    private function form(Request $request, string $token, string $kind, string $action): View
    {
        return view('auth.set-password', [
            'token' => $token,
            'email' => (string) $request->query('email'),
            'kind' => $kind,
            'action' => $action,
        ]);
    }

    private function setPassword(Request $request, string $broker): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $data['email'] = strtolower($data['email']);

        $status = Password::broker($broker)->reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // The link arrived by email, so the address is confirmed.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            Auth::login($user, remember: true);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($broker === 'invitations' ? 'app.auth.invitation_invalid' : 'passwords.token'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('library');
    }
}
