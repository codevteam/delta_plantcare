<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'device_id', 'operation_id', 'entity_type', 'client_uuid', 'operation', 'client_updated_at', 'payload_hash', 'applied_at'])]
class SyncOperation extends Model
{
    protected function casts(): array
    {
        return [
            'client_updated_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
