<?php

namespace Tests\Feature;

use App\Models\Fertilizer;
use App\Models\CatalogSoil;
use App\Models\CatalogPlant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_filters_items_by_category(): void
    {
        $user = User::factory()->create();
        Fertilizer::create(['user_id' => $user->id, 'category' => 'fertilizer', 'name' => 'کود کامل']);
        Fertilizer::create(['user_id' => $user->id, 'category' => 'soil', 'name' => 'خاک برگ', 'item_type' => 'خاک آلی', 'ph' => '6.5', 'drainage' => 'خوب']);

        $this->actingAs($user)->get(route('inventory.index', ['category' => 'soil']))
            ->assertOk()
            ->assertSee('خاک برگ')
            ->assertDontSee('کود کامل');
    }

    public function test_user_can_create_a_soil_inventory_item(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->post(route('inventory.store'), [
            '_token' => 'test-token', 'category' => 'soil', 'name' => 'پرلیت و کوکوپیت', 'item_type' => 'بستر سبک',
            'composition' => 'پرلیت، کوکوپیت', 'ph' => '6', 'drainage' => 'سریع', 'notes' => 'برای تعویض خاک',
        ], ['X-CSRF-TOKEN' => 'test-token'])->assertRedirect(route('inventory.index'));

        $this->assertDatabaseHas('fertilizers', ['user_id' => $user->id, 'category' => 'soil', 'name' => 'پرلیت و کوکوپیت', 'ph' => '6']);
    }

    public function test_user_can_mark_inventory_item_depleted_and_restock_it(): void
    {
        $user = User::factory()->create();
        $item = Fertilizer::create(['user_id' => $user->id, 'category' => 'fertilizer', 'name' => 'کود کامل']);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->patch(route('inventory.stock-status', $item), ['_token' => 'test-token', 'is_depleted' => true], ['X-CSRF-TOKEN' => 'test-token'])->assertRedirect();
        $this->assertDatabaseHas('fertilizers', ['id' => $item->id, 'is_depleted' => true]);

        $this->actingAs($user)->withSession(['_token' => 'test-token'])->patch(route('inventory.stock-status', $item), ['_token' => 'test-token', 'is_depleted' => false], ['X-CSRF-TOKEN' => 'test-token'])->assertRedirect();
        $this->assertDatabaseHas('fertilizers', ['id' => $item->id, 'is_depleted' => false]);

        $this->actingAs($user)->get(route('inventory.index', ['category' => 'fertilizer']))
            ->assertOk()
            ->assertSee(__('inventory.mark_depleted'));
    }

    public function test_every_inventory_category_renders_the_depletion_action(): void
    {
        $user = User::factory()->create();
        Fertilizer::create(['user_id' => $user->id, 'category' => 'fertilizer', 'name' => 'کود کامل']);
        Fertilizer::create(['user_id' => $user->id, 'category' => 'soil', 'name' => 'بستر سبک']);

        $response = $this->actingAs($user)->get(route('inventory.index'));

        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), __('inventory.mark_depleted')));
    }

    public function test_inventory_action_labels_are_translated_in_all_supported_languages(): void
    {
        foreach (['fa', 'en', 'ar', 'de', 'fr'] as $locale) {
            app()->setLocale($locale);
            $this->assertNotSame('inventory.delete_short', __('inventory.delete_short'));
            $this->assertNotSame('inventory.mark_depleted', __('inventory.mark_depleted'));
        }
    }

    public function test_inventory_stock_status_is_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item = Fertilizer::create(['user_id' => $owner->id, 'category' => 'fertilizer', 'name' => 'کود خصوصی']);

        $this->actingAs($other)->withSession(['_token' => 'test-token'])->patch(route('inventory.stock-status', $item), ['_token' => 'test-token', 'is_depleted' => true], ['X-CSRF-TOKEN' => 'test-token'])->assertNotFound();
        $this->assertDatabaseHas('fertilizers', ['id' => $item->id, 'is_depleted' => false]);
    }

    public function test_soil_library_works_with_the_sqlite_test_database(): void
    {
        $this->get('/library/soils')->assertOk()->assertSee('بستر برگ‌پوسیده')->assertDontSee('خاک برگ');
    }

    public function test_growing_media_catalog_localizes_curated_copy_without_changing_saved_data(): void
    {
        $response = $this->get('/library/soils?lang=en')->assertOk()
            ->assertSee('Leaf mold growing medium')
            ->assertSee('Decomposed leaves and organic matter')
            ->assertSee('Moderate');

        $response->assertSee('data-catalog-growing-medium-name="بستر برگ‌پوسیده"', false);
        $this->get('/library/soils/1?lang=en')->assertOk()
            ->assertSee('For houseplants with general growing needs');
    }

    public function test_generic_seeded_plant_and_fertilizer_copy_is_localized(): void
    {
        $this->get('/library/plants?lang=en')->assertOk()
            ->assertSee('Registered plant; verify its scientific name against the nursery label or a trusted plant source.')
            ->assertDontSee('گونهٔ ثبت‌شده؛ نام علمی را با برچسب نهال یا منبع گیاه تطبیق دهید');

        $this->get('/library/fertilizers?lang=en')->assertOk()
            ->assertSee('As stated on the manufacturer label')
            ->assertSee('>Fertilizer NPK 10-10-10</h2>', false)
            ->assertSee('>Fertilizer Urea</h2>', false);

        $this->get('/library/fertilizers/17?lang=en')->assertOk()
            ->assertSee('>Fertilizer NPK 10-10-10</h1>', false)
            ->assertSee('Growing season; reduce use when light or growth is limited.');
    }

    public function test_curated_plant_care_profile_is_localized_in_its_detail_view(): void
    {
        $plant = CatalogPlant::where('name', 'آگلونما')->firstOrFail();

        $this->get(route('catalog.plants.show', ['catalogPlant' => $plant->id, 'lang' => 'en']))->assertOk()
            ->assertSee('A decorative foliage plant that adapts to medium light; variegated varieties need brighter light.')
            ->assertSee('Medium, indirect light; brighter light for variegated varieties')
            ->assertSee('Harmful if eaten');
    }

    public function test_curated_pothos_profile_is_localized_in_its_detail_view(): void
    {
        $plant = CatalogPlant::where('name', 'پتوس')->firstOrFail();

        $this->get(route('catalog.plants.show', ['catalogPlant' => $plant->id, 'lang' => 'en']))->assertOk()
            ->assertSee('An adaptable trailing plant that tolerates low light but grows best in bright, indirect light.')
            ->assertSee('Use a light, well-draining growing medium; let its surface dry slightly between waterings.')
            ->assertSee('Harmful if ingested by pets or children.');
    }

    public function test_legacy_catalog_soil_names_render_with_growing_medium_wording(): void
    {
        $legacy = new CatalogSoil(['name' => 'خاک کاکتوس']);

        $this->assertSame('بستر کاکتوس', $legacy->name);
    }

    public function test_resource_center_links_to_plants_fertilizers_and_growing_media(): void
    {
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('catalog.plants'), false)
            ->assertSee(route('catalog.fertilizers'), false)
            ->assertSee(route('catalog.soils'), false);

        $this->get(route('catalog.plants'))->assertOk()->assertSee(route('catalog.fertilizers'), false)->assertSee(route('catalog.soils'), false);
        $this->get(route('catalog.fertilizers'))->assertOk()->assertSee(route('catalog.plants'), false)->assertSee(route('catalog.soils'), false);
        $this->get(route('catalog.soils'))->assertOk()->assertSee(route('catalog.plants'), false)->assertSee(route('catalog.fertilizers'), false);
    }
}
