<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\CareTask;
use App\Models\Fertilizer;
use App\Models\Plant;
use App\Models\SyncDevice;
use App\Models\SyncOperation;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncMetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_records_receive_stable_sync_identity_and_client_timestamp(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = Fertilizer::create(['user_id' => $user->id, 'name' => 'کود نمونه']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 7,
            'interval_days_cold' => 14,
            'is_active' => true,
        ]);
        $task = CareTask::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'care_rule_id' => $rule->id,
            'task_type' => 'watering',
            'due_date' => '2026-11-12',
            'status' => 'pending',
        ]);
        $settings = UserSetting::create(['user_id' => $user->id]);

        foreach ([$plant, $fertilizer, $rule, $task, $settings] as $record) {
            $this->assertNotEmpty($record->client_uuid);
            $this->assertNotNull($record->client_updated_at);
            $this->assertSame(36, strlen($record->client_uuid));
        }
    }

    public function test_client_timestamp_changes_when_a_private_record_is_updated(): void
    {
        $plant = Plant::create(['user_id' => User::factory()->create()->id, 'name' => 'پتوس']);
        $originalTimestamp = $plant->client_updated_at;

        $plant->update(['name' => 'سانسوریا']);

        $this->assertTrue($plant->fresh()->client_updated_at->greaterThanOrEqualTo($originalTimestamp));
    }

    public function test_care_records_keep_tombstones_after_deletion(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 7,
            'interval_days_cold' => 14,
        ]);

        $rule->delete();

        $this->assertSoftDeleted('care_rules', ['id' => $rule->id]);
        $this->assertNotNull($rule->fresh()->deleted_at);
    }

    public function test_a_sync_operation_is_idempotent_per_user(): void
    {
        $user = User::factory()->create();
        $operation = [
            'user_id' => $user->id,
            'device_id' => 'device-1',
            'operation_id' => 'operation-1',
            'entity_type' => 'plant',
            'client_uuid' => '11111111-1111-4111-8111-111111111111',
            'operation' => 'upsert',
            'client_updated_at' => now(),
            'payload_hash' => hash('sha256', 'payload'),
        ];

        SyncOperation::create($operation);

        $this->assertThrows(
            fn () => SyncOperation::create($operation),
            QueryException::class,
        );
    }

    public function test_a_device_can_be_registered_once_per_user(): void
    {
        $user = User::factory()->create();
        SyncDevice::create(['user_id' => $user->id, 'device_id' => 'device-1', 'last_seen_at' => now()]);

        $this->assertDatabaseHas('sync_devices', ['user_id' => $user->id, 'device_id' => 'device-1']);
        $this->assertThrows(
            fn () => SyncDevice::create(['user_id' => $user->id, 'device_id' => 'device-1']),
            QueryException::class,
        );
    }
}
