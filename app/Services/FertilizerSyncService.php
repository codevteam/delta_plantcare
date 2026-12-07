<?php

namespace App\Services;

use App\Models\Fertilizer;
use App\Models\User;
use Carbon\CarbonImmutable;

class FertilizerSyncService
{
    public function apply(User $user, array $change): array
    {
        $incomingAt = CarbonImmutable::parse($change['updated_at']);
        $fertilizer = $user->fertilizers()->withTrashed()->where('client_uuid', $change['client_uuid'])->first();

        if (! $fertilizer && ! empty($change['id'])) {
            $fertilizer = $user->fertilizers()->withTrashed()->find($change['id']);
            if ($fertilizer && $fertilizer->client_uuid !== $change['client_uuid']) {
                return ['accepted' => false, 'reason' => 'identity_conflict', 'id' => $fertilizer->id];
            }
        }

        if ($fertilizer && $fertilizer->client_updated_at && $incomingAt->lessThan($fertilizer->client_updated_at)) {
            return ['accepted' => false, 'reason' => 'stale', 'fertilizer' => $this->payload($fertilizer)];
        }

        $fertilizer = $fertilizer ?: new Fertilizer(['user_id' => $user->id]);
        $fertilizer->fill([
            'category' => $change['category'] ?? 'fertilizer',
            'name' => $change['name'],
            'item_type' => $change['item_type'] ?? null,
            'composition' => $change['composition'] ?? null,
            'ph' => $change['ph'] ?? null,
            'drainage' => $change['drainage'] ?? null,
            'application_notes' => $change['application_notes'] ?? null,
            'safety_notes' => $change['safety_notes'] ?? null,
            'notes' => $change['notes'] ?? null,
            'is_depleted' => $change['is_depleted'] ?? (bool) $fertilizer->is_depleted,
            'sync_version' => ($fertilizer->sync_version ?? 0) + 1,
        ]);
        $fertilizer->setAttribute('client_uuid', $change['client_uuid']);
        $fertilizer->setAttribute('client_updated_at', $incomingAt);
        $fertilizer->save();

        if (! empty($change['deleted_at'])) {
            if (! $fertilizer->trashed()) $fertilizer->delete();
        } elseif ($fertilizer->trashed()) {
            $fertilizer->restore();
        }

        return ['accepted' => true, 'fertilizer' => $this->payload($fertilizer->fresh())];
    }

    public function payload(Fertilizer $fertilizer): array
    {
        return [
            'id' => $fertilizer->id,
            'client_uuid' => $fertilizer->client_uuid,
            'category' => $fertilizer->category ?: 'fertilizer',
            'name' => $fertilizer->name,
            'item_type' => $fertilizer->item_type,
            'composition' => $fertilizer->composition,
            'ph' => $fertilizer->ph,
            'drainage' => $fertilizer->drainage,
            'application_notes' => $fertilizer->application_notes,
            'safety_notes' => $fertilizer->safety_notes,
            'notes' => $fertilizer->notes,
            'is_depleted' => $fertilizer->is_depleted,
            'sync_version' => $fertilizer->sync_version,
            'deleted_at' => $fertilizer->deleted_at?->toISOString(),
            'updated_at' => $fertilizer->client_updated_at?->toISOString(),
        ];
    }
}
