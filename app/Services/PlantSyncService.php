<?php

namespace App\Services;

use App\Models\Plant;
use App\Models\User;
use Carbon\CarbonImmutable;

class PlantSyncService
{
    public function apply(User $user, array $change): array
    {
        $incomingAt = CarbonImmutable::parse($change['updated_at']);
        $plant = $user->plants()->withTrashed()->where('client_uuid', $change['client_uuid'])->first();

        if (! $plant && ! empty($change['id'])) {
            $plant = $user->plants()->withTrashed()->find($change['id']);
            if ($plant && $plant->client_uuid !== $change['client_uuid']) {
                return ['accepted' => false, 'reason' => 'identity_conflict', 'id' => $plant->id];
            }
        }

        if ($plant && $plant->client_updated_at && $incomingAt->lessThan($plant->client_updated_at)) {
            return ['accepted' => false, 'reason' => 'stale', 'plant' => $this->payload($plant)];
        }

        $plant = $plant ?: new Plant(['user_id' => $user->id]);
        $plant->fill([
            'name' => $change['name'],
            'scientific_name' => $change['scientific_name'] ?? null,
            'notes' => $change['notes'] ?? null,
            'is_active' => (bool) ($change['is_active'] ?? true),
            'sync_version' => ($plant->sync_version ?? 0) + 1,
        ]);
        $plant->setAttribute('client_uuid', $change['client_uuid']);
        $plant->setAttribute('client_updated_at', $incomingAt);
        $plant->save();

        if (! empty($change['deleted_at'])) {
            $plant->tombstoneWithDependents();
        } elseif ($plant->trashed()) {
            $plant->restore();
        }

        return ['accepted' => true, 'plant' => $this->payload($plant->fresh())];
    }

    public function payload(Plant $plant): array
    {
        return [
            'id' => $plant->id,
            'client_uuid' => $plant->client_uuid,
            'name' => $plant->name,
            'scientific_name' => $plant->scientific_name,
            'image_path' => $plant->image_path,
            'notes' => $plant->notes,
            'is_active' => $plant->is_active,
            'sync_version' => $plant->sync_version,
            'deleted_at' => $plant->deleted_at?->toISOString(),
            'updated_at' => $plant->client_updated_at?->toISOString(),
        ];
    }
}
