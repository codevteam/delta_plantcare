@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md" data-auth-form data-required-message="{{ __('auth.required') }}">
    <div class="mb-8">
        <p class="text-sm font-medium text-emerald-700">{{ __('auth.login.eyebrow') }}</p>
        <h1 class="mt-2 text-3xl font-bold">{{ __('auth.login.title') }}</h1>
        <p class="mt-2 text-stone-600">{{ __('auth.login.subtitle') }}</p>
    </div>
    <div class="mb-3 grid grid-cols-3 gap-2" role="tablist" aria-label="{{ __('auth.identity') }}">
        <button type="button" class="border-emerald-700 bg-emerald-50 text-emerald-800 rounded-lg border px-2 py-2 text-sm font-semibold" data-auth-tab="mobile" role="tab" aria-selected="true" aria-controls="auth-panel-mobile">{{ __('auth.mobile') }}</button>
        <button type="button" class="rounded-lg border px-2 py-2 text-sm font-semibold" data-auth-tab="email" role="tab" aria-controls="auth-panel-email">{{ __('auth.email') }}</button>
        <button type="button" class="rounded-lg border px-2 py-2 text-sm font-semibold" data-auth-tab="username" role="tab" aria-controls="auth-panel-username">{{ __('auth.username') }}</button>
    </div>
    @foreach (['mobile', 'email', 'username'] as $method)
        <form id="auth-panel-{{ $method }}" data-auth-panel="{{ $method }}" method="POST" action="{{ route('login.store') }}" class="{{ $method === 'mobile' ? '' : 'hidden ' }}space-y-5 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            @csrf
            <input type="hidden" name="identity_type" value="{{ $method }}">
            @if ($method === 'mobile')
                @php($defaultCountryCode = ['fa' => '+98', 'ar' => '+966', 'en' => '+1', 'de' => '+49', 'fr' => '+33'][app()->getLocale()] ?? '+1')
                <div><label for="country-code" class="mb-1 block text-sm font-medium">{{ __('auth.country_code') }}</label><select id="country-code" name="country_code" class="w-full"><option value="+98" @selected($defaultCountryCode === '+98')>+98 ({{ __('auth.iran') }})</option><option value="+1" @selected($defaultCountryCode === '+1')>+1 ({{ __('auth.united_states') }})</option><option value="+44" @selected($defaultCountryCode === '+44')>+44 ({{ __('auth.united_kingdom') }})</option><option value="+49" @selected($defaultCountryCode === '+49')>+49 ({{ __('auth.germany') }})</option><option value="+33" @selected($defaultCountryCode === '+33')>+33 ({{ __('auth.france') }})</option><option value="+966" @selected($defaultCountryCode === '+966')>+966 ({{ __('auth.saudi_arabia') }})</option></select></div>
                <div><label for="mobile-number" class="mb-1 block text-sm font-medium">{{ __('auth.mobile_number') }}</label><input id="mobile-number" name="mobile_number" type="tel" inputmode="numeric" pattern="[0-9۰-۹٠-٩]{6,18}" autocomplete="tel-national" required placeholder="9121234567"><input type="hidden" name="identity"></div>
            @else
                <div><label for="identity-{{ $method }}" class="mb-1 block text-sm font-medium">{{ __('auth.'.$method) }}</label><input id="identity-{{ $method }}" name="identity" type="{{ $method === 'email' ? 'email' : 'text' }}" autocomplete="{{ $method === 'email' ? 'email' : 'username' }}" required></div>
            @endif
            <div><label for="password-{{ $method }}" class="mb-1 block text-sm font-medium">{{ __('auth.password') }}</label><input id="password-{{ $method }}" name="password" type="password" required minlength="8" autocomplete="current-password"></div>
            <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="remember" value="1" class="rounded border-stone-300"> {{ __('auth.remember') }}</label>
            @if ($errors->any())<p class="text-sm text-rose-700" role="alert">{{ __('auth.invalid_credentials') }}</p>@endif
            <button class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800" type="submit">{{ __('auth.login.submit') }}</button>
        </form>
    @endforeach
    <p class="mt-4 text-center text-sm"><a class="font-semibold text-emerald-700" href="{{ route('password.request') }}">{{ __('auth.forgot.link') }}</a></p>
    @include('auth.partials.language-switcher')
</div>
<script>
    (() => {
        const root = document.querySelector('[data-auth-form]');
        if (!root) return;
        const tabs = [...root.querySelectorAll('[data-auth-tab]')];
        const panels = [...root.querySelectorAll('[data-auth-panel]')];
        const activate = (method) => {
            tabs.forEach((tab) => {
                const active = tab.dataset.authTab === method;
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.classList.toggle('border-emerald-700', active);
                tab.classList.toggle('bg-emerald-50', active);
                tab.classList.toggle('text-emerald-800', active);
                tab.classList.toggle('border-stone-300', !active);
            });
            panels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.authPanel !== method));
        };
        tabs.forEach((tab) => tab.addEventListener('click', () => activate(tab.dataset.authTab)));
        activate('mobile');
    })();
</script>
@endsection
