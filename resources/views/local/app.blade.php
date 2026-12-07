@extends('layouts.app')

@section('content')
<div data-local-app-page="{{ $page }}" class="space-y-6">
    <header class="max-w-2xl">
        <p class="text-sm font-semibold text-emerald-700">{{ __('فضای محلی') }}</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-stone-950">{{ __($title) }}</h1>
        <p class="mt-3 leading-7 text-stone-600">{{ __($description) }}</p>
    </header>

    @if ($page === 'dashboard')
        <section class="grid gap-4 sm:grid-cols-3" aria-label="{{ __('وضعیت برنامه') }}">
            <article class="rounded-xl border border-emerald-200 bg-emerald-50 p-5"><p class="text-sm text-emerald-800">{{ __('وضعیت ذخیره') }}</p><p class="mt-2 font-semibold text-emerald-950">{{ __('فقط روی این دستگاه') }}</p></article>
            <article class="rounded-xl border border-sky-200 bg-sky-50 p-5"><p class="text-sm text-sky-800">{{ __('اتصال') }}</p><p class="mt-2 font-semibold text-sky-950" data-local-connection>{{ __('بررسی می‌شود') }}</p></article>
            <article class="rounded-xl border border-stone-200 bg-white p-5"><p class="text-sm text-stone-600">{{ __('همگام‌سازی') }}</p><p class="mt-2 font-semibold text-stone-900">{{ __('پس از ورود فعال می‌شود') }}</p></article>
        </section>
    @endif

    @if ($page === 'plants')
        <form data-offline-mutation="plant" data-operation="upsert" method="POST" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-base font-semibold">{{ __('افزودن گیاه') }}</h2><p class="mt-1 text-sm text-stone-500">{{ __('این اطلاعات فقط روی همین دستگاه ذخیره می‌شود.') }}</p></div>
            <div><label for="local-plant-name" class="mb-1 block text-sm font-medium">{{ __('نام گیاه') }}</label><input id="local-plant-name" name="name" required maxlength="120" class="w-full" autocomplete="off"></div>
            <div><label for="local-plant-scientific-name" class="mb-1 block text-sm font-medium">{{ __('نام علمی (اختیاری)') }}</label><input id="local-plant-scientific-name" name="scientific_name" maxlength="160" class="w-full" autocomplete="off"></div>
            <div class="sm:col-span-2"><label for="local-plant-notes" class="mb-1 block text-sm font-medium">{{ __('یادداشت (اختیاری)') }}</label><textarea id="local-plant-notes" name="notes" rows="3" maxlength="5000"></textarea></div>
            <div class="sm:col-span-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">{{ __('ذخیره گیاه') }}</button></div>
        </form>
    @endif

    @if ($page === 'fertilizers')
        <form data-offline-mutation="fertilizer" data-operation="upsert" method="POST" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-base font-semibold">{{ __('افزودن کود') }}</h2><p class="mt-1 text-sm text-stone-500">{{ __('اطلاعات درج‌شده در این دستگاه باقی می‌ماند.') }}</p></div>
            <div><label for="local-fertilizer-name" class="mb-1 block text-sm font-medium">{{ __('نام کود') }}</label><input id="local-fertilizer-name" name="name" required maxlength="120" class="w-full" autocomplete="off"></div>
            <div><label for="local-fertilizer-composition" class="mb-1 block text-sm font-medium">{{ __('ترکیب (اختیاری)') }}</label><input id="local-fertilizer-composition" name="composition" maxlength="500" class="w-full" autocomplete="off"></div>
            <div><label for="local-fertilizer-application" class="mb-1 block text-sm font-medium">{{ __('روش مصرف (اختیاری)') }}</label><textarea id="local-fertilizer-application" name="application_notes" rows="3" maxlength="5000"></textarea></div>
            <div><label for="local-fertilizer-safety" class="mb-1 block text-sm font-medium">{{ __('هشدار (اختیاری)') }}</label><textarea id="local-fertilizer-safety" name="safety_notes" rows="3" maxlength="5000"></textarea></div>
            <div class="sm:col-span-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">{{ __('ذخیره کود') }}</button></div>
        </form>
    @endif

    @if ($page === 'settings')
        <form data-offline-mutation="user_setting" data-operation="upsert" method="POST" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-base font-semibold">{{ __('تنظیمات اصلی') }}</h2><p class="mt-1 text-sm text-stone-500">{{ __('این تنظیمات روی همین دستگاه ذخیره می‌شود و بعد از ورود قابل همگام‌سازی است.') }}</p></div>
            <div><label for="local-setting-locale" class="mb-1 block text-sm font-medium">{{ __('زبان') }}</label><select id="local-setting-locale" name="locale"><option value="fa">{{ __('فارسی') }}</option><option value="en">English</option><option value="ar">العربية</option><option value="de">Deutsch</option><option value="fr">Français</option></select></div>
            <div><label for="local-setting-calendar" class="mb-1 block text-sm font-medium">{{ __('تقویم') }}</label><select id="local-setting-calendar" name="calendar_type"><option value="solar_hijri">{{ __('هجری شمسی') }}</option><option value="gregorian">{{ __('میلادی') }}</option><option value="lunar_hijri">{{ __('هجری قمری') }}</option></select></div>
            <input type="hidden" name="week_start" value="saturday"><input type="hidden" name="timezone" value="Asia/Tehran"><input type="hidden" name="schedule_horizon_days" value="365"><input type="hidden" name="season_mode" value="system">
            <div class="sm:col-span-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('ذخیره تنظیمات') }}</button></div>
        </form>
    @endif

    <section data-local-empty role="status" class="rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center">
        <div class="text-4xl" aria-hidden="true">{{ $page === 'plants' ? '🌱' : ($page === 'fertilizers' ? '🧴' : ($page === 'calendar' ? '▦' : '⌂')) }}</div>
        <h2 class="mt-4 text-xl font-semibold">{{ __($emptyTitle) }}</h2>
        <p class="mx-auto mt-2 max-w-lg leading-7 text-stone-600">{{ __($emptyDescription) }}</p>
        @if ($page === 'plants' || $page === 'dashboard')
            <a href="{{ route('catalog.plants') }}" class="mt-5 inline-flex rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">{{ __('جست‌وجوی گیاهان') }}</a>
        @endif
    </section>
    <section data-local-records-container class="hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <h2 class="border-b border-stone-100 px-5 py-4 text-base font-semibold">{{ __('اطلاعات ذخیره‌شده روی این دستگاه') }}</h2>
        <div data-local-records class="divide-y divide-stone-100"></div>
    </section>
</div>
@endsection
