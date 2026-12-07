<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\CareTask;
use App\Models\Fertilizer;
use App\Models\Plant;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\CareTaskGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_attach_a_fertilizer_to_a_plant(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = Fertilizer::create(['user_id' => $user->id, 'name' => 'کود کامل']);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->put(
            "/plants/{$plant->id}",
            [
                '_token' => 'test-token',
                'name' => 'پتوس',
                'fertilizer_ids' => [$fertilizer->id],
                'fertilizer_notes' => [$fertilizer->id => 'طبق برچسب سازنده'],
            ],
        )->assertRedirect();

        $this->assertDatabaseHas('fertilizer_plant', [
            'plant_id' => $plant->id,
            'fertilizer_id' => $fertilizer->id,
            'usage_notes' => 'طبق برچسب سازنده',
        ]);
    }

    public function test_fertilizing_rule_requires_a_fertilizer_attached_to_the_plant(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'سانسوریا']);
        $fertilizer = Fertilizer::create(['user_id' => $user->id, 'name' => 'کود جدا']);

        $response = $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(
            "/plants/{$plant->id}/care-rules",
            [
                '_token' => 'test-token',
                'task_type' => 'fertilizing',
                'interval_days_warm' => 30,
                'interval_days_cold' => 45,
                'fertilizer_id' => $fertilizer->id,
            ],
        );

        $response->assertSessionHasErrors('fertilizer_id');
        $this->assertDatabaseCount('care_rules', 0);
    }

    public function test_repotting_rule_requires_a_soil_inventory_item(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس']);
        $soil = Fertilizer::create(['user_id' => $user->id, 'category' => 'soil', 'name' => 'خاک برگ']);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post("/plants/{$plant->id}/care-rules", [
            '_token' => 'test-token', 'task_type' => 'repotting', 'interval_days_warm' => 90, 'interval_days_cold' => 120,
            'fertilizer_id' => $soil->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('care_rules', ['plant_id' => $plant->id, 'task_type' => 'repotting', 'fertilizer_id' => $soil->id]);
    }

    public function test_care_plan_defaults_to_the_user_horizon_and_persists_both_season_intervals(): void
    {
        CarbonImmutable::setTestNow('2027-01-10 10:00:00');
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 30]);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه دوره‌ای']);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('plants.care-rules.store', $plant), [
            '_token' => 'test-token', 'task_type' => 'watering', 'interval_days_warm' => 5, 'interval_days_cold' => 12,
            'date_calendar' => 'gregorian',
        ])->assertRedirect();

        $rule = CareRule::where('plant_id', $plant->id)->firstOrFail();
        $this->assertSame('2027-01-10', $rule->start_date->toDateString());
        $this->assertSame('2027-02-08', $rule->end_date->toDateString());
        $this->assertSame(5, $rule->interval_days_warm);
        $this->assertSame(12, $rule->interval_days_cold);
        CarbonImmutable::setTestNow();
    }

    public function test_care_plan_validation_keeps_the_form_and_marks_missing_intervals(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه خطای برنامه']);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->from(route('plants.care', $plant))
            ->post(route('plants.care-rules.store', $plant), [
                '_token' => 'test-token', 'task_type' => 'watering', 'date_calendar' => 'gregorian',
            ])
            ->assertRedirect(route('plants.care', $plant));

        $this->actingAs($user)->get(route('plants.care', $plant))
            ->assertOk()
            ->assertSee('name="interval_days_warm"', false)
            ->assertSee('name="interval_days_cold"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_generator_creates_idempotent_tasks_using_the_active_calendar_season(): void
    {
        $user = User::factory()->create();
        UserSetting::create([
            'user_id' => $user->id,
            'calendar_type' => 'gregorian',
            'warm_months' => [1, 2, 3, 4, 5, 6],
            'cold_months' => [7, 8, 9, 10, 11, 12],
        ]);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'برگ انجیری']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 2,
            'interval_days_cold' => 4,
            'is_active' => true,
        ]);

        $generator = app(CareTaskGenerator::class);
        $generator->generate($user, '2026-05-01', 5);
        $generator->generate($user, '2026-05-01', 5);

        $this->assertSame(3, CareTask::where('care_rule_id', $rule->id)->count());
        $this->assertTrue(CareTask::where('care_rule_id', $rule->id)
            ->whereDate('due_date', '2026-05-05')
            ->where('status', 'pending')
            ->exists());
    }

    public function test_generator_does_not_remove_completed_tasks_when_rules_are_regenerated(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'زاموفیلیا']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 3,
            'interval_days_cold' => 3,
            'is_active' => true,
        ]);

        $generator = app(CareTaskGenerator::class);
        $generator->generate($user, '2026-05-01', 4);
        $task = CareTask::where('care_rule_id', $rule->id)->firstOrFail();
        $task->update(['status' => 'completed', 'completed_at' => now()]);

        $generator->generate($user, '2026-05-01', 4);

        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_generator_uses_the_interval_of_the_next_task_season_from_the_latest_due_date(): void
    {
        $user = User::factory()->create();
        UserSetting::create([
            'user_id' => $user->id,
            'calendar_type' => 'gregorian',
            'warm_months' => [1, 2, 3, 4, 5, 6],
            'cold_months' => [7, 8, 9, 10, 11, 12],
            'timezone' => 'Asia/Tehran',
        ]);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 2,
            'interval_days_cold' => 5,
            'start_date' => '2027-06-28',
            'end_date' => '2027-07-15',
            'is_active' => true,
        ]);

        app(CareTaskGenerator::class)->generate($user, '2027-06-28', 19);

        $this->assertSame(
            ['2027-06-28', '2027-06-30', '2027-07-05', '2027-07-10', '2027-07-15'],
            CareTask::where('care_rule_id', $rule->id)->orderBy('due_date')->pluck('due_date')->map->toDateString()->all(),
        );
    }

    public function test_expired_care_rules_are_deleted_without_deleting_their_task_history(): void
    {
        CarbonImmutable::setTestNow('2026-05-01 08:00:00');
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'آلوئه‌ورا']);
        $rule = CareRule::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'interval_days_warm' => 2,
            'interval_days_cold' => 4,
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-03',
            'is_active' => true,
        ]);
        $generator = app(CareTaskGenerator::class);
        $generator->generate($user, '2026-05-01', 3);
        $taskId = CareTask::where('care_rule_id', $rule->id)->value('id');

        CarbonImmutable::setTestNow('2026-05-04 08:00:00');
        $generator->generate($user, '2026-05-04', 3);

        $this->assertSoftDeleted('care_rules', ['id' => $rule->id]);
        $this->assertDatabaseHas('care_tasks', ['id' => $taskId, 'care_rule_id' => $rule->id]);
        CarbonImmutable::setTestNow();
    }
}
