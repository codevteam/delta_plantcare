@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6" data-local-app-page="settings">
    <div><h1 class="mt-3 text-3xl font-bold text-emerald-800">{{ __('تنظیمات تقویم و فصل‌ها') }}</h1><p class="mt-2 text-stone-500">{{ __('تقویم، زبان، منطقه زمانی و بازه تولید موعدها را تعیین کنید.') }}</p></div>
    <form data-offline-mutation="user_setting" data-operation="upsert" data-client-uuid="{{ $settings->client_uuid }}" method="POST" action="{{ route('settings.update') }}" class="space-y-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">@csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label for="calendar_type" class="mb-1 block text-sm font-medium">{{ __('تقویم') }}</label><select id="calendar_type" name="calendar_type"><option value="solar_hijri" @selected(old('calendar_type', $settings->calendar_type) === 'solar_hijri')>{{ __('شمسی') }}</option><option value="lunar_hijri" @selected(old('calendar_type', $settings->calendar_type) === 'lunar_hijri')>{{ __('قمری') }}</option><option value="gregorian" @selected(old('calendar_type', $settings->calendar_type) === 'gregorian')>{{ __('میلادی') }}</option></select></div>
            <div><label for="locale" class="mb-1 block text-sm font-medium">{{ __('زبان') }}</label><select id="locale" name="locale"><option value="fa" @selected(old('locale', $settings->locale) === 'fa')>{{ __('فارسی') }}</option><option value="en" @selected(old('locale', $settings->locale) === 'en')>English</option><option value="ar" @selected(old('locale', $settings->locale) === 'ar')>العربية</option><option value="de" @selected(old('locale', $settings->locale) === 'de')>Deutsch</option><option value="fr" @selected(old('locale', $settings->locale) === 'fr')>Français</option></select></div>
            <div><label for="timezone" class="mb-1 block text-sm font-medium">{{ __('منطقه زمانی') }}</label><select id="timezone" name="timezone">@foreach ($timezones as $timezone)<option value="{{ $timezone }}" @selected(old('timezone', $settings->timezone) === $timezone)>{{ $timezone }}</option>@endforeach</select><p class="mt-1 text-xs text-stone-500">{{ __('همه منطقه‌های زمانی معتبر سیستم در این فهرست نمایش داده می‌شوند.') }}</p></div>
            <div><label for="schedule_horizon_days" class="mb-1 block text-sm font-medium">{{ __('تولید موعد برای چند روز آینده') }}</label><input id="schedule_horizon_days" name="schedule_horizon_days" type="number" min="1" max="1095" value="{{ old('schedule_horizon_days', $settings->schedule_horizon_days ?: 365) }}" required><p class="mt-1 text-xs text-stone-500">{{ __('حداکثر سه سال (۱۰۹۵ روز)') }}</p></div>
            <label class="flex items-start gap-3 rounded-lg border border-stone-200 bg-stone-50 p-3 sm:col-span-2"><input type="hidden" name="care_plan_warning_enabled" value="0"><input name="care_plan_warning_enabled" type="checkbox" value="1" class="mt-1" @checked(old('care_plan_warning_enabled', $settings->care_plan_warning_enabled ?? true))><span><span class="block font-medium">{{ __('هشدار گیاه بدون برنامه') }}</span><span class="mt-1 block text-sm text-stone-500">{{ __('نمایش هشدار در فهرست گیاهان و بازکردن مودال پیشنهاد ثبت برنامه.') }}</span></span></label>
        </div>
        <input type="hidden" name="week_start" value="{{ old('week_start', $settings->week_start ?? 'saturday') }}">
        <input id="season_mode" type="hidden" name="season_mode" value="{{ old('season_mode', 'custom') }}">
        <section class="rounded-xl border border-stone-200 bg-stone-50 p-4" data-season-control data-system-warm="{{ implode(',', $seasonDefaults['warm']) }}" data-season-defaults='@json($seasonDefaultsByCalendar)' data-southern-timezones='@json($southernTimezones)' data-warm-label="{{ __('گرم') }}" data-cold-label="{{ __('سرد') }}">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 class="font-semibold">{{ __('تنظیم فصل‌های گرم و سرد') }}</h2><p class="mt-1 text-xs text-stone-500">{{ __('هر ماه فقط یک وضعیت دارد. برای تغییر وضعیت روی کاشی ماه کلیک کنید.') }}</p></div><button type="button" data-season-reset class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm" onclick="event.preventDefault(); const root=this.closest('[data-season-control]'); const warm=(root.dataset.systemWarm||'').split(',').filter(Boolean); root.querySelectorAll('[data-season-checkbox]').forEach(input=>{input.checked=warm.includes(input.dataset.month); const card=input.closest('.season-month'); card.classList.toggle('season-warm',input.checked); card.classList.toggle('season-cold',!input.checked); card.setAttribute('aria-checked',input.checked?'true':'false'); card.querySelector('[data-season-label]').textContent=input.checked?root.dataset.warmLabel:root.dataset.coldLabel; input.dispatchEvent(new Event('change',{bubbles:true}));}); document.getElementById('season_mode').value='system';">{{ __('بازگردانی پیش‌فرض سیستم') }}</button></div>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">@foreach (range(1, 12) as $month) @php($isWarm = in_array($month, $warmMonths))<label class="season-month {{ $isWarm ? 'season-warm' : 'season-cold' }}" tabindex="0" role="checkbox" aria-checked="{{ $isWarm ? 'true' : 'false' }}" onclick="event.preventDefault(); const input=this.querySelector('[data-season-checkbox]'); input.checked=!input.checked; this.classList.toggle('season-warm', input.checked); this.classList.toggle('season-cold', !input.checked); this.setAttribute('aria-checked', input.checked ? 'true' : 'false'); this.querySelector('[data-season-label]').textContent=input.checked ? this.closest('[data-season-control]').dataset.warmLabel : this.closest('[data-season-control]').dataset.coldLabel; input.dispatchEvent(new Event('change', { bubbles: true }));" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"><input type="checkbox" name="warm_months[]" value="{{ $month }}" class="season-month-checkbox" data-season-checkbox data-month="{{ $month }}" style="position:absolute; width:1px; height:1px; opacity:0; pointer-events:none" @checked($isWarm)><span class="season-month-content"><span class="font-semibold" data-month-label>{{ $monthLabels[$month - 1] ?? $month }}</span><span data-season-label>{{ $isWarm ? __('گرم') : __('سرد') }}</span></span></label>@endforeach</div>
        </section>
        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 font-semibold text-white">{{ __('ذخیره تنظیمات') }}</button>
    </form>
    <section id="data-transfer" class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <div>
            <h2 class="text-lg font-semibold">{{ __('پشتیبان‌گیری از برنامه‌ها') }}</h2>
            <p class="mt-1 text-sm text-stone-500">{{ __('برنامه‌های مراقبت را با فایل CSV خروجی بگیرید یا از یک فایل قبلی وارد کنید.') }}</p>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('tasks.export') }}" class="rounded-lg border border-stone-300 px-4 py-2.5">{{ __('خروجی CSV') }}</a>
            <form method="POST" action="{{ route('tasks.import') }}" enctype="multipart/form-data">
                @csrf
                <label class="inline-flex cursor-pointer items-center rounded-lg border border-stone-300 px-4 py-2.5">
                    {{ __('ورود CSV') }}
                    <input name="file" type="file" accept=".csv,.txt" class="sr-only" onchange="this.form.submit()">
                </label>
            </form>
        </div>
    </section>
</div>
<script>
    (() => {
        const control = document.querySelector('[data-season-control]');
        const mode = document.querySelector('#season_mode');
        control?.addEventListener('click', (event) => {
            if (event.target.closest('.season-month')) mode.value = 'custom';
        }, true);
    })();
</script>
@endsection
