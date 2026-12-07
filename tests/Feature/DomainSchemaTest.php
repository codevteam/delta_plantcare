<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\CareTask;
use App\Models\Fertilizer;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_connect_fertilizers_to_plants_and_define_care_rules(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = Fertilizer::create(['user_id' => $user->id, 'name' => 'کود نمونه']);

        $plant->fertilizers()->attach($fertilizer, [
            'usage_notes' => 'طبق برچسب سازنده',
            'dosage_text' => null,
        ]);

        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'fertilizing',
            'interval_days_warm' => 30,
            'interval_days_cold' => 45,
            'fertilizer_id' => $fertilizer->id,
            'instruction' => 'بررسی شرایط واقعی گیاه',
            'is_active' => true,
        ]);

        $this->assertTrue($plant->fertilizers->contains($fertilizer));
        $this->assertSame($plant->id, $rule->plant->id);
        $this->assertSame($fertilizer->id, $rule->fertilizer->id);
    }

    public function test_a_task_keeps_its_calendar_day_and_status_as_independent_data(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'سانسوریا']);

        $task = CareTask::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'due_date' => '2026-11-01',
            'status' => 'pending',
            'generation_key' => 'rule-1:2026-11-01',
        ]);

        $this->assertSame('2026-11-01', $task->due_date->toDateString());
        $this->assertSame('pending', $task->status);
        $this->assertNull($task->completed_at);
    }
}
