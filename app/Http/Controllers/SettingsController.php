<?php

namespace App\Http\Controllers;

use App\Models\UserSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function guestEdit(Request $request)
    {
        $settings = new UserSetting($this->defaults());
        $calendarType = $settings->calendar_type;
        $timezone = $settings->timezone;
        $seasonDefaults = $this->seasonDefaults($calendarType, $timezone);
        $warmMonths = $seasonDefaults['warm'];
        $coldMonths = $seasonDefaults['cold'];
        $monthLabels = $this->monthLabels($calendarType, app()->getLocale());
        $seasonDefaultsByCalendar = collect(['solar_hijri', 'lunar_hijri', 'gregorian'])->mapWithKeys(fn (string $calendar) => [$calendar => $this->seasonDefaults($calendar, $timezone)])->all();
        $southernTimezones = collect(timezone_identifiers_list())->filter(fn (string $zone) => $this->isSouthernHemisphere($zone))->values()->all();
        $timezones = collect(timezone_identifiers_list())->filter(fn (string $zone) => ! str_starts_with($zone, 'Etc/'))->values()->all();

        return view('settings.edit', compact('settings', 'timezones', 'seasonDefaults', 'seasonDefaultsByCalendar', 'southernTimezones', 'warmMonths', 'coldMonths', 'monthLabels'));
    }

    public function edit(Request $request)
    {
        $settings = $request->user()->settings ?: $request->user()->settings()->create($this->defaults());
        $calendarType = old('calendar_type', $settings->calendar_type);
        $timezone = old('timezone', $settings->timezone);
        $seasonDefaults = $this->seasonDefaults($calendarType, $timezone);
        $warmMonths = old('warm_months', $settings->season_mode === 'system' ? $seasonDefaults['warm'] : ($settings->warm_months ?: $seasonDefaults['warm']));
        $coldMonths = old('cold_months', $settings->season_mode === 'system' ? $seasonDefaults['cold'] : ($settings->cold_months ?: $seasonDefaults['cold']));
        $monthLabels = $this->monthLabels($calendarType, app()->getLocale());
        $seasonDefaultsByCalendar = collect(['solar_hijri', 'lunar_hijri', 'gregorian'])->mapWithKeys(fn (string $calendar) => [$calendar => $this->seasonDefaults($calendar, $timezone)])->all();
        $southernTimezones = collect(timezone_identifiers_list())->filter(fn (string $timezone) => $this->isSouthernHemisphere($timezone))->values()->all();

        $timezones = collect(timezone_identifiers_list())
            ->filter(fn (string $timezone) => ! str_starts_with($timezone, 'Etc/'))
            ->values()
            ->all();

        return view('settings.edit', compact('settings', 'timezones', 'seasonDefaults', 'seasonDefaultsByCalendar', 'southernTimezones', 'warmMonths', 'coldMonths', 'monthLabels'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['fa', 'en', 'ar', 'de', 'fr'])],
            'calendar_type' => ['required', Rule::in(['solar_hijri', 'lunar_hijri', 'gregorian'])],
            'week_start' => ['required', Rule::in(['saturday', 'sunday', 'monday'])],
            'warm_months' => ['required', 'array'],
            'warm_months.*' => ['integer', 'between:1,12'],
            'cold_months' => ['nullable', 'array'],
            'cold_months.*' => ['integer', 'between:1,12'],
            'season_mode' => ['required', Rule::in(['system', 'custom'])],
            'timezone' => ['required', 'timezone'],
            'schedule_horizon_days' => ['required', 'integer', 'between:1,1095'],
            'care_plan_warning_enabled' => ['sometimes', 'boolean'],
        ]);

        $data['warm_months'] = array_values(array_unique(array_map('intval', $data['warm_months'])));
        $data['cold_months'] = array_values(array_unique(array_map('intval', $data['cold_months'] ?? array_diff(range(1, 12), $data['warm_months']))));
        $data['care_plan_warning_enabled'] = $request->boolean('care_plan_warning_enabled', true);
        if ($data['season_mode'] === 'system') {
            $defaults = $this->seasonDefaults($data['calendar_type'], $data['timezone']);
            $data['warm_months'] = $defaults['warm'];
            $data['cold_months'] = $defaults['cold'];
        }
        $allMonths = array_merge($data['warm_months'], $data['cold_months']);
        if (array_intersect($data['warm_months'], $data['cold_months']) || count(array_unique($allMonths)) !== 12) {
            return back()->withErrors(['warm_months' => __('هر ماه باید فقط در یکی از دو فصل گرم یا سرد قرار بگیرد.')])->withInput();
        }

        $request->user()->settings()->updateOrCreate([], $data);

        return redirect()->route('settings.edit')->with('success', __('تنظیمات ذخیره شد.'));
    }

    private function defaults(): array
    {
        return [
            'locale' => 'fa', 'calendar_type' => 'solar_hijri', 'week_start' => 'saturday',
            'warm_months' => [1, 2, 3, 4, 5, 6], 'cold_months' => [7, 8, 9, 10, 11, 12],
            'season_mode' => 'system', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 365,
        ];
    }

    private function seasonDefaults(string $calendar, string $timezone): array
    {
        $southernHemisphere = $this->isSouthernHemisphere($timezone);

        $first = $calendar === 'solar_hijri' ? [1, 2, 3, 4, 5, 6] : [4, 5, 6, 7, 8, 9];
        if ($southernHemisphere) {
            $first = $calendar === 'solar_hijri' ? [7, 8, 9, 10, 11, 12] : [10, 11, 12, 1, 2, 3];
        }

        return ['warm' => $first, 'cold' => array_values(array_diff(range(1, 12), $first))];
    }

    private function isSouthernHemisphere(string $timezone): bool
    {
        try {
            return (timezone_location_get(new \DateTimeZone($timezone))['latitude'] ?? 0) < 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function monthLabels(string $calendar, string $locale): array
    {
        $months = [
            'fa' => [
                'solar_hijri' => ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
                'lunar_hijri' => ['محرم', 'صفر', 'ربیع‌الاول', 'ربیع‌الثانی', 'جمادی‌الاول', 'جمادی‌الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذیقعده', 'ذیحجه'],
                'gregorian' => ['ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'],
            ],
            'en' => [
                'solar_hijri' => ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad', 'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'],
                'lunar_hijri' => ['Muharram', 'Safar', 'Rabi al-awwal', 'Rabi al-thani', 'Jumada al-awwal', 'Jumada al-thani', 'Rajab', 'Sha’ban', 'Ramadan', 'Shawwal', 'Dhu al-Qidah', 'Dhu al-Hijjah'],
                'gregorian' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            ],
            'ar' => [
                'solar_hijri' => ['فروردين', 'أرديبهشت', 'خرداد', 'تير', 'مرداد', 'شهريور', 'مهر', 'آبان', 'آذر', 'دي', 'بهمن', 'إسفند'],
                'lunar_hijri' => ['محرم', 'صفر', 'ربيع الأول', 'ربيع الثاني', 'جمادى الأولى', 'جمادى الثانية', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'],
                'gregorian' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
            ],
            'de' => [
                'solar_hijri' => ['Farvardin', 'Ordibehesht', 'Chordat', 'Tir', 'Mordad', 'Schahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'],
                'lunar_hijri' => ['Muharram', 'Safar', 'Rabi I', 'Rabi II', 'Dschumada I', 'Dschumada II', 'Radschab', 'Schaʿbān', 'Ramadan', 'Schawwal', 'Dhu l-Qaʿda', 'Dhu l-Hiddscha'],
                'gregorian' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
            ],
            'fr' => [
                'solar_hijri' => ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad', 'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'],
                'lunar_hijri' => ['Mouharram', 'Safar', 'Rabi I', 'Rabi II', 'Joumada I', 'Joumada II', 'Rajab', 'Chaabane', 'Ramadan', 'Chawwal', 'Dhou al-Qi’da', 'Dhou al-Hijja'],
                'gregorian' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
            ],
        ];

        return $months[$locale][$calendar] ?? $months['fa'][$calendar];
    }
}
