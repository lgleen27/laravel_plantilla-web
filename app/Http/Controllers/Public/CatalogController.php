<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HomeCategoryCard;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CatalogController extends Controller
{
    /**
     * Página de inicio
     */
    public function index()
    {
        $featuredProducts = Cache::remember('public_featured_products', 3600, function () {
            $featuredQuery = Product::with([
                'categories',
                'variants' => function ($query) {
                    $query->where('status', 'active')
                        ->with([
                            'media' => function ($mediaQuery) {
                                $mediaQuery->where('collection', 'gallery')
                                    ->orderBy('sort_order')
                                    ->orderBy('id');
                            },
                        ]);
                },
            ])
                ->where('is_featured', true)
                ->where('status', '!=', 'draft')
                ->where('is_quotable', true);

            if (Setting::get('catalog_only_with_images', '0') == '1') {
                $featuredQuery->where(function ($subQuery) {
                    $subQuery->whereHas('variants.media')
                        ->orWhereHas('media');
                });
            }

            $items = $featuredQuery->orderBy('featured_sort_order', 'asc')
                ->limit(6)
                ->get();

            foreach ($items as $product) {
                $product->setRelation('primaryCategory', $product->categories->firstWhere('pivot.is_primary', true) ?? $product->categories->first());
            }

            return $items;
        });

        $homeCards = Cache::remember('public_home_cards', 3600, function () {
            $cards = HomeCategoryCard::with('category')
                ->active()
                ->ordered()
                ->get();

            foreach ($cards as $card) {
                $card->resolvePublicImage();
            }

            return $cards;
        });

        $categories = $this->getActiveCategories();

        return view('public.home', compact('featuredProducts', 'homeCards', 'categories'));
    }

    /**
     * Obtiene las categorías activas cacheadas para el menú de filtros.
     */
    protected function getActiveCategories()
    {
        return Cache::remember('public_active_categories', 3600, function () {
            return Category::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'slug', 'sort_order']);
        });
    }

    /**
     * Catálogo de productos (mostrando variantes como registros individuales)
     */
    public function catalog(Request $request)
    {
        // Verificamos solo periódicamente si existen productos activos sin variante por defecto
        Cache::remember('catalog_variants_checked', 3600, function () {
            if (Product::where('status', '!=', 'draft')->where('is_quotable', true)->whereDoesntHave('variants')->exists()) {
                Product::where('status', '!=', 'draft')
                    ->where('is_quotable', true)
                    ->whereDoesntHave('variants')
                    ->each(function ($p) {
                        $p->variants()->create([
                            'name' => 'Única',
                            'sku' => $p->sku,
                            'status' => 'active',
                            'sort_order' => 1,
                        ]);
                    });
            }

            return true;
        });

        // Consultamos las variantes activas con sus productos asociados
        $query = ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('product_variants.status', 'active')
            ->whereNull('product_variants.deleted_at')
            ->where('products.status', '!=', 'draft')
            ->where('products.is_quotable', true)
            ->whereNull('products.deleted_at')
            ->with([
                'product' => function ($productQuery) {
                    $productQuery->with([
                        'categories',
                        'media' => function ($mediaQuery) {
                            $mediaQuery->where('collection', 'gallery')
                                ->orderBy('sort_order')
                                ->orderBy('id');
                        },
                        'variants' => function ($variantsQuery) {
                            $variantsQuery->where('status', 'active')
                                ->with([
                                    'media' => function ($mediaQuery) {
                                        $mediaQuery->where('collection', 'gallery')
                                            ->orderBy('sort_order')
                                            ->orderBy('id');
                                    },
                                ]);
                        },
                    ]);
                },
                'media' => function ($mediaQuery) {
                    $mediaQuery->where('collection', 'gallery')
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ]);

        // Búsqueda por término (nombre de producto, variante, SKU o código de barras)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.sku', 'like', "%{$search}%")
                  ->orWhere('product_variants.name', 'like', "%{$search}%")
                  ->orWhere('product_variants.sku', 'like', "%{$search}%")
                  ->orWhere('product_variants.barcode', 'like', "%{$search}%");
            });
        }

        // Filtro por categoría
        if ($request->filled('category')) {
            $categoryId = $request->category;
            $query->whereHas('product.categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        // Filtro por lista compartida de variantes (?items=1,2,3)
        $sharedItemIds = [];
        if ($request->filled('items')) {
            $rawItems = is_array($request->query('items'))
                ? $request->query('items')
                : explode(',', (string) $request->query('items'));

            $sharedItemIds = array_values(array_unique(array_filter(
                array_map('intval', $rawItems),
                fn (int $id): bool => $id > 0
            )));

            $sharedItemIds = array_slice($sharedItemIds, 0, 30);

            if ($sharedItemIds !== []) {
                $query->whereIn('product_variants.id', $sharedItemIds);
            }
        }

        // Filtro por configuración administrativa en la base de datos: Ocultar productos sin imagen
        if (Setting::get('catalog_only_with_images', '0') == '1') {
            $query->where(function ($q) {
                $q->whereHas('media')
                  ->orWhereHas('product.media')
                  ->orWhereHas('product.variants.media');
            });
        }

        // Orden manual arrastrado por el usuario: primero orden de la categoría, luego orden manual del producto
        $products = $query
            ->orderByRaw('COALESCE((
                SELECT categories.sort_order FROM categories 
                INNER JOIN category_product ON category_product.category_id = categories.id 
                WHERE category_product.product_id = products.id 
                ORDER BY category_product.is_primary DESC, categories.sort_order ASC 
                LIMIT 1
            ), 999999) ASC')
            ->orderBy('products.sort_order', 'asc')
            ->orderBy('products.name', 'asc')
            ->orderBy('product_variants.sort_order', 'asc')
            ->orderBy('product_variants.name', 'asc')
            ->paginate(12)
            ->withQueryString();

        // Categorías para el filtro (cacheadas)
        $categories = $this->getActiveCategories();

        // Cargar categoría primaria para cada producto
        foreach ($products as $variant) {
            $product = $variant->product;
            if ($product && ! $product->relationLoaded('primaryCategory')) {
                $primaryCategory = $product->categories?->firstWhere('pivot.is_primary', true)
                    ?? $product->categories?->first();
                $product->setRelation('primaryCategory', $primaryCategory);
            }
        }

        $activeCategory = $request->filled('category')
            ? $categories->firstWhere('id', (int) $request->category)
            : null;
        $isSharedList = $sharedItemIds !== [];

        return view('public.catalog', compact('products', 'categories', 'activeCategory', 'isSharedList'));
    }

    /**
     * Detalle de producto
     */
    public function show(Product $product)
    {
        abort_if(
            $product->status === 'draft' || ! $product->is_quotable,
            404
        );

        $product->load([
            'categories',
            'brands',

            'variants' => function ($query) {
                $query->where('status', 'active')
                    ->with([
                        'media' => function ($mediaQuery) {
                            $mediaQuery->where('collection', 'gallery')
                                ->orderBy('sort_order')
                                ->orderBy('id');
                        },
                    ]);
            },
        ]);

        $primaryCategory = $product->categories
            ->firstWhere('pivot.is_primary', true)
            ?? $product->categories->first();

        $product->setRelation('primaryCategory', $primaryCategory);

        return view('public.product-show', compact('product'));
    }
}