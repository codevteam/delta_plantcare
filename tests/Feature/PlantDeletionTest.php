<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\CareTask;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_plant_tombstones_its_rules_and_tasks(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه آزمایشی']);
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
            'due_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->delete(route('plants.destroy', $plant), ['_token' => 'test-token'])
            ->assertRedirect(route('plants.index'));

        $this->assertSoftDeleted('plants', ['id' => $plant->id]);
        $this->assertSoftDeleted('care_rules', ['id' => $rule->id]);
        $this->assertSoftDeleted('care_tasks', ['id' => $task->id]);
        $this->assertSame(0, $user->careTasks()->count());
        $this->actingAs($user)->getJson(route('api.v1.sync.bootstrap'))->assertOk()
            ->assertJsonFragment(['id' => $task->id, 'deleted_at' => $task->fresh()->deleted_at->toISOString()]);
    }
}
