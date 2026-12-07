@extends('layouts.app')
@section('content')
<div class="space-y-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-3xl font-bold text-emerald-800">{{ __('مرکز منابع') }}</h1>
            <p class="mt-2 text-stone-600">{{ __('دانشنامه گیاهان، کودها و بسترهای کشت را مرور کنید.') }}</p>
        </div>
        <a href="{{ route('inventory.index') }}" class="rounded-lg border border-stone-300 px-4 py-2.5 text-center">{{ __('بازگشت به انباری') }}</a>
    </header>
    <nav aria-label="{{ __('دسته‌بندی منابع') }}" class="grid gap-4 md:grid-cols-3">
        <a href="{{ route('catalog.plants') }}" class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm transition hover:border-emerald-400 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <span class="text-3xl" aria-hidden="true">🌿</span><h2 class="mt-3 text-xl font-semibold">{{ __('گیاهان') }}</h2><p class="mt-2 text-sm text-stone-600">{{ __('مشاهدهٔ گونه‌های گیاهی و اطلاعات نگهداری') }}</p><span class="mt-4 inline-block text-sm font-semibold text-emerald-800">{{ $plantCount }} {{ __('مورد') }} ←</span>
        </a>
        <a href="{{ route('catalog.fertilizers') }}" class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm transition hover:border-emerald-400 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <span class="text-3xl" aria-hidden="true">🧪</span><h2 class="mt-3 text-xl font-semibold">{{ __('کودها') }}</h2><p class="mt-2 text-sm text-stone-600">{{ __('مشاهدهٔ ترکیبات و راهنمای مصرف کودها') }}</p><span class="mt-4 inline-block text-sm font-semibold text-emerald-800">{{ $fertilizerCount }} {{ __('مورد') }} ←</span>
        </a>
        <a href="{{ route('catalog.soils') }}" class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm transition hover:border-emerald-400 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <span class="text-3xl" aria-hidden="true">🪴</span><h2 class="mt-3 text-xl font-semibold">{{ __('بسترهای کشت') }}</h2><p class="mt-2 text-sm text-stone-600">{{ __('شناخت ترکیب، اسیدیته و زهکشی بسترهای کشت') }}</p><span class="mt-4 inline-block text-sm font-semibold text-emerald-800">{{ $growingMediumCount }} {{ __('مورد') }} ←</span>
        </a>
    </nav>
</div>
@endsection
