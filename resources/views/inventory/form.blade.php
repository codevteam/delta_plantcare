<form method="POST" action="{{ $action }}" class="mt-5 grid gap-4 rounded-xl border border-stone-200 bg-white p-6 sm:grid-cols-2">
    @csrf @if(str_contains($action, '/inventory/') && request()->isMethod('GET')) @method('PUT') @endif
    <div><label class="mb-1 block text-sm font-medium" for="category">{{ __('دسته') }}</label><select id="category" name="category" required><option value="fertilizer" @selected(old('category', $category) === 'fertilizer')>{{ __('کود') }}</option><option value="soil" @selected(old('category', $category) === 'soil')>{{ __('بستر کشت') }}</option></select></div>
    <div><label class="mb-1 block text-sm font-medium" for="name">{{ __('نام') }}</label><input id="name" name="name" value="{{ old('name', $item?->name) }}" required></div>
    <div><label class="mb-1 block text-sm font-medium" for="item-type">{{ __('نوع') }}</label><input id="item-type" name="item_type" value="{{ old('item_type', $item?->item_type) }}"></div>
    <div><label class="mb-1 block text-sm font-medium" for="composition">{{ __('ترکیبات') }}</label><input id="composition" name="composition" value="{{ old('composition', $item?->composition) }}"></div>
    <div><label class="mb-1 block text-sm font-medium" for="ph">{{ __('pH') }}</label><input id="ph" name="ph" value="{{ old('ph', $item?->ph) }}"></div>
    <div><label class="mb-1 block text-sm font-medium" for="drainage">{{ __('زهکشی') }}</label><input id="drainage" name="drainage" value="{{ old('drainage', $item?->drainage) }}"></div>
    <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium" for="notes">{{ __('توضیحات') }}</label><textarea id="notes" name="notes" rows="4">{{ old('notes', $item?->notes) }}</textarea></div>
    <div class="sm:col-span-2"><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white" type="submit">{{ $button }}</button></div>
</form>
