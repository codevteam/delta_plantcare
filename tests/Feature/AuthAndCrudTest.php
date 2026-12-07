<?php

namespace Tests\Feature;

use App\Models\Fertilizer;
use App\Models\CatalogFertilizer;
use App\Models\CatalogPlant;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class AuthAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_main_local_app_pages(): void
    {
        foreach (['/dashboard', '/calendar', '/plants', '/inventory', '/settings'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('data-onboarding-enabled="true"', false);
        }
    }

    public function test_guest_plant_and_fertilizer_pages_expose_local_mutation_forms(): void
    {
        $this->get('/plants')
            ->assertOk()
            ->assertSee('data-offline-mutation="plant"', false)
            ->assertSee('name="name"', false);

        $this->get('/inventory')
            ->assertOk()
            ->assertSee('انباری');

        $this->get('/inventory/create')
            ->assertOk()
            ->assertSee('data-offline-mutation="fertilizer"', false);
    }

    public function test_authenticated_plant_page_keeps_a_mount_for_local_first_records(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/plants')
            ->assertOk()
            ->assertSee('data-local-records-container', false)
            ->assertSee('data-local-records', false);
    }

    public function test_inventory_has_a_discoverable_reference_library_link(): void
    {
        $this->get('/inventory')->assertOk()->assertSee(route('catalog.index'), false);
    }

    public function test_guest_settings_are_editable_locally_without_an_account(): void
    {
        $this->get('/settings')
            ->assertOk()
            ->assertSee('data-offline-mutation="user_setting"', false)
            ->assertSee('name="locale"', false)
            ->assertSee('name="calendar_type"', false)
            ->assertSee('name="timezone"', false)
            ->assertSee('data-season-control', false);
    }

    public function test_guest_settings_use_the_three_year_horizon_default(): void
    {
        $this->get('/settings')->assertOk()->assertSee('max="1095"', false)->assertSee('value="365"', false);
    }

    public function test_new_user_settings_rows_use_the_365_day_horizon_database_default(): void
    {
        $user = User::factory()->create();
        $settings = $user->settings()->create();

        $this->assertSame(365, $settings->fresh()->schedule_horizon_days);
    }

    public function test_guest_sync_endpoints_remain_private(): void
    {
        $this->getJson('/api/v1/sync/bootstrap')->assertUnauthorized();
        $this->postJson('/api/v1/sync/settings', ['settings' => []])->assertStatus(419);
    }

    public function test_guest_home_redirects_to_the_shared_local_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_navigation_and_task_labels_follow_the_selected_locale(): void
    {
        $labels = [
            'fa' => ['داشبورد', 'تقویم', 'گلخانه', 'انباری', 'ورود/ثبت‌نام', 'مجموع کارهای امروز'],
            'en' => ['Dashboard', 'Calendar', 'Greenhouse', 'Inventory', 'Sign in / Register', 'Total tasks today'],
            'ar' => ['لوحة التحكم', 'التقويم', 'البيت الزجاجي', 'المخزون', 'تسجيل الدخول / إنشاء حساب', 'إجمالي مهام اليوم'],
            'de' => ['Dashboard', 'Kalender', 'Gewächshaus', 'Lager', 'Anmelden / Registrieren', 'Aufgaben insgesamt heute'],
            'fr' => ['Tableau de bord', 'Calendrier', 'Serre', 'Stock', 'Connexion / Inscription', 'Total des tâches du jour'],
        ];

        foreach ($labels as $locale => $expectedLabels) {
            $response = $this->get('/dashboard?lang='.$locale)->assertOk()->assertSee('lang="'.$locale.'"', false);
            foreach ($expectedLabels as $expectedLabel) $response->assertSee($expectedLabel);
            if ($locale !== 'fa') $response->assertDontSee('گلخانه')->assertDontSee('انباری');
        }
    }

    public function test_namespaced_blade_translations_resolve_in_every_supported_locale(): void
    {
        $keys = collect(File::allFiles(resource_path('views')))
            ->flatMap(fn ($file) => collect((array) preg_match_all("/__\\(\\s*['\"]([a-zA-Z_]+\\.[a-zA-Z0-9_.]+)['\"]\\s*\\)/", $file->getContents(), $matches) ? $matches[1] : []))
            ->unique()
            ->values();

        foreach (['fa', 'en', 'ar', 'de', 'fr'] as $locale) {
            foreach ($keys as $key) {
                $translation = Lang::get($key, [], $locale);
                $this->assertIsString($translation, "{$locale} translation for {$key} must be a string.");
                $this->assertNotSame($key, $translation, "{$locale} is missing the Blade translation {$key}.");
            }
        }
    }

    public function test_login_country_default_matches_the_selected_locale(): void
    {
        foreach (['fa' => '+98', 'en' => '+1', 'ar' => '+966', 'de' => '+49', 'fr' => '+33'] as $locale => $code) {
            $this->get('/login?lang='.$locale)->assertOk()->assertSee('value="'.$code.'" selected', false);
        }
    }

    public function test_login_required_message_matches_the_selected_locale(): void
    {
        foreach ([
            'fa' => 'این فیلد الزامی است.',
            'en' => 'This field is required.',
            'ar' => 'هذا الحقل مطلوب.',
            'de' => 'Dieses Feld ist erforderlich.',
            'fr' => 'Ce champ est obligatoire.',
        ] as $locale => $message) {
            $this->get('/login?lang='.$locale)->assertOk()->assertSee('data-required-message="'.$message.'"', false);
        }
    }

    public function test_calendar_controls_and_task_statuses_follow_the_selected_locale(): void
    {
        $expected = [
            'fa' => ['هفته', 'برنامه فعال', 'برای این روز کاری ثبت نشده است.'],
            'en' => ['Week', 'Active plans', 'No tasks for this day.'],
            'ar' => ['أسبوع', 'خطط نشطة', 'لا توجد مهام لهذا اليوم.'],
            'de' => ['Woche', 'Aktive Pläne', 'Für diesen Tag gibt es keine Aufgaben.'],
            'fr' => ['Semaine', 'Programmes actifs', 'Aucune tâche pour ce jour.'],
        ];

        foreach ($expected as $locale => $labels) {
            $response = $this->get('/calendar?lang='.$locale)->assertOk();
            foreach ($labels as $label) $response->assertSee($label, false);
        }
    }

    public function test_guest_can_load_catalog_plant_options_for_local_onboarding(): void
    {
        CatalogPlant::create([
            'name' => 'گیاه آزمایش onboarding',
            'scientific_name' => 'Epipremnum aureum',
            'watering_interval_days' => 7,
            'watering_interval_warm' => 5,
            'watering_interval_cold' => 10,
        ]);
        CatalogFertilizer::create(['name' => 'کود NPK 10-10-10', 'composition' => 'NPK 10-10-10']);

        $response = $this->getJson('/api/v1/catalog/plants?search=آزمایش onboarding')->assertOk();
        $plant = collect($response->json())->firstWhere('name', 'گیاه آزمایش onboarding');

        $this->assertNotNull($plant);
        $this->assertSame('کود NPK 10-10-10', $plant['fertilizer']['name']);
        $this->assertSame(5, $plant['watering_interval_warm']);
    }

    public function test_security_headers_and_session_cookie_protections_are_present(): void
    {
        config(['app.env' => 'local']);

        $response = $this->get('/');

        $response
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $contentSecurityPolicy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("style-src 'self' 'unsafe-inline' http://localhost:15173", $contentSecurityPolicy);
        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' http://localhost:15173", $contentSecurityPolicy);

        config(['app.env' => 'production']);
        $productionContentSecurityPolicy = (string) $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('http://localhost:15173', $productionContentSecurityPolicy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $productionContentSecurityPolicy);

        User::factory()->create(['username' => 'secure-owner', 'password' => Hash::make('secret-pass')]);
        $response = $this->withSession(['_token' => 'test-token'])->post('/login', [
            '_token' => 'test-token', 'identity' => 'secure-owner', 'password' => 'secret-pass',
        ]);

        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));
    }

    public function test_authenticated_home_continues_to_open_the_account_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_is_translated_and_switches_to_left_to_right_layout(): void
    {
        $this->get(route('login', ['lang' => 'en']))
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Sign in or create an account')
            ->assertSee('Mobile')
            ->assertSee('Email')
            ->assertSee('Username')
            ->assertDontSee('password_confirmation');
    }

    public function test_register_supports_rtl_arabic_translation(): void
    {
        $this->get(route('register', ['lang' => 'ar']))
            ->assertRedirect(route('login', ['lang' => 'ar']))
            ->assertSessionHas('locale', 'ar');
    }

    public function test_unified_auth_creates_a_new_email_account_without_password_confirmation(): void
    {
        $this->withSession(['_token' => 'test-token'])->post(route('login.store'), [
            '_token' => 'test-token',
            'identity_type' => 'email',
            'identity' => 'new-owner@example.test',
            'password' => 'secret-pass',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new-owner@example.test']);
    }

    public function test_unified_auth_logs_in_existing_mobile_account(): void
    {
        User::factory()->create([
            'mobile' => '+989121234567',
            'password' => Hash::make('secret-pass'),
        ]);

        $this->withSession(['_token' => 'test-token'])->post(route('login.store'), [
            '_token' => 'test-token',
            'identity_type' => 'mobile',
            'identity' => '+98 912 123 4567',
            'password' => 'secret-pass',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_unified_auth_returns_one_generic_error_for_existing_identity_with_wrong_password(): void
    {
        User::factory()->create([
            'username' => 'known-owner',
            'password' => Hash::make('secret-pass'),
        ]);

        $this->from(route('login'))->withSession(['_token' => 'test-token'])->post(route('login.store'), [
            '_token' => 'test-token',
            'identity_type' => 'username',
            'identity' => 'known-owner',
            'password' => 'wrong-pass',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['identity']);

        $this->assertGuest();
        $this->assertSame(1, User::where('username', 'known-owner')->count());
    }

    public function test_unified_auth_rejects_invalid_identity_type(): void
    {
        $this->withSession(['_token' => 'test-token'])->post(route('login.store'), [
            '_token' => 'test-token',
            'identity_type' => 'password-reset',
            'identity' => 'someone',
            'password' => 'secret-pass',
        ])->assertSessionHasErrors('identity_type');
    }

    public function test_mobile_auth_requires_an_international_country_prefix(): void
    {
        $response = $this->from(route('login'))->withSession(['_token' => 'test-token'])->post(route('login.store'), [
            '_token' => 'test-token',
            'identity_type' => 'mobile',
            'identity' => '09121234567',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identity');
    }

    public function test_register_page_is_no_longer_a_second_auth_form(): void
    {
        $this->get(route('register', ['lang' => 'ar']))
            ->assertRedirect(route('login', ['lang' => 'ar']))
            ->assertSessionHas('locale', 'ar');
    }

    public function test_registration_validation_errors_follow_the_selected_language(): void
    {
        $response = $this->withSession(['locale' => 'en', '_token' => 'test-token'])
            ->from(route('register', ['lang' => 'en']))
            ->post(route('register.store'), ['_token' => 'test-token']);

        $response->assertSessionHasErrors(['username', 'password']);
        $this->assertSame('The password field is required.', $response->getSession()->get('errors')->get('password')[0]);
    }

    public function test_user_can_register_with_username_and_password(): void
    {
        $response = $this->withSession(['_token' => 'test-token'])->post('/register', [
            '_token' => 'test-token',
            'username' => 'plant-owner',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['username' => 'plant-owner']);
    }

    public function test_registration_requires_a_username_or_mobile(): void
    {
        $response = $this->withSession(['_token' => 'test-token'])->post('/register', [
            '_token' => 'test-token',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_user_can_log_in_with_username_and_password(): void
    {
        User::factory()->create([
            'username' => 'login-owner',
            'password' => Hash::make('secret-pass'),
        ]);

        $this->withSession(['_token' => 'test-token'])->post('/login', [
            '_token' => 'test-token',
            'identity_type' => 'username',
            'identity' => 'login-owner',
            'password' => 'secret-pass',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_authenticated_user_can_update_optional_profile_fields(): void
    {
        $user = User::factory()->create(['username' => 'old-name', 'email' => 'old@example.test']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('پروفایل');

        $this->withSession(['_token' => 'test-token'])->post('/profile', [
            '_token' => 'test-token',
            'name' => 'گلخانه‌دار',
            'username' => 'new-name',
            'mobile' => '+989121234567',
            'email' => 'new@example.test',
        ])->assertRedirect('/profile');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'گلخانه‌دار',
            'username' => 'new-name',
            'mobile' => '+989121234567',
            'email' => 'new@example.test',
        ]);
    }

    public function test_authenticated_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-secret')]);

        $this->actingAs($user)
            ->withSession(['_token' => 'test-token'])
            ->post('/profile/password', [
                '_token' => 'test-token',
                'current_password' => 'old-secret',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
    }

    public function test_password_reset_request_does_not_reveal_if_email_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'recover@example.test']);

        $known = $this->withSession(['_token' => 'test-token'])->post('/forgot-password', ['_token' => 'test-token', 'email' => 'recover@example.test']);
        $unknown = $this->withSession(['_token' => 'test-token'])->post('/forgot-password', ['_token' => 'test-token', 'email' => 'missing@example.test']);

        $known->assertRedirect('/forgot-password')->assertSessionHas('status', 'auth.reset_link_sent');
        $unknown->assertRedirect('/forgot-password')->assertSessionHas('status', 'auth.reset_link_sent');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_token_can_be_used_once_to_set_a_new_password(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.test', 'password' => Hash::make('old-secret')]);
        $token = Password::broker()->createToken($user);

        $this->withSession(['_token' => 'test-token'])->post('/reset-password', [
            '_token' => 'test-token',
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'new-secret',
            'password_confirmation' => 'new-secret',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
        $this->withSession(['_token' => 'test-token'])->post('/reset-password', [
            '_token' => 'test-token',
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'another-secret',
            'password_confirmation' => 'another-secret',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
    }

    public function test_password_reset_token_is_rejected_after_expiry(): void
    {
        $user = User::factory()->create(['email' => 'expired-reset@example.test', 'password' => Hash::make('old-secret')]);
        $token = Password::broker()->createToken($user);

        $this->travel(61)->minutes();
        $this->withSession(['_token' => 'test-token'])->post('/reset-password', [
            '_token' => 'test-token',
            'token' => $token,
            'email' => 'expired-reset@example.test',
            'password' => 'new-secret',
            'password_confirmation' => 'new-secret',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-secret', $user->fresh()->password));
        $this->travelBack();
    }

    public function test_password_reset_email_requests_are_throttled(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'throttled-reset@example.test']);

        foreach (range(1, 2) as $attempt) {
            $this->withSession(['_token' => 'test-token'])->post('/forgot-password', [
                '_token' => 'test-token',
                'email' => 'throttled-reset@example.test',
            ])->assertRedirect('/forgot-password')->assertSessionHas('status', 'auth.reset_link_sent');
        }

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_plant_name_is_required_and_valid_plant_is_owned_by_current_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->from('/plants/create')
            ->withSession(['_token' => 'test-token'])
            ->post('/plants', ['_token' => 'test-token', 'name' => ''])
            ->assertRedirect('/plants/create')
            ->assertSessionHasErrors('name');

        $this->withSession(['_token' => 'test-token'])->post('/plants', [
            '_token' => 'test-token',
            'name' => 'پتوس',
            'scientific_name' => 'Epipremnum aureum',
            'notes' => 'بررسی رطوبت خاک پیش از آبیاری',
        ])->assertRedirect('/plants');

        $this->assertDatabaseHas('plants', [
            'user_id' => $user->id,
            'name' => 'پتوس',
        ]);
    }

    public function test_users_cannot_access_another_users_plant_or_fertilizer(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $plant = Plant::create(['user_id' => $owner->id, 'name' => 'گیاه مالک دیگر']);
        $fertilizer = Fertilizer::create(['user_id' => $owner->id, 'name' => 'کود مالک دیگر']);

        $this->actingAs($otherUser);

        $this->get("/plants/{$plant->id}")->assertNotFound();
        $this->get("/inventory/{$fertilizer->id}/edit")->assertNotFound();
    }
}
