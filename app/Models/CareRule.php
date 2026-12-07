<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'plant_id', 'task_type', 'interval_days_warm', 'interval_days_cold', 'fertilizer_id', 'start_date', 'end_date', 'instruction', 'is_active', 'sync_version'])]
class CareRule extends Model
{
    use SoftDeletes, Syncable;

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date',
            'is_active' => 'boolean', 'interval_days_warm' => 'integer', 'interval_days_cold' => 'integer', 'sync_version' => 'integer', 'client_updated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function fertilizer()
    {
        return $this->belongsTo(Fertilizer::class);
    }

    public function careTasks()
    {
        return $this->hasMany(CareTask::class);
    }
}
