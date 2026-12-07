<!doctype html>
@php($appVersion = \App\Support\BuildVersion::current())
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-version" content="{{ $appVersion }}">
    <meta name="theme-color" content="#2f7d32">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v={{ $appVersion }}">
    <title>{{ $title ?? __('خانه سبز') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}" data-user-id="{{ auth()->id() }}" data-calendar-type="{{ auth()->user()?->settings?->calendar_type ?: 'solar_hijri' }}" data-onboarding-enabled="{{ auth()->check() || request()->routeIs('home', 'dashboard', 'calendar.index', 'plants.index', 'inventory.index', 'fertilizers.index', 'settings.edit') ? 'true' : 'false' }}" class="min-h-screen bg-stone-50 pb-20 text-stone-900 antialiased sm:pb-0">
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
            <a data-tour="dashboard" href="{{ route('dashboard') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight text-emerald-800"><img src="{{ asset('character.png') }}?v={{ $appVersion }}" alt="" class="h-9 w-9 rounded-full object-cover object-top" aria-hidden="true">{{ __('خانه سبز') }}</a>
            @auth
                <div class="flex items-center gap-2"><button id="install-app" type="button" class="hidden rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">{{ __('نصب برنامه') }}</button></div>
                <nav aria-label="{{ __('ناوبری اصلی') }}" class="hidden items-center gap-3 text-sm sm:flex">
                    <a data-tour="calendar" class="text-stone-600 hover:text-emerald-700" href="{{ route('calendar.index') }}">{{ __('تقویم') }}</a>
                    <a data-tour="plants" class="text-stone-600 hover:text-emerald-700" href="{{ route('plants.index') }}">{{ __('nav.greenhouse') }}</a>
                    <a data-tour="inventory" class="text-stone-600 hover:text-emerald-700" href="{{ route('inventory.index') }}">{{ __('nav.inventory') }}</a>
                    <a data-tour="settings" class="text-stone-600 hover:text-emerald-700" href="{{ route('settings.edit') }}">{{ __('تنظیمات') }}</a>
                    <a class="text-stone-600 hover:text-emerald-700" href="{{ route('profile.edit') }}">{{ __('پروفایل') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-md border border-stone-300 px-3 py-1.5 text-stone-700 hover:bg-stone-100" type="submit">{{ __('خروج') }}</button>
                    </form>
                </nav>
            @endauth
            @guest
                <div class="flex items-center gap-2">
                    <nav aria-label="{{ __('ناوبری ورود') }}" class="hidden items-center gap-3 text-sm sm:flex">
                        <a data-tour="dashboard" class="text-stone-600 hover:text-emerald-700" href="{{ route('dashboard') }}">{{ __('nav.dashboard') }}</a>
                        <a data-tour="calendar" class="text-stone-600 hover:text-emerald-700" href="{{ route('calendar.index') }}">{{ __('تقویم') }}</a>
                        <a data-tour="plants" class="text-stone-600 hover:text-emerald-700" href="{{ route('plants.index') }}">{{ __('nav.greenhouse') }}</a>
                        <a data-tour="inventory" class="text-stone-600 hover:text-emerald-700" href="{{ route('inventory.index') }}">{{ __('nav.inventory') }}</a>
                        <a data-tour="settings" class="text-stone-600 hover:text-emerald-700" href="{{ route('settings.edit') }}">{{ __('تنظیمات') }}</a>
                        <a class="rounded-md bg-emerald-700 px-3 py-1.5 font-semibold text-white" href="{{ route('login') }}">{{ __('nav.sign_in') }}</a>
                    </nav>
                </div>
            @endguest
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">{{ __(session('success')) }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800">
                <p class="font-semibold">{{ __('لطفاً خطاهای فرم را بررسی کنید.') }}</p>
                <ul class="mt-2 list-inside list-disc text-sm">@foreach ($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
    </main>
    @if (auth()->check() || request()->routeIs('home', 'dashboard', 'calendar.index', 'plants.index', 'inventory.index', 'fertilizers.index', 'settings.edit'))
        <nav aria-label="{{ __('ناوبری موبایل') }}" class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-stone-200 bg-white/95 px-2 py-2 backdrop-blur sm:hidden"><a data-tour="dashboard" class="flex flex-col items-center gap-1 rounded-lg px-1 py-1 text-xs text-stone-600" href="{{ route('dashboard') }}"><span class="text-lg" aria-hidden="true">✓</span>{{ __('امروز') }}</a><a data-tour="calendar" class="flex flex-col items-center gap-1 rounded-lg px-1 py-1 text-xs text-stone-600" href="{{ route('calendar.index') }}"><span class="text-lg" aria-hidden="true">▦</span>{{ __('تقویم') }}</a><a data-tour="plants" class="flex flex-col items-center gap-1 rounded-lg px-1 py-1 text-xs text-stone-600" href="{{ route('plants.index') }}"><span class="text-lg" aria-hidden="true">🌿</span>{{ __('nav.greenhouse') }}</a><a data-tour="inventory" class="flex flex-col items-center gap-1 rounded-lg px-1 py-1 text-xs text-stone-600" href="{{ route('inventory.index') }}"><span class="text-lg" aria-hidden="true">🧰</span>{{ __('nav.inventory') }}</a><a data-tour="settings" class="flex flex-col items-center gap-1 rounded-lg px-1 py-1 text-xs text-stone-600" href="{{ route('settings.edit') }}"><span class="text-lg" aria-hidden="true">⚙</span>{{ __('تنظیمات') }}</a></nav>
    @endif
    <dialog id="first-run-settings-dialog" class="w-[min(92vw,32rem)] rounded-2xl border border-stone-200 bg-white p-0 shadow-xl backdrop:bg-stone-900/40">
        <form id="first-run-settings-form" class="space-y-5 p-6">
            <div>
                <p class="text-sm font-semibold text-emerald-700">{{ __('شروع کار') }}</p>
                <h2 class="mt-1 text-xl font-bold">{{ __('برنامه را برای خودتان تنظیم کنید') }}</h2>
                <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('زبان و تقویم موردنظر شما روی همین دستگاه ذخیره می‌شود و بعداً از تنظیمات قابل تغییر است.') }}</p>
            </div>
            <div class="space-y-4">
                <div>
                    <label for="first-run-locale" class="mb-1 block text-sm font-medium">{{ __('زبان') }}</label>
                    <select id="first-run-locale" name="locale" class="w-full" required>
                        <option value="fa" selected>{{ __('فارسی') }}</option>
                        <option value="en">English</option>
                        <option value="ar">العربية</option>
                        <option value="de">Deutsch</option>
                        <option value="fr">Français</option>
                    </select>
                </div>
                <div>
                    <label for="first-run-calendar" class="mb-1 block text-sm font-medium">{{ __('تقویم') }}</label>
                    <select id="first-run-calendar" name="calendar_type" class="w-full" required>
                        <option value="solar_hijri" selected>{{ __('هجری شمسی') }}</option>
                        <option value="gregorian">{{ __('میلادی') }}</option>
                        <option value="lunar_hijri">{{ __('هجری قمری') }}</option>
                    </select>
                </div>
            </div>
            <p id="first-run-settings-error" class="hidden text-sm text-rose-700" role="alert"></p>
            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">{{ __('شروع استفاده') }}</button>
        </form>
    </dialog>
    <dialog id="first-run-plants-dialog" class="w-[min(92vw,38rem)] rounded-2xl border border-stone-200 bg-white p-0 shadow-xl backdrop:bg-stone-900/40">
        <form id="first-run-plants-form" class="space-y-5 p-6">
            <div>
                <p class="text-sm font-semibold text-emerald-700">{{ __('شروع کار') }}</p>
                <h2 class="mt-1 text-xl font-bold">{{ __('کدام گیاه‌ها را دارید؟') }}</h2>
                <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('گیاه‌های خود را انتخاب کنید تا برنامه مراقبت و کودهای پیشنهادی به‌صورت محلی اضافه شوند. این مرحله اختیاری است.') }}</p>
            </div>
            <div class="flex gap-2">
                <label class="sr-only" for="first-run-plant-search">{{ __('جست‌وجوی گیاه') }}</label>
                <input id="first-run-plant-search" name="search" type="search" class="min-w-0 flex-1" placeholder="{{ __('نام گیاه را جست‌وجو کنید') }}">
                <button type="submit" class="rounded-lg border border-stone-300 px-4 py-2.5 font-semibold hover:bg-stone-50">{{ __('جست‌وجو') }}</button>
            </div>
            <p data-first-run-plants-status class="hidden text-sm text-stone-500" role="status"></p>
            <div data-first-run-plant-options class="max-h-64 space-y-2 overflow-y-auto"></div>
            <p id="first-run-plants-error" class="hidden text-sm text-rose-700" role="alert"></p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                <button type="button" data-first-run-plants-skip class="rounded-lg border border-stone-300 px-4 py-2.5 font-semibold text-stone-700">{{ __('بعداً انتخاب می‌کنم') }}</button>
                <button type="button" data-first-run-plants-save disabled class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{{ __('افزودن گیاه‌های انتخاب‌شده') }}</button>
            </div>
        </form>
    </dialog>
    <script>
        document.addEventListener('click', function (event) {
            const opener = event.target.closest('[data-open-local-dialog]');
            if (opener) {
                event.preventDefault();
                const dialog = document.getElementById(opener.dataset.openLocalDialog);
                if (dialog) {
                    if (opener.dataset.localCatalogPlant) {
                        dialog.dataset.sourceButton = opener.dataset.localCatalogPlant;
                        const catalogInput = dialog.querySelector('[name="catalog_id"]');
                        if (catalogInput) catalogInput.value = opener.dataset.localCatalogPlant;
                        dialog.querySelector('[data-catalog-selected-name]')?.replaceChildren(document.createTextNode(opener.dataset.catalogPlantName || ''));
                    }
                    dialog.classList.remove('hidden');
                    dialog.classList.add('flex');
                    dialog.querySelector('input, textarea, select')?.focus();
                }
            }
            const closer = event.target.closest('[data-close-local-dialog]');
            if (closer) {
                event.preventDefault();
                const dialog = closer.closest('[data-local-dialog]');
                dialog?.classList.add('hidden');
                dialog?.classList.remove('flex');
            }
        });
    </script>
</body>
</html>
