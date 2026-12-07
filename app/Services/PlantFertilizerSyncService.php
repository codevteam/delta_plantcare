<?php

namespace App\Services;

use App\Models\Fertilizer;
use App\Models\Plant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PlantFertilizerSyncService
{
    public function apply(User $user, array $change): array
    {
        $incomingAt = CarbonImmutable::parse($change['updated_at']);
        $plant = $user->plants()->withTrashed()->where('client_uuid', $change['plant_client_uuid'])->first();
        $fertilizer = $user->fertilizers()->withTrashed()->where('client_uuid', $change['fertilizer_client_uuid'] ?? '')->first();

        if (! $plant && ! empty($change['plant_id'])) {
            $plant = $user->plants()->withTrashed()->find($change['plant_id']);
        }
        if (! $fertilizer && ! empty($change['fertilizer_id'])) {
            $fertilizer = $user->fertilizers()->withTrashed()->find($change['fertilizer_id']);
        }
        if (! $plant || ! $fertilizer) {
            return ['accepted' => false, 'reason' => 'not_found'];
        }

        $pivot = DB::table('fertilizer_plant')
            ->where('client_uuid', $change['client_uuid'])
            ->orWhere(function ($query) use ($plant, $fertilizer): void {
                $query->where('plant_id', $plant->id)->where('fertilizer_id', $fertilizer->id);
            })->first();

        if ($pivot && $pivot->client_updated_at && $incomingAt->lessThan($pivot->client_updated_at)) {
            return ['accepted' => false, 'reason' => 'stale', 'relation' => $this->payload($pivot, $plant, $fertilizer)];
        }

        $data = [
            'plant_id' => $plant->id,
            'fertilizer_id' => $fertilizer->id,
            'client_uuid' => $change['client_uuid'],
            'client_updated_at' => $incomingAt,
            'usage_notes' => $change['usage_notes'] ?? null,
            'updated_at' => now(),
        ];

        if ($change['operation'] === 'delete') {
            $data['deleted_at'] = $incomingAt;
        } else {
            $data['deleted_at'] = null;
        }

        if ($pivot) {
            DB::table('fertilizer_plant')->where('client_uuid', $pivot->client_uuid)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table('fertilizer_plant')->insert($data);
        }

        $relation = DB::table('fertilizer_plant')->where('client_uuid', $change['client_uuid'])->first();

        return ['accepted' => true, 'relation' => $this->payload($relation, $plant, $fertilizer)];
    }

    public function payload(object $pivot, Plant $plant, Fertilizer $fertilizer): array
    {
        return [
            'client_uuid' => $pivot->client_uuid,
            'plant_id' => $plant->id,
            'plant_client_uuid' => $plant->client_uuid,
            'fertilizer_id' => $fertilizer->id,
            'fertilizer_client_uuid' => $fertilizer->client_uuid,
            'usage_notes' => $pivot->usage_notes,
            'deleted_at' => $pivot->deleted_at,
            'updated_at' => $pivot->client_updated_at,
        ];
    }
}
