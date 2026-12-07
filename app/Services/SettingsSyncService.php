<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;

class SettingsSyncService
{
    /**
     * Apply one complete settings snapshot using the client timestamp as the merge clock.
     */
    public function apply(User $user, array $change): array
    {
        $incomingAt = CarbonImmutable::parse($change['updated_at'] ?? now()->toISOString());
        $settings = UserSetting::where('user_id', $user->id)->first();
        $currentAt = $settings?->client_updated_at ?: $settings?->updated_at;

        if ($settings && $currentAt && $incomingAt->lessThan($currentAt)) {
            return ['accepted' => false, 'reason' => 'stale', 'settings' => $this->payload($settings)];
        }

        if (array_intersect($change['warm_months'], $change['cold_months'])) {
            return ['accepted' => false, 'reason' => 'invalid_season_split'];
        }

        $data = [
            'locale' => $change['locale'],
            'calendar_type' => $change['calendar_type'],
            'week_start' => $change['week_start'],
            'warm_months' => array_values(array_unique(array_map('intval', $change['warm_months']))),
            'cold_months' => array_values(array_unique(array_map('intval', $change['cold_months']))),
            'season_mode' => $change['season_mode'],
            'timezone' => $change['timezone'],
            'schedule_horizon_days' => (int) $change['schedule_horizon_days'],
            'care_plan_warning_enabled' => (bool) ($change['care_plan_warning_enabled'] ?? true),
            'client_uuid' => $change['client_uuid'] ?? $settings?->client_uuid,
            'client_updated_at' => $incomingAt,
        ];

        $settings = $settings ?: new UserSetting(['user_id' => $user->id]);
        $settings->fill($data);
        $settings->setAttribute('client_uuid', $data['client_uuid'] ?: $settings->client_uuid);
        $settings->setAttribute('client_updated_at', $incomingAt);
        $settings->save();

        return ['accepted' => true, 'settings' => $this->payload($settings->fresh())];
    }

    public function payload(UserSetting $settings): array
    {
        return [
            'client_uuid' => $settings->client_uuid,
            'locale' => $settings->locale,
            'calendar_type' => $settings->calendar_type,
            'week_start' => $settings->week_start,
            'warm_months' => $settings->warm_months,
            'cold_months' => $settings->cold_months,
            'season_mode' => $settings->season_mode,
            'timezone' => $settings->timezone,
            'schedule_horizon_days' => $settings->schedule_horizon_days,
            'care_plan_warning_enabled' => (bool) $settings->care_plan_warning_enabled,
            'updated_at' => $settings->client_updated_at?->toISOString(),
        ];
    }
}
