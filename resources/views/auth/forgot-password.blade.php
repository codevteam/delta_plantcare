@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-8"><p class="text-sm font-medium text-emerald-700">{{ __('auth.forgot.eyebrow') }}</p><h1 class="mt-2 text-3xl font-bold">{{ __('auth.forgot.title') }}</h1><p class="mt-2 text-stone-600">{{ __('auth.forgot.subtitle') }}</p></div>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        <div><label for="forgot-email" class="mb-1 block text-sm font-medium">{{ __('auth.email') }}</label><input id="forgot-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"></div>
        @if (session('status'))<p class="text-sm text-emerald-700" role="status">{{ __(session('status')) }}</p>@endif
        @if ($errors->any())<p class="text-sm text-rose-700" role="alert">{{ __('auth.reset_failed') }}</p>@endif
        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('auth.forgot.submit') }}</button>
    </form>
    <p class="mt-5 text-center text-sm"><a class="font-semibold text-emerald-700" href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></p>
</div>
@endsection
