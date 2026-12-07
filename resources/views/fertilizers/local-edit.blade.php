@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6" data-local-fertilizer-editor data-local-fertilizer-client-uuid="{{ $clientUuid }}">
    <div><a href="{{ route('fertilizers.index') }}" class="text-sm text-emerald-700">← {{ __('کودها') }}</a><h1 class="mt-3 text-3xl font-bold">{{ __('ویرایش کود') }}</h1><p class="mt-2 text-stone-500">{{ __('اطلاعات کود را ویرایش کنید.') }}</p></div>
    <form data-local-fertilizer-edit-form data-client-uuid="{{ $clientUuid }}" data-offline-mutation="fertilizer" data-operation="upsert" class="grid gap-4 rounded-xl border border-stone-200 bg-white p-6 sm:grid-cols-2">
        <input type="hidden" name="is_depleted" value="0">
        <label class="block text-sm"><span class="mb-1 block font-medium">{{ __('نام کود') }}</span><input name="name" required maxlength="120" class="w-full"></label>
        <label class="block text-sm"><span class="mb-1 block font-medium">{{ __('ترکیب (اختیاری)') }}</span><input name="composition" maxlength="500" class="w-full"></label>
        <label class="block text-sm"><span class="mb-1 block font-medium">{{ __('روش مصرف (اختیاری)') }}</span><textarea name="application_notes" rows="4" maxlength="5000" class="w-full"></textarea></label>
        <label class="block text-sm"><span class="mb-1 block font-medium">{{ __('هشدار (اختیاری)') }}</span><textarea name="safety_notes" rows="4" maxlength="5000" class="w-full"></textarea></label>
        <div class="flex flex-wrap gap-2 sm:col-span-2"><a href="{{ route('fertilizers.index') }}" class="rounded-lg border border-stone-300 px-4 py-2.5">{{ __('انصراف') }}</a><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">{{ __('ذخیره تغییرات') }}</button><button type="button" data-local-fertilizer-delete class="rounded-lg border border-rose-200 px-4 py-2.5 font-semibold text-rose-700">{{ __('inventory.delete_short') }}</button></div>
    </form>
</div>
@endsection
