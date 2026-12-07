@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <a class="text-sm text-emerald-700" href="{{ route('catalog.plants') }}">← {{ __('بازگشت به کتابخانه گیاهان') }}</a>
    <article class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-emerald-700">{{ __('راهنمای مراقبت') }}</p><h1 class="mt-1 text-3xl font-bold">{{ __($plant->name) }}</h1><p class="mt-1 text-stone-500">{{ __($plant->scientific_name) }}</p>
        <p class="mt-5 leading-8">{{ __($plant->notes) }}</p>
        <dl class="mt-6 grid gap-4 sm:grid-cols-2">@foreach([__('نور') => $plant->light, __('رطوبت') => $plant->humidity, __('بستر کشت') => $plant->soil, __('کود پیشنهادی') => $plant->fertilizer, __('آبیاری فصل گرم') => $plant->watering_interval_warm.' '.__('روز'), __('آبیاری فصل سرد') => $plant->watering_interval_cold.' '.__('روز'), __('ایمنی') => $plant->pet_safety] as $label => $value)<div class="rounded-lg bg-stone-50 p-4"><dt class="font-semibold">{{ $label }}</dt><dd class="mt-1 text-sm leading-7 text-stone-600">{{ __($value) }}</dd></div>@endforeach</dl>
        <div class="mt-6 flex flex-wrap gap-2"><button type="button" data-local-catalog-plant="{{ $plant->id }}" data-catalog-plant-name="{{ $plant->name }}" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('افزودن به گلخانه') }}</button><a class="rounded-lg border border-stone-300 px-4 py-2.5" href="{{ $plant->source_url }}" target="_blank" rel="noopener">{{ __('منبع اطلاعات') }}</a></div>
    </article>
</div>
@endsection
