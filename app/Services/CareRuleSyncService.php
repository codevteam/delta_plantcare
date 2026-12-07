<?php

namespace App\Services;

use App\Models\CareRule;
use App\Models\User;
use Carbon\CarbonImmutable;

class CareRuleSyncService
{
    public function apply(User $user, array $change): array
    {
        $incomingAt = CarbonImmutable::parse($change['updated_at']);
        $plant = $user->plants()->withTrashed()->where('client_uuid', $change['plant_client_uuid'] ?? '')->first()
            ?: $user->plants()->withTrashed()->find($change['plant_id']);
        if (! $plant) {
            return ['accepted' => false, 'reason' => 'not_found'];
        }

        $rule = ! empty($change['client_uuid'])
            ? $plant->careRules()->withTrashed()->where('client_uuid', $change['client_uuid'])->first()
            : null;
        if (! $rule && ! empty($change['id'])) {
            $rule = $plant->careRules()->withTrashed()->find($change['id']);
        }
        if ($rule && $rule->client_updated_at && $incomingAt->lessThan($rule->client_updated_at)) {
            return ['accepted' => false, 'reason' => 'stale', 'care_rule' => $this->payload($rule)];
        }

        if (($change['operation'] ?? 'upsert') === 'delete') {
            if (! $rule) {
                return ['accepted' => true, 'reason' => 'already_deleted'];
            }
            $rule->delete();
            $rule->setAttribute('client_updated_at', $incomingAt);
            $rule->saveQuietly();

            return ['accepted' => true, 'care_rule' => $this->payload($rule->fresh())];
        }

        if (! isset($change['task_type'], $change['interval_days_warm'], $change['interval_days_cold'])) {
            return ['accepted' => false, 'reason' => 'invalid_payload'];
        }

        $fertilizer = null;
        if (! empty($change['fertilizer_client_uuid'])) {
            $fertilizer = $user->fertilizers()->withTrashed()->where('client_uuid', $change['fertilizer_client_uuid'])->first();
        }
        if (! $fertilizer && ! empty($change['fertilizer_id'])) {
            $fertilizer = $user->fertilizers()->withTrashed()->find($change['fertilizer_id']);
        }
        if ($change['task_type'] === 'repotting' && (! $fertilizer || $fertilizer->category !== 'soil')) {
            return ['accepted' => false, 'reason' => 'soil_required'];
        }
        if ($change['task_type'] === 'fertilizing' && (! $fertilizer || $fertilizer->category !== 'fertilizer' || ! $plant->fertilizers()->whereKey($fertilizer->id)->exists())) {
            return ['accepted' => false, 'reason' => 'fertilizer_not_attached'];
        }

        $rule = $rule ?: new CareRule(['user_id' => $user->id, 'plant_id' => $plant->id]);
        $rule->fill([
            'task_type' => $change['task_type'],
            'interval_days_warm' => $change['interval_days_warm'],
            'interval_days_cold' => $change['interval_days_cold'],
            'fertilizer_id' => $fertilizer?->id,
            'start_date' => $change['start_date'] ?? null,
            'end_date' => $change['end_date'] ?? null,
            'instruction' => $change['instruction'] ?? null,
            'is_active' => (bool) ($change['is_active'] ?? true),
            'sync_version' => ($rule->sync_version ?? 0) + 1,
        ]);
        $rule->setAttribute('client_uuid', $change['client_uuid']);
        $rule->setAttribute('client_updated_at', $incomingAt);
        $rule->save();

        return ['accepted' => true, 'care_rule' => $this->payload($rule->fresh())];
    }

    public function payload(CareRule $rule): array
    {
        return [
            'id' => $rule->id,
            'client_uuid' => $rule->client_uuid,
            'plant_id' => $rule->plant_id,
            'plant_client_uuid' => $rule->plant?->client_uuid,
            'task_type' => $rule->task_type,
            'interval_days_warm' => $rule->interval_days_warm,
            'interval_days_cold' => $rule->interval_days_cold,
            'fertilizer_id' => $rule->fertilizer_id,
            'fertilizer_client_uuid' => $rule->fertilizer?->client_uuid,
            'start_date' => $rule->start_date?->toDateString(),
            'end_date' => $rule->end_date?->toDateString(),
            'instruction' => $rule->instruction,
            'is_active' => $rule->is_active,
            'sync_version' => $rule->sync_version,
            'deleted_at' => $rule->deleted_at?->toISOString(),
            'updated_at' => $rule->client_updated_at?->toISOString(),
        ];
    }
}
