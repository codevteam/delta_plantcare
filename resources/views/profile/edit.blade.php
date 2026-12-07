@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <p class="text-sm font-medium text-emerald-700">{{ __('auth.profile.eyebrow') }}</p>
        <h1 class="mt-1 text-3xl font-bold">{{ __('auth.profile.title') }}</h1>
        <p class="mt-2 text-stone-500">{{ __('auth.profile.subtitle') }}</p>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-6 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><h2 class="font-semibold">{{ __('auth.profile.details') }}</h2></div>
        <div><label for="profile-name" class="mb-1 block text-sm font-medium">{{ __('auth.name') }}</label><input id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" autocomplete="name"></div>
        <div><label for="profile-username" class="mb-1 block text-sm font-medium">{{ __('auth.username') }}</label><input id="profile-username" name="username" value="{{ old('username', $user->username) }}" maxlength="50" autocomplete="username"></div>
        <div><label for="profile-mobile" class="mb-1 block text-sm font-medium">{{ __('auth.mobile') }}</label><input id="profile-mobile" name="mobile" value="{{ old('mobile', $user->mobile) }}" maxlength="30" inputmode="tel" autocomplete="tel"></div>
        <div><label for="profile-email" class="mb-1 block text-sm font-medium">{{ __('auth.email') }}</label><input id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email"></div>
        <div class="sm:col-span-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('auth.profile.save') }}</button></div>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 rounded-xl border border-stone-200 bg-white p-6">
        @csrf
        <div><h2 class="font-semibold">{{ __('auth.profile.change_password') }}</h2><p class="mt-1 text-sm text-stone-500">{{ __('auth.profile.change_password_hint') }}</p></div>
        <div><label for="current-password" class="mb-1 block text-sm font-medium">{{ __('auth.current_password') }}</label><input id="current-password" name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label for="new-password" class="mb-1 block text-sm font-medium">{{ __('auth.password') }}</label><input id="new-password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
            <div><label for="new-password-confirmation" class="mb-1 block text-sm font-medium">{{ __('auth.password_confirmation') }}</label><input id="new-password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
        </div>
        <button type="submit" class="rounded-lg border border-stone-300 px-4 py-2.5 font-semibold text-stone-700">{{ __('auth.profile.update_password') }}</button>
    </form>
</div>
@endsection
