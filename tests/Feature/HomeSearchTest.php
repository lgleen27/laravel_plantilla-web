<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomeCategoryCard;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_catalog_search_form_with_only_active_categories(): void
    {
        Category::create([
            'name' => 'Congeladores Comerciales',
            'slug' => 'congeladores-comerciales',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'name' => 'Categoría Oculta',
            'slug' => 'categoria-oculta',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        Category::clearPublicCache();

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('home-search-section', false);
        $response->assertSee('action="' . route('public.catalog') . '"', false);
        $response->assertSee('name="search"', false);
        $response->assertSee('name="category"', false);
        $response->assertSee('Congeladores Comerciales');
        $response->assertDontSee('Categoría Oculta');
    }

    public function test_catalog_search_query_from_home_filters_products(): void
    {
        $category = Category::create([
            'name' => 'Congeladores',
            'slug' => 'congeladores',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $matchingProduct = Product::create([
            'name' => 'Congelador Tapa Cofre 200L',
            'status' => 'active',
            'is_quotable' => true,
        ]);
        $matchingProduct->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 1]]);
        ProductVariant::create([
            'product_id' => $matchingProduct->id,
            'name' => 'Única',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $otherProduct = Product::create([
            'name' => 'Silla de Madera',
            'status' => 'active',
            'is_quotable' => true,
        ]);
        $otherProduct->categories()->sync([$category->id => ['is_primary' => true, 'sort_order' => 2]]);
        ProductVariant::create([
            'product_id' => $otherProduct->id,
            'name' => 'Única',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.catalog', [
            'search' => 'Tapa Cofre',
            'category' => $category->id,
        ]));

        $response->assertOk();
        $response->assertSee('Congelador Tapa Cofre 200L');
        $response->assertDontSee('Silla de Madera');
    }

    public function test_home_displays_search_and_categories_before_about_section(): void
    {
        HomeCategoryCard::create([
            'tag' => 'Calidad',
            'title' => 'Congeladores Comerciales',
            'color' => 'sky',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        HomeCategoryCard::clearPublicCache();

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $html = $response->getContent();

        $searchPos = strpos($html, 'home-search-section');
        $categoriesPos = strpos($html, 'categories-bento-section');
        $aboutPos = strpos($html, 'about-section');

        $this->assertNotFalse($searchPos);
        $this->assertNotFalse($categoriesPos);
        $this->assertNotFalse($aboutPos);
        $this->assertLessThan($categoriesPos, $searchPos);
        $this->assertLessThan($aboutPos, $categoriesPos);
    }
}
