<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'locale', 'calendar_type', 'week_start', 'warm_months', 'cold_months', 'season_mode', 'timezone', 'schedule_horizon_days', 'care_plan_warning_enabled', 'sync_version'])]
class UserSetting extends Model
{
    use Syncable;

    protected $table = 'user_settings';

    protected function casts(): array
    {
        return [
            'warm_months' => 'array', 'cold_months' => 'array',
            'schedule_horizon_days' => 'integer', 'care_plan_warning_enabled' => 'boolean', 'sync_version' => 'integer', 'client_updated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
