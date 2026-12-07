@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6" data-local-plant-editor data-local-plant-client-uuid="{{ $clientUuid }}">
    <div><a href="{{ route('plants.index') }}" class="text-sm text-emerald-700">← {{ __('گیاهان') }}</a><h1 class="mt-3 text-3xl font-bold">{{ __('ویرایش گیاه') }}</h1><p class="mt-2 text-stone-500">{{ __('اطلاعات گیاه را ویرایش کنید.') }}</p><a href="{{ route('plants.local.care', $clientUuid) }}" class="mt-3 inline-flex rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('مدیریت برنامه‌ها') }}</a></div>
    <form data-local-plant-edit-form data-client-uuid="{{ $clientUuid }}" data-offline-mutation="plant" data-operation="upsert" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        <div><label for="local-plant-name" class="mb-1 block text-sm font-medium">{{ __('نام گیاه') }}</label><input id="local-plant-name" name="name" required maxlength="120"></div>
        <div><label for="local-plant-scientific" class="mb-1 block text-sm font-medium">{{ __('نام علمی (اختیاری)') }}</label><input id="local-plant-scientific" name="scientific_name" maxlength="160"></div>
        <div><label for="local-plant-image" class="mb-1 block text-sm font-medium">{{ __('تصویر گیاه') }}</label><input id="local-plant-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><p class="mt-1 text-xs text-stone-500">{{ __('JPG، PNG یا WebP تا ۲ مگابایت.') }}</p></div>
        <div data-local-plant-image-preview class="flex min-h-24 items-center justify-center overflow-hidden rounded-lg bg-emerald-50 text-3xl">🌿</div>
        <div class="sm:col-span-2"><label for="local-plant-notes" class="mb-1 block text-sm font-medium">{{ __('یادداشت (اختیاری)') }}</label><textarea id="local-plant-notes" name="notes" rows="5" maxlength="5000"></textarea></div>
        <div class="flex flex-wrap gap-2 sm:col-span-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('ذخیره تغییرات') }}</button><button type="button" data-local-plant-delete class="rounded-lg border border-rose-200 px-4 py-2.5 font-semibold text-rose-700">{{ __('حذف گیاه') }}</button></div>
    </form>
</div>
@endsection
