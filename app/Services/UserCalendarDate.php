<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use IntlCalendar;

class UserCalendarDate
{
    public function format(CarbonInterface $date, string $calendar, string $timezone): string
    {
        if ($calendar === 'gregorian') return $date->setTimezone($timezone)->toDateString();
        $calendarName = $calendar === 'solar_hijri' ? 'persian' : 'islamic';
        $intl = IntlCalendar::createInstance(new \DateTimeZone($timezone), "en_US@calendar={$calendarName}");
        $intl->setTime($date->setTimezone($timezone)->getTimestamp() * 1000);
        return sprintf('%04d-%02d-%02d', $intl->get(IntlCalendar::FIELD_YEAR), $intl->get(IntlCalendar::FIELD_MONTH) + 1, $intl->get(IntlCalendar::FIELD_DAY_OF_MONTH));
    }

    public function parse(?string $value, string $calendar, string $timezone): CarbonImmutable
    {
        $value = trim((string) $value);
        if ($value === '') {
            return CarbonImmutable::now($timezone)->startOfDay();
        }

        if (! in_array($calendar, ['solar_hijri', 'lunar_hijri'], true)) {
            return CarbonImmutable::parse($value, $timezone)->startOfDay();
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        $calendarName = $calendar === 'solar_hijri' ? 'persian' : 'islamic';
        $intl = IntlCalendar::createInstance(new \DateTimeZone($timezone), "en_US@calendar={$calendarName}");
        $intl->setLenient(false);
        $intl->set($year, $month - 1, $day, 0, 0, 0);

        return CarbonImmutable::createFromTimestampMs($intl->getTime(), $timezone)->startOfDay();
    }
}
