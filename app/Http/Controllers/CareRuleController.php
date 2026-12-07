<?php

namespace App\Http\Controllers;

use App\Models\CareRule;
use App\Services\UserCalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CareRuleController extends Controller
{
    public function index(Request $request, int $plant)
    {
        $plant = $request->user()->plants()->with(['fertilizers', 'careRules.fertilizer'])->findOrFail($plant);
        $plant->setRelation('soils', $request->user()->fertilizers()->where('category', 'soil')->orderBy('name')->get());
        $settings = $request->user()->settings;
        $timezone = $settings?->timezone ?: config('app.timezone');
        CareRule::where('user_id', $request->user()->id)->where('is_active', true)->whereNotNull('end_date')->whereDate('end_date', '<', now($timezone)->startOfDay()->toDateString())->get()->each->delete();
        $plant->load(['fertilizers', 'careRules.fertilizer']);
        $calendar = $settings?->calendar_type ?: 'solar_hijri';
        $startDate = now($timezone)->toDateString();
        $endDate = now($timezone)->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)->toDateString();
        $calendarDate = app(UserCalendarDate::class);
        $startDateDisplay = $calendarDate->format(now($timezone)->startOfDay(), $calendar, $timezone);
        $endDateDisplay = $calendarDate->format(now($timezone)->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)->startOfDay(), $calendar, $timezone);

        return view('care-rules.index', compact('plant', 'startDate', 'endDate', 'startDateDisplay', 'endDateDisplay', 'calendar'));
    }

    public function edit(Request $request, int $plant, int $careRule)
    {
        $plant = $request->user()->plants()->with('fertilizers')->findOrFail($plant);
        $plant->setRelation('soils', $request->user()->fertilizers()->where('category', 'soil')->orderBy('name')->get());
        $rule = $plant->careRules()->findOrFail($careRule);
        $settings = $request->user()->settings;
        $timezone = $settings?->timezone ?: config('app.timezone');
        $calendar = $settings?->calendar_type ?: 'solar_hijri';
        $dateFormatter = app(UserCalendarDate::class);
        $startDate = $rule->start_date?->toDateString() ?: now($timezone)->toDateString();
        $endDate = $rule->end_date?->toDateString() ?: now($timezone)->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)->toDateString();
        $startDateDisplay = $dateFormatter->format(CarbonImmutable::parse($startDate, $timezone), $calendar, $timezone);
        $endDateDisplay = $dateFormatter->format(CarbonImmutable::parse($endDate, $timezone), $calendar, $timezone);

        return view('care-rules.edit', compact('plant', 'rule', 'startDate', 'endDate', 'startDateDisplay', 'endDateDisplay', 'calendar'));
    }

    public function update(Request $request, int $plant, int $careRule)
    {
        $plantModel = $request->user()->plants()->findOrFail($plant);
        $rule = $plantModel->careRules()->findOrFail($careRule);
        $data = $this->validated($request, $plantModel);
        $rule->update($this->normalizeDates($data, $request));

        return redirect()->route('plants.care', $plantModel)->with('success', __('برنامه مراقبت ویرایش شد.'));
    }

    public function store(Request $request, int $plant)
    {
        $plant = $request->user()->plants()->findOrFail($plant);
        $data = $request->validate([
            'task_type' => ['required', Rule::in(['watering', 'fertilizing', 'repotting', 'other'])],
            'interval_days_warm' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_days_cold' => ['required', 'integer', 'min:1', 'max:365'],
            'fertilizer_id' => ['nullable', 'integer', Rule::exists('fertilizers', 'id')->where('user_id', $request->user()->id)],
            'start_date' => ['nullable', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'], 'end_date' => ['nullable', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'],
            'instruction' => ['nullable', 'string', 'max:5000'],
        ]);
        $data = $this->normalizeDates($data, $request);
        if ($data['task_type'] === 'repotting' && ! $request->user()->fertilizers()->whereKey($data['fertilizer_id'] ?? 0)->where('category', 'soil')->exists()) {
            return redirect()->route('plants.care', $plant)->withErrors(['fertilizer_id' => __('visual.growing_medium_required')])->withInput();
        }
        if ($data['task_type'] === 'fertilizing' && ! $plant->fertilizers()->wherePivot('fertilizer_id', $data['fertilizer_id'] ?? 0)->where('category', 'fertilizer')->exists()) {
            return redirect()->route('plants.care', $plant)->withErrors(['fertilizer_id' => 'این کود ابتدا باید به گیاه متصل شود.'])->withInput();
        }
        $data['user_id'] = $request->user()->id;
        $data['plant_id'] = $plant->id;
        $data['is_active'] = true;
        CareRule::create($data);

        return redirect()->route('plants.care', $plant)->with('success', __('visual.care_rule_saved'));
    }

    public function destroy(Request $request, int $plant, int $careRule)
    {
        $plant = $request->user()->plants()->findOrFail($plant);
        $plant->careRules()->findOrFail($careRule)->delete();

        return redirect()->route('plants.care', $plant)->with('success', __('برنامه مراقبت حذف شد.'));
    }

    private function validated(Request $request, $plant): array
    {
        $data = $request->validate([
            'task_type' => ['required', Rule::in(['watering', 'fertilizing', 'repotting', 'other'])],
            'interval_days_warm' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_days_cold' => ['required', 'integer', 'min:1', 'max:365'],
            'fertilizer_id' => ['nullable', 'integer', Rule::exists('fertilizers', 'id')->where('user_id', $request->user()->id)],
            'start_date' => ['nullable', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'], 'end_date' => ['nullable', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'],
            'instruction' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($data['task_type'] === 'repotting' && ! $request->user()->fertilizers()->whereKey($data['fertilizer_id'] ?? 0)->where('category', 'soil')->exists()) {
            abort(redirect()->route('plants.care', $plant)->withErrors(['fertilizer_id' => __('visual.growing_medium_required')])->withInput());
        }
        if ($data['task_type'] === 'fertilizing' && ! $plant->fertilizers()->wherePivot('fertilizer_id', $data['fertilizer_id'] ?? 0)->where('category', 'fertilizer')->exists()) {
            abort(redirect()->route('plants.care', $plant)->withErrors(['fertilizer_id' => 'این کود ابتدا باید به گیاه متصل شود.'])->withInput());
        }

        return $data;
    }

    private function normalizeDates(array $data, Request $request): array
    {
        $settings = $request->user()->settings;
        $calendar = $request->input('date_calendar', $settings?->calendar_type ?: 'solar_hijri');
        $timezone = $settings?->timezone ?: config('app.timezone');
        $parser = app(UserCalendarDate::class);
        foreach (['start_date', 'end_date'] as $field) {
            if (! empty($data[$field])) {
                try {
                    $data[$field] = $parser->parse($data[$field], $calendar, $timezone)->toDateString();
                } catch (\Throwable) {
                    abort(redirect()->back()->withErrors([$field => 'تاریخ واردشده معتبر نیست.'])->withInput());
                }
            }
        }
        $start = $data['start_date'] ?? now($timezone)->startOfDay()->toDateString();
        $data['start_date'] = $start;
        $data['end_date'] = $data['end_date'] ?? CarbonImmutable::parse($start, $timezone)
            ->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)
            ->toDateString();
        if (! empty($data['start_date']) && ! empty($data['end_date']) && $data['end_date'] < $data['start_date']) {
            abort(redirect()->back()->withErrors(['end_date' => 'پایان برنامه باید بعد از شروع باشد.'])->withInput());
        }

        return $data;
    }
}
