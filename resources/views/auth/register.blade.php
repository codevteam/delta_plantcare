@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-8"><p class="text-sm font-medium text-emerald-700">{{ __('auth.register.eyebrow') }}</p><h1 class="mt-2 text-3xl font-bold">{{ __('auth.register.title') }}</h1><p class="mt-2 text-stone-600">{{ __('auth.register.subtitle') }}</p></div>
    <form method="POST" action="{{ route('register.store') }}" class="space-y-5 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        <div><label for="username" class="mb-1 block text-sm font-medium">{{ __('auth.username') }}</label><input id="username" name="username" value="{{ old('username') }}" class="w-full rounded-lg border-stone-300 px-3 py-2.5" autocomplete="username"></div>
        <div><label for="mobile" class="mb-1 block text-sm font-medium">{{ __('auth.mobile') }}</label><input id="mobile" name="mobile" value="{{ old('mobile') }}" inputmode="tel" class="w-full rounded-lg border-stone-300 px-3 py-2.5" autocomplete="tel"></div>
        <div><label for="password" class="mb-1 block text-sm font-medium">{{ __('auth.password') }}</label><input id="password" name="password" type="password" required class="w-full rounded-lg border-stone-300 px-3 py-2.5" autocomplete="new-password"></div>
        <div><label for="password_confirmation" class="mb-1 block text-sm font-medium">{{ __('auth.password_confirmation') }}</label><input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-lg border-stone-300 px-3 py-2.5" autocomplete="new-password"></div>
        <button class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800" type="submit">{{ __('auth.register.submit') }}</button>
    </form>
    <p class="mt-5 text-center text-sm text-stone-600">{{ __('auth.register.has_account') }} <a class="font-semibold text-emerald-700" href="{{ route('login') }}">{{ __('auth.login.submit') }}</a></p>
    @include('auth.partials.language-switcher')
</div>
@endsection
