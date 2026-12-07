<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait Syncable
{
    public static function bootSyncable(): void
    {
        static::creating(function (Model $model): void {
            $model->setAttribute('client_uuid', $model->getAttribute('client_uuid') ?: (string) Str::uuid());
            $model->setAttribute('client_updated_at', $model->getAttribute('client_updated_at') ?: now());
        });

        static::updating(function (Model $model): void {
            if (! $model->isDirty('client_updated_at')) {
                $model->setAttribute('client_updated_at', now());
            }
        });

        static::deleting(function (Model $model): void {
            if (method_exists($model, 'runSoftDelete')) {
                $model->setAttribute('client_updated_at', now());
                $model->saveQuietly();
            }
        });
    }
}
