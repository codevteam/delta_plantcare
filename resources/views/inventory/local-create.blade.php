@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div><a href="{{ route('inventory.index') }}" class="text-sm text-emerald-700">← {{ __('بازگشت به انباری') }}</a><h1 class="mt-3 text-3xl font-bold text-emerald-800">{{ __('افزودن آیتم') }}</h1></div>
    <form data-offline-mutation="fertilizer" data-operation="upsert" data-local-inventory-form class="grid gap-4 rounded-xl border border-stone-200 bg-white p-6 sm:grid-cols-2">
        <label class="text-sm"><span class="mb-1 block font-medium">{{ __('دسته') }}</span><select name="category"><option value="fertilizer" @selected($category === 'fertilizer')>{{ __('کود') }}</option><option value="soil" @selected($category === 'soil')>{{ __('بستر کشت') }}</option></select></label>
        <label class="text-sm"><span class="mb-1 block font-medium">{{ __('نام') }}</span><input name="name" required maxlength="120"></label>
        <label class="text-sm"><span class="mb-1 block font-medium">{{ __('نوع') }}</span><input name="item_type"></label>
        <label class="text-sm"><span class="mb-1 block font-medium">{{ __('ترکیبات') }}</span><input name="composition"></label>
        <label class="text-sm"><span class="mb-1 block font-medium">pH</span><input name="ph"></label>
        <label class="text-sm"><span class="mb-1 block font-medium">{{ __('زهکشی') }}</span><input name="drainage"></label>
        <label class="text-sm sm:col-span-2"><span class="mb-1 block font-medium">{{ __('توضیحات') }}</span><textarea name="notes" rows="3"></textarea></label>
        <div class="flex gap-2 sm:col-span-2"><a href="{{ route('inventory.index') }}" class="rounded-lg border border-stone-300 px-4 py-2.5">{{ __('انصراف') }}</a><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white" type="submit">{{ __('ذخیره') }}</button></div>
    </form>
</div>
@endsection
