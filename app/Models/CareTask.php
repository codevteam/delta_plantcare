<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'plant_id', 'care_rule_id', 'task_type', 'fertilizer_id', 'due_date', 'status', 'completed_at', 'notes', 'generation_key', 'sync_version'])]
class CareTask extends Model
{
    use SoftDeletes, Syncable;

    protected function casts(): array
    {
        return [
            'due_date' => 'date', 'completed_at' => 'datetime', 'sync_version' => 'integer', 'client_updated_at' => 'datetime',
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

    public function careRule()
    {
        return $this->belongsTo(CareRule::class);
    }

    public function fertilizer()
    {
        return $this->belongsTo(Fertilizer::class);
    }
}
