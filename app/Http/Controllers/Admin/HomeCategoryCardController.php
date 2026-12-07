<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HomeCategoryCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomeCategoryCardController extends Controller
{
    public function index(): View
    {
        HomeCategoryCard::recompactSortOrders();

        $cards = HomeCategoryCard::with('category')
            ->ordered()
            ->get();

        return view('admin.home-cards.index', compact('cards'));
    }

    public function create(): View
    {
        $categories = $this->activeCategories();
        $colorOptions = HomeCategoryCard::COLOR_OPTIONS;

        return view('admin.home-cards.create', compact('categories', 'colorOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCard($request);

        $imagePath = null;
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $imagePath = $request->file('image')->store('categories', 'public');
        }

        HomeCategoryCard::create([
            'tag' => $validated['tag'] ?? null,
            'title' => $validated['title'],
            'color' => $validated['color'],
            'custom_color' => $validated['color'] === 'custom' ? ($validated['custom_color'] ?? null) : null,
            'category_id' => $validated['category_id'] ?? null,
            'custom_url' => $validated['custom_url'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => ((int) HomeCategoryCard::max('sort_order')) + 1,
        ]);

        return redirect()
            ->route('admin.home-cards.index')
            ->with('success', 'Tarjeta de inicio creada correctamente.');
    }

    public function edit(HomeCategoryCard $homeCard): View
    {
        $categories = $this->activeCategories();
        $colorOptions = HomeCategoryCard::COLOR_OPTIONS;

        return view('admin.home-cards.edit', compact('homeCard', 'categories', 'colorOptions'));
    }

    public function update(Request $request, HomeCategoryCard $homeCard): RedirectResponse
    {
        $validated = $this->validateCard($request);

        $imagePath = $homeCard->image_path;

        if ($request->boolean('remove_image')) {
            $this->deleteStoredImage($imagePath);
            $imagePath = null;
        } elseif ($request->hasFile('image') && $request->file('image')->isValid()) {
            $this->deleteStoredImage($imagePath);
            $imagePath = $request->file('image')->store('categories', 'public');
        }

        $homeCard->update([
            'tag' => $validated['tag'] ?? null,
            'title' => $validated['title'],
            'color' => $validated['color'],
            'custom_color' => $validated['color'] === 'custom' ? ($validated['custom_color'] ?? null) : null,
            'category_id' => $validated['category_id'] ?? null,
            'custom_url' => $validated['custom_url'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.home-cards.index')
            ->with('success', 'Tarjeta de inicio actualizada correctamente.');
    }

    public function toggleStatus(HomeCategoryCard $homeCard): RedirectResponse
    {
        $homeCard->update(['is_active' => ! $homeCard->is_active]);

        $statusLabel = $homeCard->is_active ? 'activada' : 'desactivada';

        return redirect()
            ->route('admin.home-cards.index')
            ->with('success', "Tarjeta \"{$homeCard->title}\" {$statusLabel} correctamente.");
    }

    public function destroy(HomeCategoryCard $homeCard): RedirectResponse
    {
        $this->deleteStoredImage($homeCard->image_path);
        $homeCard->delete();

        return redirect()
            ->route('admin.home-cards.index')
            ->with('success', 'Tarjeta de inicio eliminada correctamente.');
    }

    public function updateOrder(Request $request): JsonResponse
    {
        $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'exists:home_category_cards,id'],
            'order.*.position' => ['required', 'integer', 'min:1'],
        ]);

        foreach ($request->order as $item) {
            HomeCategoryCard::where('id', $item['id'])
                ->update(['sort_order' => $item['position']]);
        }

        HomeCategoryCard::clearPublicCache();

        return response()->json(['success' => true]);
    }

    protected function validateCard(Request $request): array
    {
        $allowedColors = implode(',', array_keys(HomeCategoryCard::COLOR_OPTIONS));

        return $request->validate([
            'tag' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', "in:{$allowedColors}"],
            'custom_color' => [
                'nullable',
                'required_if:color,custom',
                'string',
                'max:255',
                'regex:/^[#a-zA-Z0-9\s(),.%-]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && preg_match('/url\s*\(|expression\s*\(/i', $value)) {
                        $fail('El color personalizado contiene una expresión no permitida.');
                    }
                },
            ],
            'category_id' => ['nullable', 'exists:categories,id'],
            'custom_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }
                    $trimmed = trim((string) $value);
                    if (! str_starts_with($trimmed, '/') && ! preg_match('#^https?://#i', $trimmed)) {
                        $fail('La URL personalizada debe iniciar con / o con https://.');
                    }
                },
            ],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    protected function activeCategories()
    {
        return Category::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'name']);
    }

    protected function deleteStoredImage(?string $path): void
    {
        if (blank($path) || in_array($path, HomeCategoryCard::LEGACY_DEFAULT_IMAGES, true)) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
