<?php

namespace App\Http\Controllers;

use App\Models\SyncDevice;
use App\Models\SyncOperation;
use App\Services\CareRuleSyncService;
use App\Services\FertilizerSyncService;
use App\Services\PlantFertilizerSyncService;
use App\Services\PlantSyncService;
use App\Services\SettingsSyncService;
use App\Services\TaskSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    public function pull(Request $request, TaskSyncService $sync)
    {
        $since = $request->filled('since') ? CarbonImmutable::parse($request->string('since')) : null;
        $tasks = $request->user()->careTasks()->when($since, fn ($query) => $query->where('updated_at', '>', $since))->get();

        return response()->json(['tasks' => $tasks->map(fn ($task) => $sync->payload($task))->values()]);
    }

    public function pullAll(
        Request $request,
        SettingsSyncService $settingsSync,
        PlantSyncService $plantSync,
        FertilizerSyncService $fertilizerSync,
        CareRuleSyncService $ruleSync,
        TaskSyncService $taskSync,
    ) {
        $user = $request->user();
        $since = $request->filled('since') ? CarbonImmutable::parse($request->string('since')) : null;

        $deviceId = $request->string('device_id')->toString();
        if ($deviceId !== '') {
            SyncDevice::updateOrCreate(
                ['user_id' => $user->id, 'device_id' => $deviceId],
                ['last_seen_at' => now(), 'last_pull_at' => now()],
            );
        }

        $settings = $user->settings;
        $settings = $settings && (! $since || $settings->client_updated_at?->isAfter($since))
            ? $settingsSync->payload($settings)
            : null;
        $plants = $user->plants()->withTrashed()
            ->when($since, fn ($query) => $query->where('client_updated_at', '>', $since))
            ->get()->map(fn ($plant) => $plantSync->payload($plant))->values();
        $fertilizers = $user->fertilizers()->withTrashed()
            ->when($since, fn ($query) => $query->where('client_updated_at', '>', $since))
            ->get()->map(fn ($fertilizer) => $fertilizerSync->payload($fertilizer))->values();
        $rules = $user->plants()->withTrashed()->get()
            ->flatMap(fn ($plant) => $plant->careRules()->withTrashed()
                ->when($since, fn ($query) => $query->where('client_updated_at', '>', $since))->get())
            ->map(fn ($rule) => $ruleSync->payload($rule))->values();
        $relations = DB::table('fertilizer_plant')
            ->join('plants', 'plants.id', '=', 'fertilizer_plant.plant_id')
            ->join('fertilizers', 'fertilizers.id', '=', 'fertilizer_plant.fertilizer_id')
            ->where('plants.user_id', $user->id)
            ->where('fertilizers.user_id', $user->id)
            ->when($since, fn ($query) => $query->where('fertilizer_plant.client_updated_at', '>', $since))
            ->select('fertilizer_plant.*', 'plants.client_uuid as plant_client_uuid', 'fertilizers.client_uuid as fertilizer_client_uuid')
            ->get()->map(fn ($relation) => [
                'client_uuid' => $relation->client_uuid,
                'plant_id' => $relation->plant_id,
                'plant_client_uuid' => $relation->plant_client_uuid,
                'fertilizer_id' => $relation->fertilizer_id,
                'fertilizer_client_uuid' => $relation->fertilizer_client_uuid,
                'usage_notes' => $relation->usage_notes,
                'deleted_at' => $relation->deleted_at,
                'updated_at' => $relation->client_updated_at,
            ])->values();
        $tasks = $user->careTasks()->withTrashed()
            ->when($since, fn ($query) => $query->where('updated_at', '>', $since))
            ->get()->map(fn ($task) => $taskSync->payload($task))->values();

        return response()->json([
            'server_time' => now()->toISOString(),
            'settings' => $settings,
            'plants' => $plants,
            'fertilizers' => $fertilizers,
            'plant_fertilizers' => $relations,
            'care_rules' => $rules,
            'tasks' => $tasks,
        ]);
    }

    public function push(Request $request, TaskSyncService $sync)
    {
        $data = $request->validate([
            'tasks' => ['required', 'array', 'max:365'],
            'tasks.*.id' => ['required', 'integer'],
            'tasks.*.status' => ['required', 'in:pending,completed,postponed,rejected'],
            'tasks.*.operation' => ['nullable', 'in:restore'],
            'tasks.*.updated_at' => ['required', 'date'],
            'tasks.*.completed_at' => ['nullable', 'date'],
            'tasks.*.due_date' => ['nullable', 'date'],
            'tasks.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'care_task', $data['tasks'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function pullSettings(Request $request, SettingsSyncService $sync)
    {
        $settings = $request->user()->settings;

        return response()->json(['settings' => $settings ? $sync->payload($settings) : null]);
    }

    public function pushSettings(Request $request, SettingsSyncService $sync)
    {
        $data = $request->validate([
            'settings' => ['required', 'array', 'size:1'],
            'settings.0.client_uuid' => ['nullable', 'uuid'],
            'settings.0.locale' => ['required', 'in:fa,en,ar,de,fr'],
            'settings.0.calendar_type' => ['required', 'in:solar_hijri,lunar_hijri,gregorian'],
            'settings.0.week_start' => ['required', 'in:saturday,sunday,monday'],
            'settings.0.warm_months' => ['required', 'array'],
            'settings.0.warm_months.*' => ['integer', 'between:1,12'],
            'settings.0.cold_months' => ['required', 'array'],
            'settings.0.cold_months.*' => ['integer', 'between:1,12'],
            'settings.0.season_mode' => ['required', 'in:system,custom'],
            'settings.0.timezone' => ['required', 'timezone'],
            'settings.0.schedule_horizon_days' => ['required', 'integer', 'between:1,1095'],
            'settings.0.care_plan_warning_enabled' => ['sometimes', 'boolean'],
            'settings.0.updated_at' => ['required', 'date'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'user_setting', $data['settings'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function pullPlants(Request $request, PlantSyncService $sync)
    {
        $plants = $request->user()->plants()->get();

        return response()->json(['plants' => $plants->map(fn ($plant) => $sync->payload($plant))->values()]);
    }

    public function pushPlants(Request $request, PlantSyncService $sync)
    {
        $data = $request->validate([
            'plants' => ['required', 'array', 'max:100'],
            'plants.*.id' => ['nullable', 'integer'],
            'plants.*.client_uuid' => ['required', 'uuid'],
            'plants.*.name' => ['required', 'string', 'max:120'],
            'plants.*.scientific_name' => ['nullable', 'string', 'max:160'],
            'plants.*.notes' => ['nullable', 'string', 'max:5000'],
            'plants.*.is_active' => ['required', 'boolean'],
            'plants.*.deleted_at' => ['nullable', 'date'],
            'plants.*.updated_at' => ['required', 'date'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'plant', $data['plants'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function pullFertilizers(Request $request, FertilizerSyncService $sync)
    {
        $fertilizers = $request->user()->fertilizers()->get();

        return response()->json(['fertilizers' => $fertilizers->map(fn ($fertilizer) => $sync->payload($fertilizer))->values()]);
    }

    public function pushFertilizers(Request $request, FertilizerSyncService $sync)
    {
        $data = $request->validate([
            'fertilizers' => ['required', 'array', 'max:100'],
            'fertilizers.*.id' => ['nullable', 'integer'],
            'fertilizers.*.client_uuid' => ['required', 'uuid'],
            'fertilizers.*.category' => ['nullable', 'in:fertilizer,soil'],
            'fertilizers.*.name' => ['required', 'string', 'max:120'],
            'fertilizers.*.item_type' => ['nullable', 'string', 'max:120'],
            'fertilizers.*.composition' => ['nullable', 'string', 'max:500'],
            'fertilizers.*.ph' => ['nullable', 'string', 'max:30'],
            'fertilizers.*.drainage' => ['nullable', 'string', 'max:120'],
            'fertilizers.*.application_notes' => ['nullable', 'string', 'max:5000'],
            'fertilizers.*.safety_notes' => ['nullable', 'string', 'max:5000'],
            'fertilizers.*.notes' => ['nullable', 'string', 'max:5000'],
            'fertilizers.*.is_depleted' => ['sometimes', 'boolean'],
            'fertilizers.*.deleted_at' => ['nullable', 'date'],
            'fertilizers.*.updated_at' => ['required', 'date'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'fertilizer', $data['fertilizers'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function pushPlantFertilizers(Request $request, PlantFertilizerSyncService $sync)
    {
        $data = $request->validate([
            'plant_fertilizers' => ['required', 'array', 'max:200'],
            'plant_fertilizers.*.operation' => ['required', 'in:upsert,delete'],
            'plant_fertilizers.*.client_uuid' => ['required', 'uuid'],
            'plant_fertilizers.*.plant_id' => ['nullable', 'integer'],
            'plant_fertilizers.*.plant_client_uuid' => ['required', 'uuid'],
            'plant_fertilizers.*.fertilizer_id' => ['nullable', 'integer'],
            'plant_fertilizers.*.fertilizer_client_uuid' => ['nullable', 'uuid'],
            'plant_fertilizers.*.usage_notes' => ['nullable', 'string', 'max:1000'],
            'plant_fertilizers.*.updated_at' => ['required', 'date'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'plant_fertilizer', $data['plant_fertilizers'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function pushCareRules(Request $request, CareRuleSyncService $sync)
    {
        $data = $request->validate([
            'care_rules' => ['required', 'array', 'max:100'],
            'care_rules.*.operation' => ['nullable', 'in:upsert,delete'],
            'care_rules.*.id' => ['nullable', 'integer'],
            'care_rules.*.client_uuid' => ['nullable', 'uuid'],
            'care_rules.*.plant_id' => ['required', 'integer'],
            'care_rules.*.plant_client_uuid' => ['nullable', 'uuid'],
            'care_rules.*.task_type' => ['nullable', 'in:watering,fertilizing,repotting,other'],
            'care_rules.*.interval_days_warm' => ['nullable', 'integer', 'between:1,365'],
            'care_rules.*.interval_days_cold' => ['nullable', 'integer', 'between:1,365'],
            'care_rules.*.fertilizer_id' => ['nullable', 'integer'],
            'care_rules.*.fertilizer_client_uuid' => ['nullable', 'uuid'],
            'care_rules.*.start_date' => ['nullable', 'date'],
            'care_rules.*.end_date' => ['nullable', 'date'],
            'care_rules.*.instruction' => ['nullable', 'string', 'max:5000'],
            'care_rules.*.is_active' => ['nullable', 'boolean'],
            'care_rules.*.updated_at' => ['required', 'date'],
        ]);

        return response()->json(['results' => $this->idempotentBatch($request, 'care_rule', $data['care_rules'], fn ($change) => $sync->apply($request->user(), $change))]);
    }

    public function bootstrap(
        Request $request,
        SettingsSyncService $settingsSync,
        PlantSyncService $plantSync,
        FertilizerSyncService $fertilizerSync,
        PlantFertilizerSyncService $relationSync,
        CareRuleSyncService $ruleSync,
        TaskSyncService $taskSync,
    ) {
        $user = $request->user();
        $plants = $user->plants()->withTrashed()->get();
        $fertilizers = $user->fertilizers()->withTrashed()->get();
        $rules = $plants->flatMap(fn ($plant) => $plant->careRules()->withTrashed()->get());
        $relations = DB::table('fertilizer_plant')
            ->join('plants', 'plants.id', '=', 'fertilizer_plant.plant_id')
            ->join('fertilizers', 'fertilizers.id', '=', 'fertilizer_plant.fertilizer_id')
            ->where('plants.user_id', $user->id)
            ->where('fertilizers.user_id', $user->id)
            ->select('fertilizer_plant.*', 'plants.client_uuid as plant_client_uuid', 'fertilizers.client_uuid as fertilizer_client_uuid')
            ->get()
            ->map(fn ($relation) => [
                'client_uuid' => $relation->client_uuid,
                'plant_id' => $relation->plant_id,
                'plant_client_uuid' => $relation->plant_client_uuid,
                'fertilizer_id' => $relation->fertilizer_id,
                'fertilizer_client_uuid' => $relation->fertilizer_client_uuid,
                'usage_notes' => $relation->usage_notes,
                'deleted_at' => $relation->deleted_at,
                'updated_at' => $relation->client_updated_at,
            ])->values();

        return response()->json([
            'server_time' => now()->toISOString(),
            'settings' => $user->settings ? $settingsSync->payload($user->settings) : null,
            'plants' => $plants->map(fn ($plant) => $plantSync->payload($plant))->values(),
            'fertilizers' => $fertilizers->map(fn ($fertilizer) => $fertilizerSync->payload($fertilizer))->values(),
            'plant_fertilizers' => $relations,
            'care_rules' => $rules->map(fn ($rule) => $ruleSync->payload($rule))->values(),
            'tasks' => $user->careTasks()->withTrashed()->get()->map(fn ($task) => $taskSync->payload($task))->values(),
        ]);
    }

    private function idempotentBatch(Request $request, string $entityType, array $changes, callable $apply): array
    {
        $meta = $request->validate([
            'operation_id' => ['nullable', 'string', 'max:128'],
            'device_id' => ['nullable', 'string', 'max:128'],
        ]);
        if (empty($meta['operation_id']) || empty($meta['device_id'])) {
            return collect($changes)->map($apply)->values()->all();
        }

        $user = $request->user();
        $device = SyncDevice::updateOrCreate(
            ['user_id' => $user->id, 'device_id' => $meta['device_id']],
            ['last_seen_at' => now(), 'last_push_at' => now()],
        );
        $existing = SyncOperation::where('user_id', $user->id)->where('operation_id', $meta['operation_id'])->exists();
        if ($existing) {
            return [['accepted' => true, 'reason' => 'already_applied']];
        }

        $results = collect($changes)->map($apply)->values()->all();
        $first = $changes[0] ?? [];
        SyncOperation::create([
            'user_id' => $user->id,
            'device_id' => $device->device_id,
            'operation_id' => $meta['operation_id'],
            'entity_type' => $entityType,
            'client_uuid' => $first['client_uuid'] ?? $first['plant_client_uuid'] ?? '00000000-0000-4000-8000-000000000000',
            'operation' => $first['operation'] ?? 'upsert',
            'client_updated_at' => CarbonImmutable::parse($first['updated_at'] ?? now()->toISOString()),
            'payload_hash' => hash('sha256', json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
            'applied_at' => now(),
        ]);

        return $results;
    }
}
