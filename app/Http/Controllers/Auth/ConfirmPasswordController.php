<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Asked before passkeys are managed, unless the user logged in recently. */
class ConfirmPasswordController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.confirm-password', ['hasPasskeys' => $request->user()->hasPasskeysEnabled()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|current_password'], ['password.current_password' => __('auth.password')]);
        $request->session()->passwordConfirmed();

        return redirect()->intended(route('account'));
    }
}
