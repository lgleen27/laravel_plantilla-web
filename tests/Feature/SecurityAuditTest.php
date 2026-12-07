<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomeCategoryCard;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guests_are_redirected_from_all_admin_endpoints(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->post(route('admin.categories.reorder'), [])->assertRedirect(route('login'));
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->post(route('admin.products.reorder'), [])->assertRedirect(route('login'));
        $this->get(route('admin.products.featured.index'))->assertRedirect(route('login'));
        $this->post(route('admin.products.featured.update'), [])->assertRedirect(route('login'));
        $this->get(route('admin.home-cards.index'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.index'))->assertRedirect(route('login'));
    }

    public function test_viewer_cannot_access_any_mutating_or_reorder_endpoints(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $category = Category::create(['name' => 'Cat 1', 'slug' => 'cat-1', 'is_active' => true]);
        $product = Product::create(['name' => 'Prod 1', 'status' => 'active']);
        $card = HomeCategoryCard::create(['title' => 'Card 1', 'color' => 'sky', 'is_active' => true]);

        // Rutas de solo lectura permitidas
        $this->actingAs($viewer)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.home-cards.index'))->assertOk();

        // Rutas bloqueadas (incluyendo reordenamientos)
        $this->actingAs($viewer)->post(route('admin.categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.categories.reorder'), ['order' => [['id' => $category->id, 'position' => 1]]])->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.categories.destroy', $category))->assertForbidden();

        $this->actingAs($viewer)->get(route('admin.products.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.products.reorder'), ['order' => [['id' => $product->id, 'position' => 1]]])->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.products.featured.index'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.products.featured.update'), ['order' => [$product->id]])->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.products.destroy', $product))->assertForbidden();

        $this->actingAs($viewer)->get(route('admin.home-cards.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.home-cards.reorder'), ['order' => [['id' => $card->id, 'position' => 1]]])->assertForbidden();

        $this->actingAs($viewer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.settings.update'), ['whatsapp_number' => '123'])->assertForbidden();
    }

    public function test_admin_and_editor_cannot_access_super_admin_only_routes(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        foreach ([$admin, $editor] as $user) {
            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.settings.update'), ['whatsapp_number' => '123'])->assertForbidden();
        }

        // Editor no puede crear ni reordenar categorías ni eliminar productos
        $category = Category::create(['name' => 'Cat E', 'slug' => 'cat-e', 'is_active' => true]);
        $product = Product::create(['name' => 'Prod E', 'status' => 'active']);

        $this->actingAs($editor)->post(route('admin.categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($editor)->post(route('admin.categories.reorder'), ['order' => [['id' => $category->id, 'position' => 1]]])->assertForbidden();
        $this->actingAs($editor)->delete(route('admin.products.destroy', $product))->assertForbidden();
    }

    public function test_super_admin_cannot_demote_themselves(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
                'role' => 'viewer',
            ])
            ->assertRedirect();

        $this->assertTrue($superAdmin->fresh()->hasRole('super-admin'));
    }

    public function test_product_update_prevents_idor_deleting_other_products_media_or_variants(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $category = Category::create(['name' => 'Congeladores', 'slug' => 'congeladores', 'is_active' => true]);

        $productA = Product::create(['name' => 'Producto A', 'status' => 'active']);
        $productA->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        $variantA = ProductVariant::create(['product_id' => $productA->id, 'name' => 'Única', 'status' => 'active', 'sort_order' => 1]);
        $pathA = UploadedFile::fake()->image('a.jpg')->store('products/a', 'public');
        $variantA->media()->create([
            'collection' => 'gallery',
            'disk' => 'public',
            'path' => $pathA,
            'file_name' => 'a.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 100,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $productB = Product::create(['name' => 'Producto B', 'status' => 'active']);
        $productB->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        $variantB = ProductVariant::create(['product_id' => $productB->id, 'name' => 'Única B', 'status' => 'active', 'sort_order' => 1]);
        $pathB = UploadedFile::fake()->image('b.jpg')->store('products/b', 'public');
        $mediaB = $variantB->media()->create([
            'collection' => 'gallery',
            'disk' => 'public',
            'path' => $pathB,
            'file_name' => 'b.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 100,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->put(route('admin.products.update', $productA), [
            'name' => 'Producto A Editado',
            'category_id' => $category->id,
            'status' => 'active',
            'is_featured' => 0,
            'delete_media' => [$mediaB->id],
            'delete_variants' => [$variantB->id],
            'existing_variants' => [
                $variantA->id => ['id' => $variantA->id, 'name' => 'Única'],
            ],
        ])->assertRedirect();

        // Media y variante de Producto B deben permanecer intactas
        $this->assertDatabaseHas('media', ['id' => $mediaB->id]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id]);
        Storage::disk('public')->assertExists($pathB);
    }

    public function test_settings_sanitizes_google_maps_iframe_and_ignores_unknown_keys(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        // Rechaza script / URL no permitida
        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'google_maps_iframe' => '<script>alert(1)</script><iframe src="https://evil.example/x"></iframe>',
        ])->assertSessionHasErrors('google_maps_iframe');

        // Acepta iframe válido de Google Maps y descarta llaves arbitrarias
        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'whatsapp_number' => '+52 378-105-6303',
            'google_maps_iframe' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18" onclick="alert(1)"></iframe>',
            'arbitrary_injected_key' => 'hacked',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('523781056303', Setting::get('whatsapp_number'));
        $savedIframe = Setting::get('google_maps_iframe');
        $this->assertStringContainsString('https://www.google.com/maps/embed?pb=!1m18', $savedIframe);
        $this->assertStringNotContainsString('onclick', $savedIframe);
        $this->assertDatabaseMissing('settings', ['key' => 'arbitrary_injected_key']);
    }

    public function test_home_cards_reject_javascript_urls_and_unsafe_custom_colors(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->post(route('admin.home-cards.store'), [
            'title' => 'XSS Card',
            'color' => 'custom',
            'custom_color' => 'red; background-image: url(javascript:alert(1))',
            'custom_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['custom_color', 'custom_url']);
    }

    public function test_public_responses_include_security_headers_and_cached_settings_invalidate_on_save(): void
    {
        Setting::create(['key' => 'hero_title', 'value' => 'Título Inicial']);

        $first = $this->get(route('public.home'));
        $first->assertOk();
        $first->assertSee('Título Inicial');
        $first->assertHeader('X-Content-Type-Options', 'nosniff');
        $first->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $first->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        Setting::where('key', 'hero_title')->firstOrFail()->update(['value' => 'Título Actualizado']);

        $second = $this->get(route('public.home'));
        $second->assertOk();
        $second->assertSee('Título Actualizado');
    }
}
