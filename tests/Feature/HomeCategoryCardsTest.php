<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomeCategoryCard;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomeCategoryCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super-admin', 'web');
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('editor', 'web');
        Role::findOrCreate('viewer', 'web');
    }

    public function test_public_home_displays_only_active_cards_in_sort_order(): void
    {
        $category = Category::create([
            'name' => 'Congeladores Horizontales',
            'slug' => 'congeladores-horizontales',
            'is_active' => true,
        ]);

        HomeCategoryCard::create([
            'tag' => 'Segundo',
            'title' => 'Tarjeta Dos',
            'color' => 'emerald',
            'custom_url' => '/catalogo?marca=torrey',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        HomeCategoryCard::create([
            'tag' => 'Primero',
            'title' => 'Tarjeta Uno',
            'color' => 'sky',
            'category_id' => $category->id,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        HomeCategoryCard::create([
            'tag' => 'Oculta',
            'title' => 'Tarjeta Inactiva',
            'color' => 'purple',
            'is_active' => false,
            'sort_order' => 3,
        ]);

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSeeInOrder(['Tarjeta Uno', 'Tarjeta Dos']);
        $response->assertDontSee('Tarjeta Inactiva');
        $response->assertSee(route('public.catalog', ['category' => $category->id]), false);
        $response->assertSee('/catalogo?marca=torrey', false);
    }

    public function test_public_home_marks_odd_grid_when_active_card_count_is_odd(): void
    {
        foreach ([1, 2, 3] as $index) {
            HomeCategoryCard::create([
                'title' => "Tarjeta {$index}",
                'color' => 'sky',
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }

        $oddResponse = $this->get(route('public.home'));
        $oddResponse->assertOk();
        $oddResponse->assertSee('bento-categories-grid--odd');

        HomeCategoryCard::create([
            'title' => 'Tarjeta 4',
            'color' => 'emerald',
            'is_active' => true,
            'sort_order' => 4,
        ]);

        $evenResponse = $this->get(route('public.home'));
        $evenResponse->assertOk();
        $evenResponse->assertDontSee('bento-categories-grid--odd');
    }

    public function test_admin_can_create_edit_toggle_reorder_and_delete_home_cards(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $category = Category::create([
            'name' => 'Paleteros',
            'slug' => 'paleteros',
            'is_active' => true,
        ]);

        $firstImage = UploadedFile::fake()->image('card1.png');

        // Crear
        $createResponse = $this->actingAs($admin)->post(route('admin.home-cards.store'), [
            'tag' => 'Novedad',
            'title' => 'Paleteros Acero',
            'color' => 'sky',
            'category_id' => $category->id,
            'image' => $firstImage,
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('admin.home-cards.index'));

        $card1 = HomeCategoryCard::firstOrFail();
        $this->assertSame('Paleteros Acero', $card1->title);
        $this->assertTrue($card1->is_active);
        $this->assertNotNull($card1->image_path);
        Storage::disk('public')->assertExists($card1->image_path);

        $originalImagePath = $card1->image_path;

        // Crear segunda tarjeta
        $this->actingAs($admin)->post(route('admin.home-cards.store'), [
            'tag' => 'Hogar',
            'title' => 'Muebles de Cocina',
            'color' => 'orange',
            'custom_url' => '/catalogo?search=cocina',
            'is_active' => '1',
        ])->assertRedirect(route('admin.home-cards.index'));

        $card2 = HomeCategoryCard::where('id', '!=', $card1->id)->firstOrFail();

        // Editar con color personalizado y nueva imagen
        $newImage = UploadedFile::fake()->image('card1-new.png');
        $this->actingAs($admin)->put(route('admin.home-cards.update', $card1), [
            'tag' => 'Actualizada',
            'title' => 'Paleteros Pro',
            'color' => 'custom',
            'custom_color' => '#0284c7',
            'category_id' => $category->id,
            'image' => $newImage,
            'is_active' => '1',
        ])->assertRedirect(route('admin.home-cards.index'));

        $card1->refresh();
        $this->assertSame('Paleteros Pro', $card1->title);
        $this->assertSame('custom', $card1->color);
        $this->assertSame('#0284c7', $card1->custom_color);
        Storage::disk('public')->assertMissing($originalImagePath);
        Storage::disk('public')->assertExists($card1->image_path);

        // Toggle estado
        $this->actingAs($admin)
            ->patch(route('admin.home-cards.toggle', $card1))
            ->assertRedirect(route('admin.home-cards.index'));
        $this->assertFalse($card1->fresh()->is_active);

        // Reordenar por Drag & Drop
        $this->actingAs($admin)->postJson(route('admin.home-cards.reorder'), [
            'order' => [
                ['id' => $card2->id, 'position' => 1],
                ['id' => $card1->id, 'position' => 2],
            ],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(1, $card2->fresh()->sort_order);
        $this->assertSame(2, $card1->fresh()->sort_order);

        // Eliminar y verificar recompactación de orden y limpieza de imagen
        $imageToDelete = $card1->image_path;
        $this->actingAs($admin)
            ->delete(route('admin.home-cards.destroy', $card1))
            ->assertRedirect(route('admin.home-cards.index'));

        $this->assertDatabaseMissing('home_category_cards', ['id' => $card1->id]);
        Storage::disk('public')->assertMissing($imageToDelete);
        $this->assertSame(1, $card2->fresh()->sort_order);
    }

    public function test_viewer_can_view_index_but_cannot_mutate_home_cards(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $card = HomeCategoryCard::create([
            'title' => 'Solo Lectura',
            'color' => 'sky',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)->get(route('admin.home-cards.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.home-cards.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.home-cards.store'), [
            'title' => 'Intento',
            'color' => 'sky',
        ])->assertForbidden();
        $this->actingAs($viewer)->patch(route('admin.home-cards.toggle', $card))->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.home-cards.destroy', $card))->assertForbidden();
    }

    public function test_migration_migrates_legacy_bento_settings_to_home_category_cards(): void
    {
        $category = Category::create([
            'name' => 'Congelador Cofre',
            'slug' => 'congelador-cofre',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Setting::create(['key' => 'bento_box_1_tag', 'value' => 'Calidad garantizada']);
        Setting::create(['key' => 'bento_box_1_title', 'value' => 'Congelador tapa cofre']);
        Setting::create(['key' => 'bento_box_1_color', 'value' => 'teal']);
        Setting::create(['key' => 'bento_box_1_category_id', 'value' => (string) $category->id]);
        Setting::create(['key' => 'bento_box_1_url', 'value' => '/catalogo?oferta=1']);

        $migration = require database_path('migrations/2026_12_04_000001_create_home_category_cards_table.php');
        $migration->down();
        $migration->up();

        $this->assertDatabaseCount('home_category_cards', 4);

        $firstCard = HomeCategoryCard::ordered()->firstOrFail();
        $this->assertSame('Calidad garantizada', $firstCard->tag);
        $this->assertSame('Congelador tapa cofre', $firstCard->title);
        $this->assertSame('teal', $firstCard->color);
        $this->assertSame($category->id, $firstCard->category_id);
        $this->assertSame('/catalogo?oferta=1', $firstCard->custom_url);
        $this->assertSame(1, $firstCard->sort_order);
        $this->assertTrue($firstCard->is_active);
    }

    public function test_super_admin_can_update_section_heading_in_settings(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'bento_section_title' => 'Nuestras Líneas Principales',
            'bento_section_subtitle' => 'Subtítulo personalizado desde ajustes',
        ])->assertRedirect();

        $this->assertSame('Nuestras Líneas Principales', Setting::get('bento_section_title'));
        $this->assertSame('Subtítulo personalizado desde ajustes', Setting::get('bento_section_subtitle'));
    }

    public function test_public_home_applies_wide_image_modifier_for_horizontal_card_images(): void
    {
        Storage::fake('public');

        $wideFile = UploadedFile::fake()->image('colchon.png', 900, 500);
        $squareFile = UploadedFile::fake()->image('congelador.png', 500, 500);

        $widePath = $wideFile->store('categories', 'public');
        $squarePath = $squareFile->store('categories', 'public');

        HomeCategoryCard::create([
            'title' => 'Colchones',
            'color' => 'navy',
            'image_path' => $widePath,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        HomeCategoryCard::create([
            'title' => 'Congeladores',
            'color' => 'sky',
            'image_path' => $squarePath,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('bento-image-wrapper--wide');
    }

    public function test_public_home_uses_catalog_product_image_fallback_or_watermark_when_card_has_no_image(): void
    {
        Storage::fake('public');

        $catWithProduct = Category::create([
            'name' => 'Estufas',
            'slug' => 'estufas',
            'is_active' => true,
        ]);

        $product = \App\Models\Product::create([
            'name' => 'Estufa 4 Quemadores',
            'status' => 'active',
        ]);
        $product->categories()->sync([$catWithProduct->id => ['is_primary' => true, 'sort_order' => 1]]);
        $variant = \App\Models\ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Única',
            'status' => 'active',
            'sort_order' => 1,
        ]);
        $fallbackPath = UploadedFile::fake()->image('estufa.jpg', 500, 500)->store('products/estufa', 'public');
        $variant->media()->create([
            'collection' => 'gallery',
            'disk' => 'public',
            'path' => $fallbackPath,
            'file_name' => 'estufa.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 100,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $catEmpty = Category::create([
            'name' => 'Varios',
            'slug' => 'varios',
            'is_active' => true,
        ]);

        HomeCategoryCard::create([
            'title' => 'Estufas',
            'color' => 'orange',
            'category_id' => $catWithProduct->id,
            'image_path' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        HomeCategoryCard::create([
            'title' => 'Varios',
            'color' => 'sky',
            'category_id' => $catEmpty->id,
            'image_path' => null,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('bento-fallback-frame', false);
        $response->assertSee(Storage::disk('public')->url($fallbackPath), false);
        $response->assertSee('bento-watermark-badge', false);
    }
}
