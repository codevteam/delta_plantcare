<?php

namespace Tests\Feature;

use App\Models\CareRule;
use App\Models\CareTask;
use App\Models\CatalogFertilizer;
use App\Models\CatalogPlant;
use App\Models\Fertilizer;
use App\Models\Plant;
use App\Models\SyncOperation;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\UserCalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsAndTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_date_only_boundaries_are_stable_across_timezone_month_year_leap_and_dst(): void
    {
        $calendarDate = app(UserCalendarDate::class);
        $utcInstant = CarbonImmutable::parse('2026-12-06T22:30:00+00:00');
        $newYorkBeforeDst = $calendarDate->parse('2026-03-08', 'gregorian', 'America/New_York');
        $newYorkAfterDst = $newYorkBeforeDst->addDay();

        $this->assertSame('2026-12-07', $calendarDate->format($utcInstant, 'gregorian', 'Asia/Tehran'));
        $this->assertSame('2026-12-31', $calendarDate->parse('2026-12-31', 'gregorian', 'Asia/Tehran')->toDateString());
        $this->assertSame('2027-01-01', $calendarDate->parse('2026-12-31', 'gregorian', 'Asia/Tehran')->addDay()->toDateString());
        $this->assertSame('2028-02-29', $calendarDate->parse('2028-02-29', 'gregorian', 'Asia/Tehran')->toDateString());
        $this->assertSame('2028-03-01', $calendarDate->parse('2028-02-29', 'gregorian', 'Asia/Tehran')->addDay()->toDateString());
        $this->assertSame('-05:00', $newYorkBeforeDst->format('P'));
        $this->assertSame('2026-03-09', $newYorkAfterDst->toDateString());
        $this->assertSame('-04:00', $newYorkAfterDst->format('P'));
    }

    public function test_user_can_save_calendar_and_season_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('settings.update'), [
            '_token' => 'test-token',
            'locale' => 'fa',
            'calendar_type' => 'gregorian',
            'season_mode' => 'custom',
            'week_start' => 'saturday',
            'warm_months' => [4, 5, 6, 7, 8, 9],
            'cold_months' => [10, 11, 12, 1, 2, 3],
            'timezone' => 'Asia/Tehran',
            'schedule_horizon_days' => 365,
        ])->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'calendar_type' => 'gregorian',
            'schedule_horizon_days' => 365,
        ]);
        $this->assertSame([4, 5, 6, 7, 8, 9], UserSetting::first()->warm_months);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('settings.update'), [
            '_token' => 'test-token', 'locale' => 'fa', 'calendar_type' => 'gregorian', 'season_mode' => 'custom', 'week_start' => 'saturday',
            'warm_months' => [1, 2, 3, 4, 5, 6], 'cold_months' => [6, 7, 8, 9, 10, 11],
            'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 90,
        ])->assertSessionHasErrors('warm_months');

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('settings.update'), [
            '_token' => 'test-token', 'locale' => 'fa', 'calendar_type' => 'gregorian', 'season_mode' => 'custom', 'week_start' => 'saturday',
            'warm_months' => [1, 2, 3, 4, 5], 'cold_months' => [7, 8, 9, 10, 11, 12],
            'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 90,
        ])->assertSessionHasErrors('warm_months');
    }

    public function test_settings_allow_a_three_year_schedule_horizon_and_redirect_in_selected_language(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('settings.update'), [
            '_token' => 'test-token', 'locale' => 'en', 'calendar_type' => 'gregorian', 'season_mode' => 'custom', 'week_start' => 'saturday',
            'warm_months' => [4, 5, 6, 7, 8, 9], 'cold_months' => [10, 11, 12, 1, 2, 3],
            'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 1095,
        ])->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('user_settings', ['user_id' => $user->id, 'locale' => 'en', 'calendar_type' => 'gregorian', 'schedule_horizon_days' => 1095]);
    }

    public function test_dashboard_uses_today_when_no_date_is_selected(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('date')
            ->assertDontSee('تولید خودکار تا')
            ->assertSee('3d-charecter-bg.png', false)
            ->assertDontSee('انتخاب روز')
            ->assertDontSee('مدیریت CSV در تنظیمات');
    }

    public function test_dashboard_html_is_not_cached_between_builds(): void
    {
        $response = $this->get(route('dashboard'))->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    public function test_dashboard_uses_the_default_solar_calendar_and_today_when_settings_are_missing(): void
    {
        CarbonImmutable::setTestNow('2026-11-12 10:00:00');
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('dashboard'));
        CarbonImmutable::setTestNow();

        $response->assertOk()
            ->assertSee('کارهای امروز');
    }

    public function test_settings_renders_each_month_as_an_accessible_toggle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('data-season-checkbox', false)
            ->assertSee('data-month="1"', false)
            ->assertSee('opacity:0', false)
            ->assertSee('event.preventDefault()', false)
            ->assertSee('value="custom"', false)
            ->assertSee('aria-checked="true"', false)
            ->assertSee('checked', false)
            ->assertSee('season-month-checkbox', false);
    }

    public function test_care_rule_without_start_date_generates_tasks(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $rule = CareRule::create([
            'user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering',
            'interval_days_warm' => 7, 'interval_days_cold' => 14, 'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertTrue(CareTask::where('care_rule_id', $rule->id)->whereDate('due_date', now('Asia/Tehran')->toDateString())->exists());
    }

    public function test_plant_without_an_active_care_rule_shows_an_actionable_warning(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه بدون برنامه تست']);

        $this->actingAs($user)->get(route('plants.care', $plant))
            ->assertOk()
            ->assertSee('این گیاه هنوز برنامه مراقبتی ندارد.')
            ->assertSee('interval_days_warm', false)
            ->assertSee('interval_days_cold', false);
    }

    public function test_catalog_items_are_added_only_when_the_user_chooses_them(): void
    {
        $user = User::factory()->create();
        $catalogPlant = CatalogPlant::create(['name' => 'پتوس آماده', 'scientific_name' => 'Epipremnum aureum', 'watering_interval_days' => 7]);

        $this->actingAs($user)->get(route('catalog.plants', ['search' => 'پتوس آماده']))->assertOk()->assertSee('پتوس آماده');
        $this->actingAs($user)->get(route('catalog.plants.page', ['search' => 'پتوس آماده']))->assertOk()->assertJsonStructure(['html', 'next_url']);
        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('catalog.plants.add', $catalogPlant), ['_token' => 'test-token'])->assertRedirect();

        $this->assertDatabaseHas('plants', ['user_id' => $user->id, 'name' => 'پتوس آماده']);
        $this->assertDatabaseHas('care_rules', ['user_id' => $user->id, 'interval_days_warm' => 7, 'interval_days_cold' => 7]);
    }

    public function test_catalog_items_have_detail_pages(): void
    {
        $user = User::factory()->create();
        $plant = CatalogPlant::create(['name' => 'گیاه جزئیات', 'scientific_name' => 'Plantus detailus', 'watering_interval_days' => 7]);

        $this->actingAs($user)->get(route('catalog.plants.show', $plant))
            ->assertOk()->assertSee('گیاه جزئیات')->assertSee('راهنمای مراقبت');
    }

    public function test_catalog_add_buttons_use_the_shared_local_sync_contract(): void
    {
        $user = User::factory()->create();
        $plant = CatalogPlant::create(['name' => 'پتوس آماده', 'scientific_name' => 'Epipremnum aureum', 'notes' => 'نور غیرمستقیم', 'watering_interval_days' => 7]);
        $fertilizer = CatalogFertilizer::create(['name' => 'کود آماده', 'composition' => 'NPK 10-10-10', 'application_notes' => 'طبق برچسب']);

        $this->actingAs($user)->get(route('catalog.plants', ['search' => 'پتوس آماده']))
            ->assertSee('data-local-catalog-plant="'.$plant->id.'"', false)
            ->assertSee('data-catalog-plant-name="پتوس آماده"', false);
        $this->actingAs($user)->get(route('catalog.fertilizers', ['search' => 'کود آماده']))
            ->assertSee('data-local-catalog-fertilizer', false)
            ->assertSee('data-catalog-fertilizer-name="کود آماده"', false)
            ->assertSee('data-catalog-fertilizer-composition="NPK 10-10-10"', false);
        $this->actingAs($user)->get(route('catalog.plants.show', $plant))
            ->assertSee('data-local-catalog-plant="'.$plant->id.'"', false);
        $this->actingAs($user)->get(route('catalog.fertilizers.show', $fertilizer))
            ->assertSee('data-local-catalog-fertilizer', false);
    }

    public function test_catalog_plant_creates_seasonal_watering_and_fertilizing_defaults(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 90]);
        $catalogPlant = CatalogPlant::create(['name' => 'زاموفیلیای آماده', 'scientific_name' => 'Zamioculcas zamiifolia', 'watering_interval_days' => 14, 'watering_interval_warm' => 10, 'watering_interval_cold' => 21]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('catalog.plants.add', $catalogPlant), ['_token' => 'test-token'])->assertRedirect();

        $this->assertDatabaseHas('care_rules', ['user_id' => $user->id, 'task_type' => 'watering', 'interval_days_warm' => 10, 'interval_days_cold' => 21]);
        $this->assertDatabaseHas('care_rules', ['user_id' => $user->id, 'task_type' => 'fertilizing', 'interval_days_warm' => 30, 'interval_days_cold' => 30]);
    }

    public function test_care_rule_can_be_edited_and_deleted(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه برنامه']);
        $rule = CareRule::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'interval_days_warm' => 7, 'interval_days_cold' => 14, 'is_active' => true]);

        $this->actingAs($user)->get(route('plants.care-rules.edit', [$plant, $rule]))->assertOk()->assertSee('ویرایش برنامه مراقبت');
        $this->actingAs($user)->withSession(['_token' => 'test-token'])->put(route('plants.care-rules.update', [$plant, $rule]), ['_token' => 'test-token', 'task_type' => 'watering', 'interval_days_warm' => 10, 'interval_days_cold' => 20, 'date_calendar' => 'gregorian'])->assertRedirect();
        $this->assertDatabaseHas('care_rules', ['id' => $rule->id, 'interval_days_warm' => 10, 'interval_days_cold' => 20]);
        $this->actingAs($user)->withSession(['_token' => 'test-token'])->delete(route('plants.care-rules.destroy', [$plant, $rule]), ['_token' => 'test-token'])->assertRedirect();
        $this->assertDatabaseHas('care_rules', ['id' => $rule->id]);
        $this->assertNotNull($rule->fresh()->deleted_at);
    }

    public function test_plant_care_form_mounts_the_persian_picker_for_solar_settings(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'solar_hijri', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 90]);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس تست']);

        $this->actingAs($user)->get(route('plants.care', $plant))
            ->assertOk()->assertSee('data-multi-calendar-datepicker', false)->assertSee('data-calendar="jalali"', false)->assertDontSee('type="date"', false);
    }

    public function test_all_user_date_fields_use_the_multi_calendar_picker(): void
    {
        $js = file_get_contents(base_path('resources/js/hsanadgol-date-picker.js'));
        $partial = file_get_contents(resource_path('views/partials/calendar-date-input.blade.php'));

        $this->assertStringContainsString('@h-sanadgol/vue3-multi-calendar-datepicker', $js);
        $this->assertStringContainsString('const calendar = element.dataset.calendar', $js);
        $this->assertStringContainsString('data-multi-calendar-datepicker', $partial);
    }

    public function test_tasks_and_calendar_use_the_users_selected_calendar(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'solar_hijri', 'week_start' => 'saturday', 'timezone' => 'Asia/Tehran']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('کارهای امروز');

        $this->actingAs($user)->get(route('calendar.index'))
            ->assertOk()
            ->assertSee('data-calendar-type="solar_hijri"', false)
            ->assertSee('data-week-start="saturday"', false);
    }

    public function test_date_picker_follows_each_selected_calendar(): void
    {
        foreach ([
            'solar_hijri' => 'jalali',
            'lunar_hijri' => 'hijri',
            'gregorian' => 'gregorian',
        ] as $calendar => $pickerCalendar) {
            $user = User::factory()->create();
            UserSetting::create(['user_id' => $user->id, 'calendar_type' => $calendar, 'timezone' => 'Asia/Tehran']);

            $this->actingAs($user)->get(route('calendar.index'))
                ->assertOk()
                ->assertSee('data-calendar-type="'.$calendar.'"', false);
        }
    }

    public function test_persian_picker_uses_a_single_jalali_month_without_year_conversion(): void
    {
        $picker = file_get_contents(base_path('resources/js/hsanadgol-date-picker.js'));

        $this->assertStringContainsString("format: 'jYYYY/jMM/jDD'", $picker);
        $this->assertStringContainsString("inputFormat: 'jYYYY/jMM/jDD'", $picker);
        $this->assertStringContainsString('inputMask: config.inputFormat', $picker);
        $this->assertStringContainsString('column: isRange ? 2 : 1', $picker);
        $this->assertStringContainsString('modal: true', $picker);
        $this->assertStringContainsString('show: open.value', $picker);
        $this->assertStringContainsString('autoSubmit: true', $picker);
    }

    public function test_versioned_api_routes_are_available_for_ajax_resources(): void
    {
        $user = User::factory()->create();
        CatalogPlant::create(['name' => 'گیاه نسخه‌دار', 'scientific_name' => 'Versioned plant', 'watering_interval_days' => 7]);

        $this->actingAs($user)->getJson(route('api.v1.catalog.plants.page', ['page' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_url']);

        $this->assertStringContainsString('/api/v1/', route('api.v1.catalog.plants.page'));
    }

    public function test_user_can_postpone_a_task_with_an_optional_reason(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => '2026-05-01', 'status' => 'pending', 'sync_version' => 1]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.postpone', $task), [
            '_token' => 'test-token', 'postpone_date' => '2026-05-03', 'postpone_reason' => 'سفر بودم',
        ])->assertRedirect();

        $this->assertSame('2026-05-03', CareTask::findOrFail($task->id)->due_date->toDateString());
        $this->assertSame('postponed', CareTask::findOrFail($task->id)->status);
        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'notes' => 'علت تعویق: سفر بودم']);
    }

    public function test_user_can_reject_owned_task_with_an_optional_reason(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'pending', 'sync_version' => 1]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.reject', $task), [
            '_token' => 'test-token', 'reject_reason' => 'نیازی نبود',
        ])->assertRedirect();

        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'rejected', 'completed_at' => null]);
        $this->assertStringContainsString('علت رد: نیازی نبود', $task->fresh()->notes);
    }

    public function test_user_cannot_reject_a_past_task(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس گذشته']);
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => now('Asia/Tehran')->subDay()->toDateString(), 'status' => 'pending', 'sync_version' => 1]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.reject', $task), ['_token' => 'test-token'])
            ->assertSessionHasErrors('task');

        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    public function test_rejection_reason_prefix_uses_the_active_locale_on_the_dashboard(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'locale' => 'en', 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'Ficus']);
        CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'rejected', 'notes' => 'علت رد: تست رد', 'sync_version' => 1]);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Rejection reason: تست رد')->assertDontSee('علت رد: تست رد');
    }

    public function test_user_can_restore_a_rejected_task_only_today_or_in_the_future(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $future = now('Asia/Tehran')->addDay()->toDateString();
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => $future, 'status' => 'rejected', 'sync_version' => 1]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.restore', $task), ['_token' => 'test-token'])->assertRedirect();
        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'pending', 'completed_at' => null]);

        $past = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => now('Asia/Tehran')->subDay()->toDateString(), 'status' => 'rejected', 'sync_version' => 1]);
        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.restore', $past), ['_token' => 'test-token'])->assertRedirect()->assertSessionHasErrors('task');
        $this->assertDatabaseHas('care_tasks', ['id' => $past->id, 'status' => 'rejected']);
    }

    public function test_task_mutations_expose_the_local_sync_contract_without_unlocking(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $task = CareTask::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'due_date' => now('Asia/Tehran')->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="local-store-unlock"', false)
            ->assertDontSee('local-store-passphrase', false)
            ->assertSee('data-offline-mutation="care_task"', false)
            ->assertSee('data-server-id="'.$task->id.'"', false)
            ->assertSee('data-client-uuid="'.$task->client_uuid.'"', false);
    }

    public function test_task_calendar_generates_and_completes_only_owned_tasks(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس']);
        $rule = CareRule::create([
            'user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering',
            'interval_days_warm' => 1, 'interval_days_cold' => 1, 'is_active' => true,
        ]);

        $today = now('Asia/Tehran')->toDateString();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('فیکوس')
            ->assertSee('انجام شد')
            ->assertSee('تعویق')
            ->assertSee('رد کردن')
            ->assertDontSee('data-task-status', false)
            ->assertSee('data-offline-mutation="care_task"', false);

        $task = CareTask::where('care_rule_id', $rule->id)->firstOrFail();

        $this->actingAs($user)->get(route('calendar.events', ['start' => $today, 'end' => now('Asia/Tehran')->addDays(7)->toDateString()]))
            ->assertOk()->assertJsonFragment(['title' => 'فیکوس · آبیاری', 'start' => $today, 'allDay' => true, 'client_uuid' => $task->client_uuid]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.complete', $task), ['_token' => 'test-token'])->assertRedirect();
        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_calendar_and_dashboard_include_the_related_resource_name(): void
    {
        $user = User::factory()->create();
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian', 'timezone' => 'Asia/Tehran']);
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'فیکوس']);
        $fertilizer = Fertilizer::create(['user_id' => $user->id, 'category' => 'soil', 'name' => 'بستر سبک']);
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'repotting', 'fertilizer_id' => $fertilizer->id, 'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'pending', 'sync_version' => 1]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('بستر سبک');
        $this->actingAs($user)->getJson(route('calendar.events', ['start' => now('Asia/Tehran')->toDateString(), 'end' => now('Asia/Tehran')->addDay()->toDateString()]))
            ->assertOk()->assertJsonFragment(['title' => 'فیکوس · تعویض بستر کشت · بستر سبک']);
    }

    public function test_calendar_task_link_opens_only_the_matching_dashboard_task(): void
    {
        $user = User::factory()->create();
        $firstPlant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه مقصد تقویم']);
        $secondPlant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه دیگر همان روز']);
        $firstTask = CareTask::create([
            'user_id' => $user->id, 'plant_id' => $firstPlant->id, 'task_type' => 'watering',
            'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'pending',
        ]);
        CareTask::create([
            'user_id' => $user->id, 'plant_id' => $secondPlant->id, 'task_type' => 'watering',
            'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('dashboard', ['task_id' => $firstTask->id]))
            ->assertOk()
            ->assertSee('گیاه مقصد تقویم')
            ->assertDontSee('گیاه دیگر همان روز')
            ->assertSee('data-server-id="'.$firstTask->id.'"', false);
    }

    public function test_calendar_task_link_preserves_selected_date_and_exact_task_occurrence(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه انتخاب‌شده']);
        $selectedDate = now('Asia/Tehran')->addDays(4)->toDateString();
        $task = CareTask::create([
            'user_id' => $user->id,
            'plant_id' => $plant->id,
            'task_type' => 'watering',
            'due_date' => $selectedDate,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'task_id' => $task->id,
            'date' => $selectedDate,
        ]))->assertOk()
            ->assertSee('گیاه انتخاب‌شده')
            ->assertSee('data-server-id="'.$task->id.'"', false);

        $response->assertSee('data-iso-date="'.$selectedDate.'"', false);
    }

    public function test_dashboard_and_calendar_use_the_same_tasks_for_a_day(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه منبع مشترک']);
        $date = now('Asia/Tehran')->toDateString();
        foreach ([
            ['watering', 'pending'],
            ['watering', 'rejected'],
            ['watering', 'completed'],
            ['fertilizing', 'pending'],
        ] as [$taskType, $status]) {
            CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => $taskType, 'due_date' => $date, 'status' => $status]);
        }

        $dashboard = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        preg_match_all('/data-task-card-id="(\d+)"/', $dashboard->getContent(), $taskIdMatches);
        $dashboardTaskIds = array_values(array_unique(array_map('intval', $taskIdMatches[1])));
        preg_match('/data-local-dashboard-total>(\d+)</', $dashboard->getContent(), $taskCountMatch);
        preg_match('/data-local-dashboard-completed>(\d+)</', $dashboard->getContent(), $completedCountMatch);
        $calendarTasks = $this->actingAs($user)->getJson(route('calendar.events', [
            'start' => $date,
            'end' => $date,
        ]))->assertOk()->json();
        $calendarTaskIds = array_values(array_unique(array_map('intval', array_column($calendarTasks, 'task_id'))));

        sort($dashboardTaskIds);
        sort($calendarTaskIds);
        $this->assertSame($calendarTaskIds, $dashboardTaskIds);
        $this->assertCount(4, $calendarTaskIds);
        $this->assertSame('4', $taskCountMatch[1]);
        $this->assertSame('1', $completedCountMatch[1]);
    }

    public function test_tasks_for_soft_deleted_plants_are_not_shown_as_orphans(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه حذف‌شده']);
        $rule = CareRule::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'interval_days_warm' => 7, 'interval_days_cold' => 7, 'is_active' => true]);
        $task = CareTask::create(['user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering', 'due_date' => now('Asia/Tehran')->toDateString(), 'status' => 'pending']);
        $plant->delete();

        $dashboard = $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('گیاه حذف‌شده');
        $this->assertSame(0, substr_count($dashboard->getContent(), 'data-offline-mutation="care_task"'));
        $this->actingAs($user)->getJson(route('calendar.events', [
            'start' => now('Asia/Tehran')->toDateString(),
            'end' => now('Asia/Tehran')->addDay()->toDateString(),
        ]))->assertOk()->assertExactJson([]);
        $this->assertSoftDeleted('care_tasks', ['id' => $task->id]);
        $this->assertSoftDeleted('care_rules', ['id' => $rule->id]);
    }

    public function test_obsolete_tasks_page_route_is_removed(): void
    {
        $this->get('/tasks')->assertNotFound();
    }

    public function test_sync_uses_last_valid_change_and_csv_can_export_and_import(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'آگلونما']);
        $task = CareTask::create([
            'user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering',
            'due_date' => '2026-05-01', 'status' => 'pending', 'sync_version' => 1,
        ]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->postJson(route('sync.tasks.push'), [
            'tasks' => [['id' => $task->id, 'status' => 'completed', 'updated_at' => now()->addMinute()->toISOString()]],
        ], ['X-CSRF-TOKEN' => 'test-token'])->assertOk()->assertJsonPath('results.0.accepted', true);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->postJson(route('sync.tasks.push'), [
            'tasks' => [['id' => $task->id, 'status' => 'pending', 'updated_at' => now()->subMinute()->toISOString()]],
        ], ['X-CSRF-TOKEN' => 'test-token'])->assertJsonPath('results.0.reason', 'stale');
        $this->assertDatabaseHas('care_tasks', ['id' => $task->id, 'status' => 'completed']);

        $this->actingAs($user)->get(route('tasks.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = "id,plant,task_type,due_date,status,completed_at,notes,sync_version,updated_at\n{$task->id},آگلونما,watering,2026-05-01,completed,, ,2,".now()->toISOString()."\n";
        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('tasks.import'), [
            '_token' => 'test-token', 'file' => UploadedFile::fake()->createWithContent('tasks.csv', $csv),
        ])->assertRedirect();
    }

    public function test_sync_accepts_a_postponed_task_with_a_new_date_and_reason(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'آگلونما']);
        $task = CareTask::create([
            'user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering',
            'due_date' => '2026-05-01', 'status' => 'pending', 'sync_version' => 1,
        ]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('sync.tasks.push'), [
                'tasks' => [[
                    'id' => $task->id,
                    'status' => 'postponed',
                    'due_date' => '2026-05-03',
                    'notes' => 'سفر بودم',
                    'updated_at' => now()->addMinute()->toISOString(),
                ]],
            ], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $updatedTask = $task->fresh();
        $this->assertSame('postponed', $updatedTask->status);
        $this->assertSame('2026-05-03', $updatedTask->due_date->toDateString());
        $this->assertSame('سفر بودم', $updatedTask->notes);
    }

    public function test_sync_operation_is_idempotent_for_retried_requests(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'آگلونما']);
        $task = CareTask::create([
            'user_id' => $user->id, 'plant_id' => $plant->id, 'task_type' => 'watering',
            'due_date' => '2026-05-01', 'status' => 'pending', 'sync_version' => 1,
        ]);
        $payload = [
            'operation_id' => 'operation-retry-1',
            'device_id' => 'device-test-1',
            'tasks' => [[
                'id' => $task->id,
                'status' => 'completed',
                'updated_at' => now()->addMinute()->toISOString(),
            ]],
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->postJson(route('api.v1.sync.tasks.push'), $payload, ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->postJson(route('api.v1.sync.tasks.push'), $payload, ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.reason', 'already_applied');

        $this->assertSame(1, SyncOperation::where('user_id', $user->id)
            ->where('operation_id', 'operation-retry-1')
            ->count());
        $this->assertSame(2, $task->fresh()->sync_version);
    }

    public function test_incremental_sync_returns_only_records_changed_after_cursor(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $cursor = now()->subMinute();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'گیاه جدید']);
        $plant->forceFill(['client_updated_at' => now()])->saveQuietly();
        Plant::create(['user_id' => $otherUser->id, 'name' => 'گیاه کاربر دیگر']);

        $response = $this->actingAs($user)->getJson(route('api.v1.sync.pull', [
            'since' => $cursor->toISOString(),
            'device_id' => 'device-pull-1',
        ]))->assertOk();

        $response->assertJsonFragment(['client_uuid' => $plant->client_uuid, 'name' => 'گیاه جدید']);
        $response->assertJsonMissing(['name' => 'گیاه کاربر دیگر']);
        $this->assertDatabaseHas('sync_devices', ['user_id' => $user->id, 'device_id' => 'device-pull-1']);
    }

    public function test_a_second_device_can_bootstrap_records_merged_from_the_first_device(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plants.push'), [
                'operation_id' => 'merge-from-device-a',
                'device_id' => 'device-a',
                'plants' => [[
                    'client_uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                    'name' => 'Shared test fern',
                    'scientific_name' => 'Nephrolepis exaltata',
                    'notes' => null,
                    'is_active' => true,
                    'updated_at' => now()->addMinute()->toISOString(),
                ]],
            ], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        Plant::create(['user_id' => $otherUser->id, 'name' => 'Private other-user plant']);

        $this->actingAs($user)->getJson(route('api.v1.sync.bootstrap', ['device_id' => 'device-b']))
            ->assertOk()
            ->assertJsonCount(1, 'plants')
            ->assertJsonFragment(['name' => 'Shared test fern'])
            ->assertJsonMissing(['name' => 'Private other-user plant']);

        $this->actingAs($user)->getJson(route('api.v1.sync.pull', [
            'device_id' => 'device-b',
            'since' => now()->addDay()->toISOString(),
        ]))->assertOk()->assertJsonCount(0, 'plants');

        $this->assertDatabaseHas('sync_devices', ['user_id' => $user->id, 'device_id' => 'device-a']);
        $this->assertDatabaseHas('sync_devices', ['user_id' => $user->id, 'device_id' => 'device-b']);
    }

    public function test_sync_accepts_settings_and_rejects_an_older_snapshot(): void
    {
        $user = User::factory()->create();
        $newer = now()->addMinute()->toISOString();
        $settings = [
            'locale' => 'en', 'calendar_type' => 'gregorian', 'week_start' => 'monday',
            'warm_months' => [3, 4, 5], 'cold_months' => [1, 2, 6, 7, 8, 9, 10, 11, 12],
            'season_mode' => 'custom', 'timezone' => 'Europe/Berlin',
            'schedule_horizon_days' => 120, 'updated_at' => $newer,
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.settings.push'), ['settings' => [$settings]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->assertSame('en', $user->fresh()->settings->locale);
        $this->assertSame(120, $user->fresh()->settings->schedule_horizon_days);

        $settings['locale'] = 'fa';
        $settings['updated_at'] = now()->subMinute()->toISOString();
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.settings.push'), ['settings' => [$settings]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.reason', 'stale');

        $this->assertSame('en', $user->fresh()->settings->locale);
    }

    public function test_sync_creates_an_offline_plant_and_rejects_an_older_snapshot(): void
    {
        $user = User::factory()->create();
        $newer = now()->addMinute()->toISOString();
        $plant = [
            'client_uuid' => '11111111-1111-4111-8111-111111111111',
            'name' => 'پتوس', 'scientific_name' => 'Epipremnum aureum',
            'notes' => 'نور غیرمستقیم', 'is_active' => true, 'updated_at' => $newer,
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plants.push'), ['plants' => [$plant]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->assertDatabaseHas('plants', ['user_id' => $user->id, 'client_uuid' => $plant['client_uuid'], 'name' => 'پتوس']);

        $plant['name'] = 'نام قدیمی';
        $plant['updated_at'] = now()->subMinute()->toISOString();
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plants.push'), ['plants' => [$plant]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.reason', 'stale');

        $this->assertDatabaseHas('plants', ['user_id' => $user->id, 'client_uuid' => $plant['client_uuid'], 'name' => 'پتوس']);
    }

    public function test_sync_creates_an_offline_fertilizer_and_rejects_an_older_snapshot(): void
    {
        $user = User::factory()->create();
        $fertilizer = [
            'client_uuid' => '22222222-2222-4222-8222-222222222222',
            'name' => 'کود کامل', 'composition' => 'NPK 20-20-20',
            'application_notes' => 'یک قاشق در لیتر آب', 'safety_notes' => 'دور از دسترس کودک',
            'updated_at' => now()->addMinute()->toISOString(),
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.fertilizers.push'), ['fertilizers' => [$fertilizer]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->assertDatabaseHas('fertilizers', [
            'user_id' => $user->id, 'client_uuid' => $fertilizer['client_uuid'], 'name' => 'کود کامل',
        ]);

        $fertilizer['name'] = 'نام قدیمی';
        $fertilizer['updated_at'] = now()->subMinute()->toISOString();
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.fertilizers.push'), ['fertilizers' => [$fertilizer]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.reason', 'stale');

        $this->assertDatabaseHas('fertilizers', [
            'user_id' => $user->id, 'client_uuid' => $fertilizer['client_uuid'], 'name' => 'کود کامل',
        ]);
    }

    public function test_sync_tombstones_plants_and_fertilizers(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = $user->fertilizers()->create(['name' => 'کود کامل']);
        $deletedAt = now()->addMinute()->toISOString();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plants.push'), ['plants' => [[
                'id' => $plant->id, 'client_uuid' => $plant->client_uuid, 'name' => $plant->name,
                'scientific_name' => null, 'notes' => null, 'is_active' => true,
                'updated_at' => $deletedAt, 'deleted_at' => $deletedAt,
            ]]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.fertilizers.push'), ['fertilizers' => [[
                'id' => $fertilizer->id, 'client_uuid' => $fertilizer->client_uuid, 'name' => $fertilizer->name,
                'composition' => null, 'application_notes' => null, 'safety_notes' => null, 'is_depleted' => true,
                'updated_at' => $deletedAt, 'deleted_at' => $deletedAt,
            ]]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);

        $this->assertNotNull(Plant::withTrashed()->find($plant->id)->deleted_at);
        $this->assertNotNull(Fertilizer::withTrashed()->find($fertilizer->id)->deleted_at);
        $this->assertTrue(Fertilizer::withTrashed()->find($fertilizer->id)->is_depleted);
    }

    public function test_sync_upserts_and_tombstones_a_plant_fertilizer_relation(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = $user->fertilizers()->create(['name' => 'کود کامل']);
        $relation = [
            'operation' => 'upsert',
            'client_uuid' => '33333333-3333-4333-8333-333333333333',
            'plant_id' => $plant->id, 'plant_client_uuid' => $plant->client_uuid,
            'fertilizer_id' => $fertilizer->id, 'fertilizer_client_uuid' => $fertilizer->client_uuid,
            'usage_notes' => 'روی خاک', 'updated_at' => now()->addMinute()->toISOString(),
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plant-fertilizers.push'), ['plant_fertilizers' => [$relation]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);
        $this->assertDatabaseHas('fertilizer_plant', [
            'plant_id' => $plant->id, 'fertilizer_id' => $fertilizer->id, 'usage_notes' => 'روی خاک', 'deleted_at' => null,
        ]);

        $relation['operation'] = 'delete';
        $relation['updated_at'] = now()->addMinutes(2)->toISOString();
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.plant-fertilizers.push'), ['plant_fertilizers' => [$relation]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);
        $this->assertNotNull(DB::table('fertilizer_plant')->where('client_uuid', $relation['client_uuid'])->value('deleted_at'));
    }

    public function test_sync_creates_and_merges_a_care_rule_with_canonical_dates(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $fertilizer = $user->fertilizers()->create(['name' => 'کود کامل']);
        $plant->fertilizers()->attach($fertilizer->id);
        $rule = [
            'client_uuid' => '44444444-4444-4444-8444-444444444444',
            'plant_id' => $plant->id, 'plant_client_uuid' => $plant->client_uuid,
            'task_type' => 'fertilizing', 'interval_days_warm' => 14, 'interval_days_cold' => 28,
            'fertilizer_id' => $fertilizer->id, 'fertilizer_client_uuid' => $fertilizer->client_uuid,
            'start_date' => '2026-03-21', 'end_date' => '2026-09-22',
            'instruction' => 'طبق برچسب', 'is_active' => true, 'updated_at' => now()->addMinute()->toISOString(),
        ];

        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.care-rules.push'), ['care_rules' => [$rule]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);
        $storedRule = CareRule::where('client_uuid', $rule['client_uuid'])->firstOrFail();
        $this->assertSame(14, $storedRule->interval_days_warm);
        $this->assertSame('2026-03-21', $storedRule->start_date->toDateString());

        $rule['interval_days_warm'] = 2;
        $rule['updated_at'] = now()->subMinute()->toISOString();
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.care-rules.push'), ['care_rules' => [$rule]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.reason', 'stale');
        $this->assertDatabaseHas('care_rules', ['client_uuid' => $rule['client_uuid'], 'interval_days_warm' => 14]);

        $storedRule = CareRule::where('client_uuid', $rule['client_uuid'])->firstOrFail();
        $delete = [
            'operation' => 'delete', 'id' => $storedRule->id, 'plant_id' => $plant->id,
            'updated_at' => now()->addMinutes(2)->toISOString(),
        ];
        $this->actingAs($user)->withSession(['_token' => 'test-token'])
            ->postJson(route('api.v1.sync.care-rules.push'), ['care_rules' => [$delete]], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk()
            ->assertJsonPath('results.0.accepted', true);
        $this->assertNotNull(CareRule::withTrashed()->find($storedRule->id)->deleted_at);
    }

    public function test_sync_bootstrap_is_scoped_and_contains_the_local_snapshot(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $plant = Plant::create(['user_id' => $user->id, 'name' => 'پتوس']);
        $user->fertilizers()->create(['name' => 'کود کامل']);
        Plant::create(['user_id' => $otherUser->id, 'name' => 'گیاه دیگر']);
        UserSetting::create(['user_id' => $user->id, 'calendar_type' => 'gregorian']);

        $response = $this->actingAs($user)->getJson(route('api.v1.sync.bootstrap'))->assertOk();

        $response->assertJsonPath('settings.calendar_type', 'gregorian')
            ->assertJsonCount(1, 'plants')
            ->assertJsonCount(1, 'fertilizers')
            ->assertJsonStructure(['server_time', 'settings', 'plants', 'fertilizers', 'plant_fertilizers', 'care_rules', 'tasks']);
        $this->assertSame('پتوس', $response->json('plants.0.name'));
    }

    public function test_csv_controls_are_available_from_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('id="data-transfer"', false)
            ->assertSee(route('tasks.export'), false)
            ->assertSee(route('tasks.import'), false);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('settings.edit').'#data-transfer', false)
            ->assertDontSee('مدیریت CSV در تنظیمات')
            ->assertDontSee('خروجی CSV')
            ->assertDontSee('ورود CSV');
    }
}
