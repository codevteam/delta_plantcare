<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['user_id', 'name', 'scientific_name', 'image_path', 'notes', 'is_active', 'sync_version'])]
class Plant extends Model
{
    use SoftDeletes, Syncable;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sync_version' => 'integer', 'client_updated_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fertilizers()
    {
        return $this->belongsToMany(Fertilizer::class)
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

    public function tombstoneWithDependents(): void
    {
        DB::transaction(function (): void {
            $this->careTasks()->get()->each->delete();
            $this->careRules()->get()->each->delete();
            if (! $this->trashed()) {
                $this->delete();
            }
        });
    }
}
