<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShareFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_show_renders_dynamic_open_graph_tags_and_share_controls(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Congeladores',
            'slug' => 'congeladores',
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Congelador Curvo 460',
            'description' => 'Congelador horizontal de tapa curva ideal para helados.',
            'status' => 'active',
        ]);
        $product->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '460L',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $path = UploadedFile::fake()->image('curvo.png')->store('products/test', 'public');
        $variant->media()->create([
            'collection' => 'gallery',
            'disk' => 'public',
            'path' => $path,
            'file_name' => 'curvo.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.product.show', ['product' => $product->slug, 'variant' => $variant->id]));

        $response->assertOk();
        $response->assertSee('property="og:type" content="product"', false);
        $response->assertSee('Congelador Curvo 460', false);
        $response->assertSee(Storage::disk('public')->url($path), false);
        $response->assertSee('id="shareProductWhatsapp"', false);
        $response->assertSee('id="copyProductLink"', false);
        $response->assertSee('id="toggleProductShareList"', false);
    }

    public function test_catalog_renders_category_open_graph_and_share_controls(): void
    {
        $category = Category::create([
            'name' => 'Colchones',
            'slug' => 'colchones',
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Colchón Ortopédico Queen',
            'status' => 'active',
        ]);
        $product->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Queen',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.catalog', ['category' => $category->id]));

        $response->assertOk();
        $response->assertSee('Colchones — Catálogo | Mueblería Liz y Congela', false);
        $response->assertSee('Enviar lista por WhatsApp', false);
        $response->assertSee('js-copy-link', false);
        $response->assertSee('js-toggle-share-item', false);
    }

    public function test_catalog_items_query_filters_shared_product_list_safely(): void
    {
        $category = Category::create([
            'name' => 'Recámaras',
            'slug' => 'recamaras',
            'is_active' => true,
        ]);

        $productA = Product::create(['name' => 'Recámara Madrid', 'status' => 'active']);
        $productA->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        $variantA = ProductVariant::create(['product_id' => $productA->id, 'name' => 'Única', 'status' => 'active', 'sort_order' => 1]);

        $productB = Product::create(['name' => 'Recámara Roma', 'status' => 'active']);
        $productB->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        $variantB = ProductVariant::create(['product_id' => $productB->id, 'name' => 'Única', 'status' => 'active', 'sort_order' => 1]);

        $productC = Product::create(['name' => 'Recámara Oculta', 'status' => 'active']);
        $productC->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        ProductVariant::create(['product_id' => $productC->id, 'name' => 'Única', 'status' => 'active', 'sort_order' => 1]);

        $response = $this->get(route('public.catalog', [
            'items' => "{$variantA->id},abc,-5,{$variantB->id}",
        ]));

        $response->assertOk();
        $response->assertSee('Selección compartida');
        $response->assertSee('Recámara Madrid');
        $response->assertSee('Recámara Roma');
        $response->assertDontSee('Recámara Oculta');
        $response->assertSee('Ver más artículos');
    }

    public function test_home_featured_products_include_quick_share_actions(): void
    {
        $category = Category::create([
            'name' => 'Destacados Cat',
            'slug' => 'destacados-cat',
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Congelador Destacado',
            'status' => 'active',
            'is_featured' => true,
        ]);
        $product->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        ProductVariant::create(['product_id' => $product->id, 'name' => 'Única', 'status' => 'active', 'sort_order' => 1]);

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('Congelador Destacado');
        $response->assertSee('product-card-share-row', false);
        $response->assertSee('id="shareListBar"', false);
    }
}
