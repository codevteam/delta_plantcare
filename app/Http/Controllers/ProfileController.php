<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'mobile' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9۰-۹٠-٩()\s-]{7,30}$/', Rule::unique('users', 'mobile')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $data['name'] = filled($data['name'] ?? null) ? trim($data['name']) : null;
        $data['username'] = filled($data['username'] ?? null) ? trim($data['username']) : null;
        $data['mobile'] = filled($data['mobile'] ?? null) ? preg_replace('/[\s()-]+/', '', strtr(trim($data['mobile']), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ])) : null;
        $data['email'] = filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null;
        $user->forceFill($data)->save();

        return redirect()->route('profile.edit')->with('success', __('auth.profile_updated'));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('success', __('auth.password_updated'));
    }
}
