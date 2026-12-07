<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister(Request $request)
    {
        $locale = $request->query('lang');

        return redirect()->route('login', $locale ? ['lang' => $locale] : []);
    }

    public function register(Request $request)
    {
        $key = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['username' => __('auth.rate_limit')])->withInput();
        }
        RateLimiter::hit($key, 60);
        $data = $request->validate([
            'username' => ['nullable', 'required_without:mobile', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'mobile' => ['nullable', 'required_without:username', 'string', 'max:30', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'username' => $data['username'] ?? null,
            'mobile' => $data['mobile'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        Auth::login($user);
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('auth.account_created'));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'identity_type' => ['required', 'string', 'in:mobile,email,username'],
            'identity' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $field = $data['identity_type'];
        $identity = $this->normalizeIdentity($field, $data['identity']);
        if ($identity === null) {
            throw ValidationException::withMessages(['identity' => __('auth.invalid_identity')]);
        }

        $key = 'login:'.$field.':'.Str::lower($identity).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['identity' => __('auth.rate_limit')])->onlyInput('identity');
        }

        $user = User::where($field, $identity)->first();
        if ($user && ! Auth::attempt([
            $field => $identity,
            'password' => $data['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['identity' => __('auth.invalid_credentials')])->onlyInput('identity');
        }

        if (! $user) {
            $user = User::create([
                $field => $identity,
                'password' => Hash::make($data['password']),
            ]);
            Auth::login($user, $request->boolean('remember'));
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function normalizeIdentity(string $type, string $identity): ?string
    {
        $identity = trim($identity);

        if ($type === 'email') {
            $identity = Str::lower($identity);

            return filter_var($identity, FILTER_VALIDATE_EMAIL) ? $identity : null;
        }

        if ($type === 'mobile') {
            $identity = strtr($identity, [
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ]);
            $identity = preg_replace('/[\s()-]+/', '', $identity) ?? '';

            return preg_match('/^\+[0-9]{7,20}$/', $identity) ? $identity : null;
        }

        return preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $identity) ? $identity : null;
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink(['email' => Str::lower(trim($data['email']))]);

        return redirect()->route('password.request')->with('status', 'auth.reset_link_sent');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset([
            ...$data,
            'email' => Str::lower(trim($data['email'])),
        ], function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password)])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', __('auth.password_reset'));
        }

        return back()->withErrors(['email' => 'auth.reset_failed'])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
