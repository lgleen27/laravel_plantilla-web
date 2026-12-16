<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(\Illuminate\Http\Request $request): \Illuminate\View\View
    {
        $search = $request->search;
        $onlyWithImages = $request->boolean('with_images');

        $imageFilter = function ($query) {
            $query->where(function ($sub) {
                $sub->whereHas('variants.media')
                    ->orWhereHas('media');
            });
        };

        // 1. Productos Destacados (La nueva "Categoría")
        $featuredProducts = \App\Models\Product::where('is_featured', true)
            ->with('variants')
            ->when($search, fn($q) => $q->search($search))
            ->when($onlyWithImages, $imageFilter)
            ->orderBy('featured_sort_order')
            ->get();

        // 2. Categorías Normales (Solo categorías con productos que coincidan al buscar por nombre, SKU o variantes y filtro de fotos)
        $categories = \App\Models\Category::when($search || $onlyWithImages, function ($query) use ($search, $onlyWithImages, $imageFilter) {
                $query->whereHas('products', function ($q) use ($search, $onlyWithImages, $imageFilter) {
                    if ($search) {
                        $q->search($search);
                    }
                    if ($onlyWithImages) {
                        $imageFilter($q);
                    }
                });
            })
            ->with(['products' => function ($query) use ($search, $onlyWithImages, $imageFilter) {
                if ($search) {
                    $query->search($search);
                }
                if ($onlyWithImages) {
                    $imageFilter($query);
                }
                $query->orderBy('sort_order');
            }, 'products.variants'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        // 3. Sin categoría
        $uncategorized = \App\Models\Product::doesntHave('categories')
            ->with('variants')
            ->when($search, fn($q) => $q->search($search))
            ->when($onlyWithImages, $imageFilter)
            ->orderBy('sort_order')
            ->get();

        // 4. Contador de papelera
        $trashedCount = \App\Models\Product::onlyTrashed()->count();

        return view('admin.products.index', compact('categories', 'uncategorized', 'featuredProducts', 'trashedCount'));
    }

    /**
     * Exporta en formato TXT o JSON los productos y variantes que no tienen imágenes.
     */
    public function exportMissingImages(\Illuminate\Http\Request $request, \App\Services\ProductImageAuditService $auditService)
    {
        $format = strtolower((string) $request->query('format', 'txt'));
        $includeDrafts = $request->boolean('drafts');
        $report = $auditService->getAuditReport($includeDrafts);
        $timestamp = now()->format('Y-m-d_H-i');

        if ($format === 'json') {
            $content = $auditService->formatAsJson($report);
            $filename = "productos_sin_imagen_{$timestamp}.json";

            return response($content, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $content = $auditService->formatAsTxt($report);
        $filename = "productos_sin_imagen_{$timestamp}.txt";

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function updateOrder(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|exists:products,id',
            'order.*.position' => 'required|integer',
            'type' => 'nullable|string' // Saber si estamos ordenando destacados o normales
        ]);

        // Si es destacado, guardamos en featured_sort_order
        $field = $request->type === 'featured' ? 'featured_sort_order' : 'sort_order';

        foreach ($request->order as $item) {
            \App\Models\Product::where('id', $item['id'])->update([$field => $item['position']]);
        }

        Product::clearPublicCache();

        return response()->json(['success' => true]);
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        // VALIDACIÓN DE VARIANTES NUEVAS
        $nombresUsados = [];
        $hasAnyImage = false;
        if (!empty($validated['variants'])) {
            foreach ($validated['variants'] as $v) {
                $name = trim($v['name'] ?? '');
                if (empty($name)) $name = 'Única';

                if (in_array(strtolower($name), $nombresUsados)) {
                    return back()->withInput()->with('error', "No puedes duplicar el nombre de variante: '$name'");
                }
                $nombresUsados[] = strtolower($name);

                if (!empty($v['images'])) {
                    $hasAnyImage = true;
                }
            }
        }

        if (!$hasAnyImage) {
            return back()->withInput()->with('error', "Debes subir al menos una fotografía para el producto (en la primera variante).");
        }

        $product = null;

        try {
            $product = DB::transaction(function () use ($validated, $request, &$storedPaths) {
                $newProduct = Product::create([
                    'name' => $validated['name'],
                    'sku' => $validated['sku'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'],
                    'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : null,
                    'is_featured' => (bool) ($validated['is_featured'] ?? false),
                    'is_quotable' => true,
                    'track_stock' => false,
                    'allow_backorder' => true,
                    'created_by' => $request->user()->id,
                    'updated_by' => $request->user()->id,
                ]);

                $newProduct->categories()->sync([
                    $validated['category_id'] => ['is_primary' => true, 'sort_order' => 1]
                ]);

                if (!empty($validated['variants'])) {
                    foreach ($validated['variants'] as $index => $variantData) {
                        $variantName = trim($variantData['name'] ?? '');
                        if (empty($variantName)) $variantName = 'Única';

                        $variant = $newProduct->variants()->create([
                            'name' => $variantName,
                            'sku' => $variantData['sku'] ?? null,
                            'status' => 'active',
                            'sort_order' => $index + 1,
                            'created_by' => $request->user()->id,
                            'updated_by' => $request->user()->id,
                        ]);

                        if (!empty($variantData['images'])) {
                            foreach ($variantData['images'] as $imageIndex => $image) {
                                $path = $image->store('products/' . $newProduct->id . '/variants/' . $variant->id, 'public');
                                $storedPaths[] = $path;

                                $variant->media()->create([
                                    'collection' => 'gallery', 'disk' => 'public', 'path' => $path,
                                    'file_name' => $image->getClientOriginalName(), 'mime_type' => $image->getMimeType(),
                                    'size' => $image->getSize(), 'alt_text' => $newProduct->name . ' - ' . $variantName,
                                    'is_primary' => $imageIndex === 0, 'sort_order' => $imageIndex + 1,
                                    'created_by' => $request->user()->id,
                                ]);
                            }
                        }
                    }
                }

                return $newProduct;
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            report($exception);
            return back()->withInput()->with('error', 'Ocurrió un error al guardar el producto.');
        }

        Product::clearPublicCache();

        $originCategory = $request->input('origin_category');
        $returnSearch = $request->input('return_search');

        // Determinar categoría destino
        $targetCategory = $originCategory;
        if (!$targetCategory || !in_array($targetCategory, ['featured', 'uncat'])) {
            $targetCategory = $validated['category_id'] ?? $originCategory ?? $product?->categories()->first()?->id;
        }

        $redirectParams = [];
        if ($targetCategory) {
            $redirectParams['category'] = $targetCategory;
        }
        if ($returnSearch) {
            $redirectParams['search'] = $returnSearch;
        }

        $redirectUrl = route('admin.products.index', $redirectParams);
        if ($product) {
            if ($targetCategory === 'featured') {
                $redirectUrl .= '#featured-product-' . $product->id;
            } elseif ($targetCategory === 'uncat') {
                $redirectUrl .= '#uncat-product-' . $product->id;
            } else {
                $redirectUrl .= '#product-' . $product->id;
            }
        }

        return redirect($redirectUrl)->with('success', 'Producto guardado correctamente.');
    }

    public function edit(Product $product): View
    {
        $product->load('categories', 'variants.media');
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        // VALIDACIÓN EN EDICIÓN
        $nombresUsados = [];
        $deleteMedia = $validated['delete_media'] ?? [];
        $deleteVariants = $validated['delete_variants'] ?? [];
        $totalPhotosCount = 0;

        // 1. Revisar variantes existentes
        if (!empty($validated['existing_variants'])) {
            foreach ($validated['existing_variants'] as $id => $v) {
                if (in_array($id, $deleteVariants)) continue;

                $name = trim($v['name'] ?? '');
                if (empty($name)) $name = 'Única';

                if (in_array(strtolower($name), $nombresUsados)) {
                    return back()->withInput()->with('error', "No puedes duplicar el nombre de variante: '$name'");
                }
                $nombresUsados[] = strtolower($name);

                // Contar fotos restantes en esta variante
                $variantModel = $product->variants()->find($id);
                if ($variantModel) {
                    $currentMediaIds = $variantModel->media->pluck('id')->toArray();
                    $remainingMedia = array_diff($currentMediaIds, $deleteMedia);
                    $totalPhotosCount += count($remainingMedia);
                }
                if (!empty($v['new_images'])) {
                    $totalPhotosCount += count($v['new_images']);
                }
            }
        }

        // 2. Revisar variantes nuevas
        if (!empty($validated['variants'])) {
            foreach ($validated['variants'] as $v) {
                $name = trim($v['name'] ?? '');
                if (empty($name)) $name = 'Única';

                if (in_array(strtolower($name), $nombresUsados)) {
                    return back()->withInput()->with('error', "No puedes duplicar el nombre de variante: '$name'");
                }
                $nombresUsados[] = strtolower($name);

                if (!empty($v['images'])) {
                    $totalPhotosCount += count($v['images']);
                }
            }
        }

        if ($totalPhotosCount === 0) {
            return back()->withInput()->with('error', "El producto no puede quedarse sin fotografías. Sube al menos una fotografía.");
        }

        try {
            DB::transaction(function () use ($product, $validated, $request, &$storedPaths, $deleteMedia, $deleteVariants) {
                $product->update([
                    'name' => $validated['name'],
                    'sku' => $validated['sku'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'],
                    'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : $product->sort_order,
                    'is_featured' => (bool) ($validated['is_featured'] ?? false),
                    'updated_by' => $request->user()->id,
                ]);

                $product->categories()->sync([$validated['category_id'] => ['is_primary' => true, 'sort_order' => 1]]);

                if (!empty($deleteMedia)) {
                    $variantIds = $product->variants()->pluck('id');
                    $mediaToDelete = \App\Models\Media::whereIn('id', $deleteMedia)
                        ->where(function ($query) use ($product, $variantIds) {
                            $query->where(function ($sub) use ($variantIds) {
                                $sub->where('mediable_type', \App\Models\ProductVariant::class)
                                    ->whereIn('mediable_id', $variantIds);
                            })->orWhere(function ($sub) use ($product) {
                                $sub->where('mediable_type', Product::class)
                                    ->where('mediable_id', $product->id);
                            });
                        })
                        ->get();

                    foreach ($mediaToDelete as $media) {
                        Storage::disk($media->disk)->delete($media->path);
                        $media->delete();
                    }
                }

                if (!empty($deleteVariants)) {
                    $variantsToDelete = $product->variants()->whereIn('id', $deleteVariants)->get();
                    foreach ($variantsToDelete as $variant) {
                        foreach ($variant->media as $media) {
                            Storage::disk($media->disk)->delete($media->path);
                            $media->delete();
                        }
                        $variant->delete();
                    }
                    // Asegurar eliminación física definitiva en la base de datos dentro del mismo producto
                    DB::table('product_variants')
                        ->where('product_id', $product->id)
                        ->whereIn('id', $deleteVariants)
                        ->delete();
                }

                if (!empty($validated['existing_variants'])) {
                    foreach ($validated['existing_variants'] as $variantId => $data) {
                        $variant = $product->variants()->find($variantId);
                        if ($variant && !in_array($variantId, $deleteVariants)) {
                            $variantName = trim($data['name'] ?? '');
                            if (empty($variantName)) $variantName = 'Única';
                            
                            $variant->update(['name' => $variantName, 'sku' => $data['sku'] ?? null]);

                            if (!empty($data['new_images'])) {
                                $nextOrder = $variant->media()->max('sort_order') + 1;
                                foreach ($data['new_images'] as $image) {
                                    $path = $image->store('products/' . $product->id . '/variants/' . $variant->id, 'public');
                                    $storedPaths[] = $path;

                                    $variant->media()->create([
                                        'collection' => 'gallery', 'disk' => 'public', 'path' => $path,
                                        'file_name' => $image->getClientOriginalName(), 'mime_type' => $image->getMimeType(),
                                        'size' => $image->getSize(), 'alt_text' => $product->name . ' - ' . $variantName,
                                        'is_primary' => false, 'sort_order' => $nextOrder++,
                                        'created_by' => $request->user()->id,
                                    ]);
                                }
                            }
                        }
                    }
                }

                if (!empty($validated['variants'])) {
                    $nextOrder = $product->variants()->max('sort_order') + 1;
                    foreach ($validated['variants'] as $variantData) {
                        $variantName = trim($variantData['name'] ?? '');
                        if (empty($variantName)) $variantName = 'Única';

                        $variant = $product->variants()->create([
                            'name' => $variantName,
                            'sku' => $variantData['sku'] ?? null,
                            'status' => 'active',
                            'sort_order' => $nextOrder++,
                            'created_by' => $request->user()->id,
                            'updated_by' => $request->user()->id,
                        ]);

                        if (!empty($variantData['images'])) {
                            foreach ($variantData['images'] as $imageIndex => $image) {
                                $path = $image->store('products/' . $product->id . '/variants/' . $variant->id, 'public');
                                $storedPaths[] = $path;

                                $variant->media()->create([
                                    'collection' => 'gallery', 'disk' => 'public', 'path' => $path,
                                    'file_name' => $image->getClientOriginalName(), 'mime_type' => $image->getMimeType(),
                                    'size' => $image->getSize(), 'alt_text' => $product->name . ' - ' . $variantName,
                                    'is_primary' => $imageIndex === 0, 'sort_order' => $imageIndex + 1,
                                    'created_by' => $request->user()->id,
                                ]);
                            }
                        }
                    }
                }
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            report($exception);
            return back()->withInput()->with('error', 'Ocurrió un error al actualizar el producto.');
        }

        Product::clearPublicCache();

        $originCategory = $request->input('origin_category');
        $returnSearch = $request->input('return_search');

        // Determinar categoría destino
        $targetCategory = $originCategory;
        if (!$targetCategory || !in_array($targetCategory, ['featured', 'uncat'])) {
            $targetCategory = $validated['category_id'] ?? $originCategory ?? $product->categories()->first()?->id;
        }

        $redirectParams = [];
        if ($targetCategory) {
            $redirectParams['category'] = $targetCategory;
        }
        if ($returnSearch) {
            $redirectParams['search'] = $returnSearch;
        }

        $redirectUrl = route('admin.products.index', $redirectParams);
        if ($targetCategory === 'featured') {
            $redirectUrl .= '#featured-product-' . $product->id;
        } elseif ($targetCategory === 'uncat') {
            $redirectUrl .= '#uncat-product-' . $product->id;
        } else {
            $redirectUrl .= '#product-' . $product->id;
        }

        return redirect($redirectUrl)->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $originCategory = request('origin_category');
        $returnSearch = request('search');

        // Al enviar el producto a la papelera, se marca el producto (soft delete).
        // Las variantes se conservan asociadas para poder restaurarlo si se desea.
        $product->delete();

        $redirectParams = [];
        if ($originCategory) {
            $redirectParams['category'] = $originCategory;
        }
        if ($returnSearch) {
            $redirectParams['search'] = $returnSearch;
        }

        $redirectUrl = route('admin.products.index', $redirectParams);
        if ($originCategory) {
            $redirectUrl .= '#category-' . $originCategory;
        }

        return redirect($redirectUrl)->with('success', 'Producto enviado a la papelera de reciclaje.');
    }

    public function trash(\Illuminate\Http\Request $request): \Illuminate\View\View
    {
        $search = $request->search;

        $trashedProducts = Product::onlyTrashed()
            ->with(['categories', 'variants.media'])
            ->when($search, fn($q) => $q->search($search))
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.trash', compact('trashedProducts'));
    }

    public function restore($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return back()->with('success', "El producto '{$product->name}' fue restaurado con éxito.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $name = $product->name;

        // 1. Eliminar archivos de fotos físicos en storage
        Storage::disk('public')->deleteDirectory('products/' . $product->id);

        // 2. Eliminar relaciones y registros de la BD definitivamente
        DB::transaction(function () use ($product) {
            foreach ($product->variants as $variant) {
                $variant->media()->delete();
                $variant->delete();
            }

            $product->media()->delete();
            $product->categories()->detach();
            $product->brands()->detach();
            $product->forceDelete();
        });

        Product::clearPublicCache();

        return back()->with('success', "El producto '{$name}' y sus fotografías fueron eliminados definitivamente.");
    }

    public function emptyTrash(): RedirectResponse
    {
        $trashed = Product::onlyTrashed()->get();
        $total = $trashed->count();

        if ($total === 0) {
            return back()->with('error', 'La papelera ya está vacía.');
        }

        foreach ($trashed as $product) {
            Storage::disk('public')->deleteDirectory('products/' . $product->id);

            DB::transaction(function () use ($product) {
                foreach ($product->variants as $variant) {
                    $variant->media()->delete();
                    $variant->delete();
                }
                $product->media()->delete();
                $product->categories()->detach();
                $product->brands()->detach();
                $product->forceDelete();
            });
        }

        Product::clearPublicCache();

        return back()->with('success', "Se eliminaron {$total} productos definitivamente de la base de datos.");
    }
}