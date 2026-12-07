<nav aria-label="{{ __('auth.language_switcher') }}" class="mt-6 flex flex-wrap justify-center gap-2 text-xs">
    @foreach (['fa' => 'فارسی', 'en' => 'English', 'ar' => 'العربية', 'de' => 'Deutsch', 'fr' => 'Français'] as $code => $label)
        <a href="{{ request()->url() }}?lang={{ $code }}" class="rounded-full border px-3 py-1.5 {{ app()->getLocale() === $code ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-stone-300 text-stone-600' }}" @if (app()->getLocale() === $code) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
