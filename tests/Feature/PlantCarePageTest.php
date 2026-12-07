<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantCarePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_the_independent_plant_care_page(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس', 'notes' => 'نور روشن و غیرمستقیم']);
        CareRule::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'interval_days_warm' => 7, 'interval_days_cold' => 14, 'is_active' => true]);

        $this->actingAs($user)->get(route('plants.care', $plant))
            ->assertOk()
            ->assertSee('مدیریت برنامه‌های مراقبت')
            ->assertSee('فاصله فصل گرم')
            ->assertSee('فاصله فصل سرد')
            ->assertSee('data-range="true"', false);
    }

    public function test_application_catalog_care_copy_is_translated_in_the_selected_locale(): void
    {
        $user = User::factory()->create();
        $user->settings()->create(['locale' => 'en', 'calendar_type' => 'gregorian']);
        $plant = Plant::create([
            'user_id' => $user->id,
            'name' => 'گیاه آزمایشی',
            'notes' => 'گیاهی گرمسیری؛ نور روشن و غیرمستقیم، بستر هواخور و رطوبت پایدار برای رشد بهتر لازم دارد. از آبیاری غرقابی و باد سرد پرهیز کنید.',
        ]);

        $this->actingAs($user)->get(route('plants.care', $plant))
            ->assertOk()
            ->assertSee('A tropical plant that grows best with bright, indirect light, an airy growing medium, and steady humidity. Avoid waterlogging and cold drafts.')
            ->assertDontSee('گیاهی گرمسیری؛ نور روشن و غیرمستقیم');
    }

    public function test_plant_index_shows_a_care_count_link_and_warning_for_plants_without_a_plan(): void
    {
        $user = User::factory()->create();
        $planned = Plant::create(['user_id' => $user->id, 'name' => 'برنامه‌دار']);
        Plant::create(['user_id' => $user->id, 'name' => 'بدون برنامه']);
        CareRule::create(['user_id' => $user->id, 'plant_id' => $planned->id, 'task_type' => 'watering', 'interval_days_warm' => 7, 'interval_days_cold' => 14, 'is_active' => true]);

        $this->actingAs($user)->get(route('plants.index'))
            ->assertOk()
            ->assertSee('برنامه')
            ->assertSee('بدون برنامه')
            ->assertSee('data-care-plan-warning', false);
    }

    public function test_user_can_disable_care_plan_warnings_from_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('settings.update'), [
            'locale' => 'fa', 'calendar_type' => 'solar_hijri', 'week_start' => 'saturday',
            'warm_months' => [1, 2, 3, 4, 5, 6], 'cold_months' => [7, 8, 9, 10, 11, 12],
            'season_mode' => 'custom', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 90,
            'care_plan_warning_enabled' => '0',
            '_token' => 'test-token',
        ])->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('user_settings', ['user_id' => $user->id, 'care_plan_warning_enabled' => false]);
    }

    public function test_local_plant_editor_exposes_delete_action_inside_the_form(): void
    {
        $this->get(route('plants.local.edit', 'plant-client-uuid'))
            ->assertOk()
            ->assertSee('data-local-plant-delete', false)
            ->assertSee('حذف گیاه');
    }
}
