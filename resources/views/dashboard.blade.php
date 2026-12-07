@extends('layouts.app')
@section('content')
<div class="space-y-8">
    <section class="rounded-2xl bg-emerald-900 px-6 py-8 text-white sm:px-10"><p class="text-sm text-emerald-200">{{ __('فضای مراقبت شما') }}</p><h1 class="mt-2 text-3xl font-bold">{{ __('امروز به گیاه‌ها سر بزنید') }}</h1><p class="mt-3 max-w-xl text-emerald-100">{{ __('موعدها فقط یادآورند؛ پیش از آبیاری، بستر کشت و شرایط واقعی گیاه را بررسی کنید.') }}</p></section>
    <section class="grid gap-4 sm:grid-cols-2">
        <a href="{{ route('plants.create') }}" class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm hover:border-emerald-300"><p class="text-sm text-stone-500">شروع کنید</p><h2 class="mt-1 text-xl font-semibold">افزودن گیاه</h2><p class="mt-2 text-sm text-stone-600">اطلاعات پایه و نکات نگهداری را ثبت کنید.</p></a>
        <a href="{{ route('catalog.plants') }}" class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm hover:border-emerald-300"><p class="text-sm text-stone-500">{{ __('کتابخانه گیاهان') }}</p><h2 class="mt-1 text-xl font-semibold">{{ __('افزودن از کتابخانه') }}</h2><p class="mt-2 text-sm text-stone-600">{{ __('گیاهان آماده را ببینید و انتخاب کنید.') }}</p></a>
    </section>
</div>
@endsection
