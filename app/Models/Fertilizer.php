<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'category', 'name', 'item_type', 'composition', 'ph', 'drainage', 'application_notes', 'safety_notes', 'notes', 'is_depleted', 'sync_version'])]
class Fertilizer extends Model
{
    use SoftDeletes, Syncable;

    protected function casts(): array
    {
        return ['is_depleted' => 'boolean', 'sync_version' => 'integer', 'client_updated_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plants()
    {
        return $this->belongsToMany(Plant::class)
            ->withPivot(['usage_notes', 'dosage_text', 'client_uuid', 'client_updated_at', 'deleted_at'])
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }

    public function careRules()
    {
        return $this->hasMany(CareRule::class);
    }

    public function careTasks()
    {
        return $this->hasMany(CareTask::class);
    }
}
