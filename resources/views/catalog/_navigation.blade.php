<nav aria-label="{{ __('دسته‌بندی منابع') }}" class="flex flex-wrap gap-2">
    <a href="{{ route('catalog.plants') }}" class="rounded-lg border border-stone-300 px-3 py-2 {{ ($activeResource ?? '') === 'plants' ? 'bg-emerald-50 font-semibold text-emerald-800' : '' }}">{{ __('گیاهان') }}</a>
    <a href="{{ route('catalog.fertilizers') }}" class="rounded-lg border border-stone-300 px-3 py-2 {{ ($activeResource ?? '') === 'fertilizers' ? 'bg-emerald-50 font-semibold text-emerald-800' : '' }}">{{ __('کودها') }}</a>
    <a href="{{ route('catalog.soils') }}" class="rounded-lg border border-stone-300 px-3 py-2 {{ ($activeResource ?? '') === 'growing_media' ? 'bg-emerald-50 font-semibold text-emerald-800' : '' }}">{{ __('بسترهای کشت') }}</a>
</nav>
