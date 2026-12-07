@extends('layouts.app')

@section('content')
<div data-guest-dashboard class="space-y-8">
    <section class="overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-6 py-8 sm:px-10 sm:py-12">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold text-emerald-800">{{ __('خانهٔ سبز شما') }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-emerald-950 sm:text-5xl">{{ __('از همین حالا، حتی بدون اینترنت مراقب گیاهانتان باشید.') }}</h1>
            <p class="mt-4 max-w-xl text-base leading-8 text-emerald-900">{{ __('بدون ورود هم می‌توانید برنامه‌ها و اطلاعات گیاهان خود را روی همین دستگاه مدیریت کنید. بعد از ورود یا ثبت‌نام آنلاین، تغییرات با حساب شما همگام خواهد شد.') }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">{{ __('ساخت حساب و همگام‌سازی') }}</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-emerald-700 px-4 py-2.5 font-semibold text-emerald-800 hover:bg-emerald-100">{{ __('ورود به حساب') }}</a>
            </div>
        </div>
    </section>

    <section aria-labelledby="local-dashboard-title" class="grid gap-4 sm:grid-cols-3">
        <h2 id="local-dashboard-title" class="sr-only">{{ __('امکانات فضای محلی') }}</h2>
        <article class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-2xl" aria-hidden="true">⌁</p>
            <h3 class="mt-3 font-semibold">{{ __('کارکرد آفلاین') }}</h3>
            <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('برنامه‌ها و تنظیمات روی دستگاه شما باقی می‌مانند و برای کارکرد روزمره به اینترنت وابسته نیستند.') }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-2xl" aria-hidden="true">▣</p>
            <h3 class="mt-3 font-semibold">{{ __('حفاظت محلی') }}</h3>
            <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('تا وقتی وارد حساب نشده‌اید، اطلاعات شما فقط روی همین دستگاه باقی می‌ماند و به سرور ارسال نمی‌شود.') }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-2xl" aria-hidden="true">↗</p>
            <h3 class="mt-3 font-semibold">{{ __('همگام‌سازی پس از ورود') }}</h3>
            <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('تغییرات محلی جدیدتر با حساب شما ادغام می‌شوند و ارسال تکراری داده‌ها کنترل خواهد شد.') }}</p>
        </article>
    </section>
</div>
@endsection
