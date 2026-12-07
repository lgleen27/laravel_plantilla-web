<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\HomeCategoryCardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Public\CatalogController;

// Rutas públicas del catálogo
Route::get('/', [CatalogController::class, 'index'])->name('public.home');
Route::get('/catalogo', [CatalogController::class, 'catalog'])->name('public.catalog');
Route::get('/catalogo/{product:slug}', [CatalogController::class, 'show'])->name('public.product.show');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});  

Route::middleware(['auth', 'role:super-admin|admin|editor|viewer'])
    ->prefix('admin')
    ->as('admin.')
    ->group(function () {
        Route::get('/', function () {
            $stats = [
                'total_products' => \App\Models\Product::count(),
                'active_products' => \App\Models\Product::where('status', 'active')->count(),
                'total_categories' => \App\Models\Category::count(),
            ];
            $recentProducts = \App\Models\Product::latest()->take(5)->get();
            
            return view('admin.dashboard', compact('stats', 'recentProducts'));
        })->name('dashboard');
        Route::resource('users', UserController::class)
            ->except(['show'])
            ->middleware('role:super-admin');
        Route::get('categories', [CategoryController::class, 'index'])
            ->middleware('permission:categories.view')
            ->name('categories.index');

        Route::get('categories/create', [CategoryController::class, 'create'])
            ->middleware('permission:categories.create')
            ->name('categories.create');

        Route::post('categories', [CategoryController::class, 'store'])
            ->middleware('permission:categories.create')
            ->name('categories.store');

        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])
            ->middleware('permission:categories.update')
            ->name('categories.edit');

        Route::put('categories/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:categories.update')
            ->name('categories.update');

        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:categories.delete')
            ->name('categories.destroy');

        Route::post('categories/reorder', [CategoryController::class, 'updateOrder'])
            ->name('categories.reorder');



        Route::get('products', [ProductController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('products.index');

        Route::post('products/reorder', [ProductController::class, 'updateOrder'])->name('products.reorder');

        Route::get('products/featured/order', [\App\Http\Controllers\Admin\FeaturedProductController::class, 'index'])
            ->name('products.featured.index');
            
        Route::post('products/featured/order', [\App\Http\Controllers\Admin\FeaturedProductController::class, 'update'])
            ->name('products.featured.update');

        Route::get('products/create', [ProductController::class, 'create'])
            ->middleware('permission:products.create')
            ->name('products.create');

        Route::get('products/export-missing-images', [ProductController::class, 'exportMissingImages'])
            ->middleware('permission:products.view')
            ->name('products.export-missing-images');

        // Papelera de Productos
        Route::get('products/trash', [ProductController::class, 'trash'])
            ->middleware('permission:products.view')
            ->name('products.trash');

        Route::delete('products/trash/empty', [ProductController::class, 'emptyTrash'])
            ->middleware('permission:products.delete')
            ->name('products.trash.empty');

        Route::post('products/{id}/restore', [ProductController::class, 'restore'])
            ->middleware('permission:products.delete')
            ->name('products.restore');

        Route::delete('products/{id}/force-delete', [ProductController::class, 'forceDelete'])
            ->middleware('permission:products.delete')
            ->name('products.force-delete');

        Route::post('products', [ProductController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('products.store');

        Route::get('products/{product}/edit', [ProductController::class, 'edit'])
            ->middleware('permission:products.update')
            ->name('products.edit');

        Route::put('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('products.update');

        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('products.destroy');
            
        // Tarjetas de inicio (Bento Grid)
        Route::get('home-cards', [HomeCategoryCardController::class, 'index'])
            ->name('home-cards.index');

        Route::middleware('role:super-admin|admin|editor')->group(function () {
            Route::get('home-cards/create', [HomeCategoryCardController::class, 'create'])
                ->name('home-cards.create');

            Route::post('home-cards', [HomeCategoryCardController::class, 'store'])
                ->name('home-cards.store');

            Route::post('home-cards/reorder', [HomeCategoryCardController::class, 'updateOrder'])
                ->name('home-cards.reorder');

            Route::get('home-cards/{homeCard}/edit', [HomeCategoryCardController::class, 'edit'])
                ->name('home-cards.edit');

            Route::put('home-cards/{homeCard}', [HomeCategoryCardController::class, 'update'])
                ->name('home-cards.update');

            Route::patch('home-cards/{homeCard}/toggle', [HomeCategoryCardController::class, 'toggleStatus'])
                ->name('home-cards.toggle');

            Route::delete('home-cards/{homeCard}', [HomeCategoryCardController::class, 'destroy'])
                ->name('home-cards.destroy');
        });

        // Configuración del sitio
        Route::get('settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])
            ->name('settings.index')
            ->middleware('role:super-admin');
            
        Route::post('settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])
            ->name('settings.update')
            ->middleware('role:super-admin');
    });
    

require __DIR__.'/auth.php';
