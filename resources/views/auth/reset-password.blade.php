@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-8"><p class="text-sm font-medium text-emerald-700">{{ __('auth.reset.eyebrow') }}</p><h1 class="mt-2 text-3xl font-bold">{{ __('auth.reset.title') }}</h1></div>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="reset-email" class="mb-1 block text-sm font-medium">{{ __('auth.email') }}</label><input id="reset-email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"></div>
        <div><label for="reset-password" class="mb-1 block text-sm font-medium">{{ __('auth.password') }}</label><input id="reset-password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        <div><label for="reset-password-confirmation" class="mb-1 block text-sm font-medium">{{ __('auth.password_confirmation') }}</label><input id="reset-password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
        @if ($errors->any())<p class="text-sm text-rose-700" role="alert">{{ __('auth.reset_failed') }}</p>@endif
        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('auth.reset.submit') }}</button>
    </form>
</div>
@endsection
