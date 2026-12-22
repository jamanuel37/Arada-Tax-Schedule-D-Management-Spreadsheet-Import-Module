<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create()
    {
        return view('scheduleD.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:191'], 'password' => ['required', 'string', 'max:255']]);
        if (!Auth::attempt($credentials + ['status' => 'active'])) {
            throw ValidationException::withMessages(['email' => 'Unable to sign in with those credentials.']);
        }
        $user = $request->user();
        if (!$user->hasVerifiedEmail() || $user->customer?->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'This account is not approved for access.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('schedule-d.index'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
