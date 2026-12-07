@extends('layouts.app')
@section('content')
<div class="space-y-6" data-lazy-catalog data-next-url="{{ $fertilizers->hasMorePages() ? route('api.v1.catalog.fertilizers.page', ['page' => $fertilizers->currentPage() + 1, 'search' => request('search')]) : '' }}">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 class="text-3xl font-bold text-emerald-800">{{ __('مرکز منابع') }}</h1><p class="mt-2 text-stone-500">{{ __('کود موردنظر را جست‌وجو کنید یا با پایین رفتن صفحه، موارد بیشتری را بارگذاری کنید.') }}</p></div><a href="{{ route('inventory.index') }}" class="whitespace-nowrap rounded-lg border border-stone-300 px-4 py-2.5 text-center">{{ __('بازگشت به انباری') }}</a></div>
    @include('catalog._navigation', ['activeResource' => 'fertilizers'])
    <form method="GET" class="flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="{{ __('جست‌وجوی کود') }}" aria-label="{{ __('جست‌وجوی کود') }}"><button class="rounded-lg border border-stone-300 px-4 py-2.5" type="submit">{{ __('جست‌وجو') }}</button></form>
    <div data-catalog-items class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@include('catalog-fertilizer-items', ['fertilizers' => $fertilizers])</div><div data-catalog-loading class="hidden py-5 text-center text-sm text-stone-500">{{ __('در حال بارگذاری…') }}</div><div data-catalog-end class="py-5 text-center text-sm text-stone-500">{{ $fertilizers->count() ? '' : __('موردی پیدا نشد.') }}</div><a href="{{ $fertilizers->nextPageUrl() ?: '#' }}" data-catalog-load-more class="mx-auto rounded-lg border border-stone-300 px-4 py-2.5 {{ $fertilizers->hasMorePages() ? '' : 'hidden' }}">{{ __('بارگذاری موارد بیشتر') }}</a>
</div>
@endsection
