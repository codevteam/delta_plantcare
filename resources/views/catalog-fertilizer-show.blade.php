@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <a class="text-sm text-emerald-700" href="{{ route('catalog.fertilizers') }}">← {{ __('بازگشت به کتابخانه کودها') }}</a>
    <article class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-emerald-700">{{ __('راهنمای مصرف ایمن') }}</p><h1 class="mt-1 text-3xl font-bold">{{ __('کود') }} {{ __(\Illuminate\Support\Str::after($fertilizer->name, 'کود ')) }}</h1><p class="mt-4 text-stone-600">{{ __($fertilizer->composition) }}</p>
        <dl class="mt-6 grid gap-4">@foreach([__('موارد مصرف') => $fertilizer->suitable_for, __('دوره مصرف') => $fertilizer->use_period, __('دفعات مصرف') => $fertilizer->frequency, __('روش مصرف') => $fertilizer->application_notes, __('هشدار ایمنی') => $fertilizer->safety_notes] as $label => $value)<div class="rounded-lg bg-stone-50 p-4"><dt class="font-semibold">{{ $label }}</dt><dd class="mt-1 text-sm leading-7 text-stone-600">{{ __($value) }}</dd></div>@endforeach</dl>
        <div class="mt-6 flex flex-wrap gap-2"><button type="button" data-local-catalog-fertilizer data-catalog-fertilizer-name="{{ $fertilizer->name }}" data-catalog-fertilizer-composition="{{ $fertilizer->composition }}" data-catalog-fertilizer-application="{{ $fertilizer->application_notes }}" data-catalog-fertilizer-safety="{{ $fertilizer->safety_notes }}" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('افزودن به گلخانه') }}</button><a class="rounded-lg border border-stone-300 px-4 py-2.5" href="{{ $fertilizer->source_url }}" target="_blank" rel="noopener">{{ __('منبع اطلاعات') }}</a></div>
    </article>
</div>
@endsection
