<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** "Remember me" keeps a user signed in for at most a week. */
    private const REMEMBER_MINUTES = 60 * 24 * 7;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::transliterate(Str::lower($credentials['email']));
        // Per account and address: 5 failures a minute. Per account from anywhere: 10 failures in 15 minutes.
        $limits = [$email.'|'.$request->ip() => [5, 60], 'login-account|'.$email => [10, 900]];

        foreach ($limits as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        Auth::guard('web')->setRememberDuration(self::REMEMBER_MINUTES);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            foreach ($limits as $key => [, $decaySeconds]) {
                RateLimiter::hit($key, $decaySeconds);
            }

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::clear($key);
        }
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        activity('auth')->causedBy($request->user())->log('login');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($request->user()) {
            activity('auth')->causedBy($request->user())->log('logout');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
