<?php

namespace App\Services;

use App\Models\CareRule;
use App\Models\User;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use IntlCalendar;

class CareTaskGenerator
{
    public function generate(User $user, DateTimeInterface|string $startDate, int $durationDays): int
    {
        $settings = UserSetting::firstOrCreate(['user_id' => $user->id], [
            'locale' => 'fa', 'calendar_type' => 'solar_hijri',
            'warm_months' => [1, 2, 3, 4, 5, 6], 'cold_months' => [7, 8, 9, 10, 11, 12],
            'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 365,
        ]);
        $start = CarbonImmutable::parse($startDate, $settings->timezone ?: 'UTC')->startOfDay();
        $end = $start->addDays(max(0, $durationDays - 1));
        $created = 0;

        $today = CarbonImmutable::now($settings->timezone ?: 'UTC')->startOfDay();
        CareRule::where('user_id', $user->id)->where('is_active', true)->whereNotNull('end_date')->whereDate('end_date', '<', $today->toDateString())->get()->each->delete();

        $rules = CareRule::where('user_id', $user->id)->where('is_active', true)->with(['plant', 'fertilizer'])->get();
        foreach ($rules as $rule) {
            $ruleStart = $rule->start_date ? CarbonImmutable::parse($rule->start_date, $settings->timezone) : $start;
            $ruleEnd = $rule->end_date ? CarbonImmutable::parse($rule->end_date, $settings->timezone) : $end;
            if ($rule->end_date && $ruleEnd->lessThan($today)) {
                $rule->delete();

                continue;
            }

            $lastDue = $rule->careTasks()->orderByDesc('due_date')->value('due_date');
            $date = $lastDue
                ? CarbonImmutable::parse($lastDue, $settings->timezone)->startOfDay()
                : $ruleStart->subDay();

            while (true) {
                $date = $this->nextDueDate($date, $rule, $settings, $ruleStart);
                if ($date->greaterThan($end) || $date->greaterThan($ruleEnd)) {
                    break;
                }
                if ($date->lessThan($start)) {
                    continue;
                }
                $task = $rule->careTasks()->firstOrCreate(
                    ['generation_key' => "rule:{$rule->id}:{$date->toDateString()}"],
                    ['user_id' => $user->id, 'plant_id' => $rule->plant_id, 'task_type' => $rule->task_type,
                        'fertilizer_id' => $rule->fertilizer_id, 'due_date' => $date->toDateString(), 'status' => 'pending',
                        'notes' => $rule->instruction, 'sync_version' => 1],
                );
                $created += (int) $task->wasRecentlyCreated;
            }
        }

        return $created;
    }

    private function nextDueDate(CarbonImmutable $lastDue, CareRule $rule, object $settings, CarbonImmutable $ruleStart): CarbonImmutable
    {
        if ($lastDue->lessThan($ruleStart)) {
            return $ruleStart;
        }

        $nextDay = $lastDue->addDay();
        $season = $this->seasonForDate($nextDay, $settings);
        $interval = $season === 'warm' ? $rule->interval_days_warm : $rule->interval_days_cold;

        return $lastDue->addDays(max(1, (int) $interval));
    }

    private function seasonForDate(CarbonImmutable $date, object $settings): ?string
    {
        $month = $this->calendarMonth($date, $settings->calendar_type, $settings->timezone);
        $warm = array_map('intval', $settings->warm_months ?: []);
        $cold = array_map('intval', $settings->cold_months ?: []);

        if (in_array($month, $warm, true)) {
            return 'warm';
        }
        if (in_array($month, $cold, true)) {
            return 'cold';
        }

        return null;
    }

    private function calendarMonth(CarbonImmutable $date, string $calendar, string $timezone): int
    {
        $calendarName = match ($calendar) {
            'solar_hijri' => 'persian', 'lunar_hijri' => 'islamic', default => 'gregorian',
        };
        $intlCalendar = IntlCalendar::createInstance(new \DateTimeZone($timezone ?: 'UTC'), "en_US@calendar={$calendarName}");
        $intlCalendar->setTime($date->getTimestamp() * 1000);

        return $intlCalendar->get(IntlCalendar::FIELD_MONTH) + 1;
    }
}
