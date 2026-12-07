<?php

namespace App\Services;

use App\Models\CareRule;
use App\Models\CatalogFertilizer;
use App\Models\CatalogPlant;
use App\Models\Plant;

class CatalogPlantDefaults
{
    public function ensure($user, Plant $plant, CatalogPlant $catalogPlant): void
    {
        $settings = $user->settings;
        $start = now($settings?->timezone ?: config('app.timezone'))->startOfDay();
        $end = $start->copy()->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1);
        CareRule::firstOrCreate(
            ['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering'],
            ['interval_days_warm' => $catalogPlant->watering_interval_warm ?: $catalogPlant->watering_interval_days,
                'interval_days_cold' => $catalogPlant->watering_interval_cold ?: $catalogPlant->watering_interval_days,
                'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'instruction' => 'برنامه اولیه کتابخانه؛ رطوبت واقعی خاک را بررسی کنید.', 'is_active' => true],
        );
        $fertilizerCatalog = str_contains($catalogPlant->name, 'کاکتوس') ? CatalogFertilizer::where('name', 'کود مخصوص کاکتوس')->first() : CatalogFertilizer::where('name', 'کود NPK 10-10-10')->first();
        if (! $fertilizerCatalog) {
            return;
        }
        $fertilizer = $user->fertilizers()->firstOrCreate(['name' => $fertilizerCatalog->name], $fertilizerCatalog->only(['composition', 'application_notes', 'safety_notes']));
        $plant->fertilizers()->syncWithoutDetaching([$fertilizer->id]);
        CareRule::firstOrCreate(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'fertilizing', 'fertilizer_id' => $fertilizer->id], ['interval_days_warm' => 30, 'interval_days_cold' => 30, 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'instruction' => 'فقط طبق برچسب کود و در زمان رشد مصرف شود.', 'is_active' => true]);
    }
}
