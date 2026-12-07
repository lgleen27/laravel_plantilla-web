<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('home_category_cards', function (Blueprint $table) {
            $table->id();
            $table->string('tag')->nullable();
            $table->string('title');
            $table->string('color', 50)->default('sky');
            $table->string('custom_color')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('custom_url', 500)->nullable();
            $table->string('image_path', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $this->migrateExistingBentoCards();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_category_cards');
    }

    /**
     * Migra las 4 tarjetas heredadas de settings/categorías si ya existen datos en el sitio.
     */
    protected function migrateExistingBentoCards(): void
    {
        $hasSettings = Schema::hasTable('settings');
        $hasCategories = Schema::hasTable('categories');

        $settings = $hasSettings
            ? DB::table('settings')->where('key', 'like', 'bento_box_%')->pluck('value', 'key')
            : collect();

        $activeCategories = $hasCategories
            ? DB::table('categories')
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('name', 'asc')
                ->get(['id', 'name'])
            : collect();

        if ($settings->isEmpty() && $activeCategories->isEmpty()) {
            return;
        }

        $defaults = [
            1 => ['tag' => 'Nuevas Marcas / Ofertas', 'title' => 'Congeladores Comerciales', 'color' => 'sky', 'fallback_img' => 'categories/destacada.png', 'cat_index' => 0],
            2 => ['tag' => 'Línea Comercial', 'title' => 'Neveras y Paleteras', 'color' => 'emerald', 'fallback_img' => 'categories/secundaria-1.png', 'cat_index' => 1],
            3 => ['tag' => 'Confort y Hogar', 'title' => 'Muebles para el Hogar', 'color' => 'orange', 'fallback_img' => 'categories/secundaria-2.png', 'cat_index' => 2],
            4 => ['tag' => 'Alta Conservación', 'title' => 'Vitrinas y Conservadores', 'color' => 'purple', 'fallback_img' => 'categories/secundaria-3.png', 'cat_index' => 3],
        ];

        $now = now();

        foreach ($defaults as $i => $def) {
            $selectedCatId = $settings->get("bento_box_{$i}_category_id");
            $catModel = null;

            if (filled($selectedCatId) && $hasCategories) {
                $catModel = DB::table('categories')->where('id', (int) $selectedCatId)->first(['id', 'name']);
            }

            if (! $catModel) {
                $catModel = $activeCategories->get($def['cat_index']);
            }

            $title = $settings->get("bento_box_{$i}_title");
            if (blank($title)) {
                $title = $catModel->name ?? $def['title'];
            }

            $tag = $settings->has("bento_box_{$i}_tag")
                ? $settings->get("bento_box_{$i}_tag")
                : $def['tag'];

            $color = $settings->get("bento_box_{$i}_color") ?: $def['color'];
            $customColor = $settings->get("bento_box_{$i}_custom_color") ?: null;
            $customUrl = $settings->get("bento_box_{$i}_url") ?: null;

            $imagePath = $settings->get("bento_box_{$i}_image");
            if (blank($imagePath) && Storage::disk('public')->exists($def['fallback_img'])) {
                $imagePath = $def['fallback_img'];
            }

            DB::table('home_category_cards')->insert([
                'tag' => filled($tag) ? $tag : null,
                'title' => $title,
                'color' => $color,
                'custom_color' => $customColor,
                'category_id' => $catModel->id ?? null,
                'custom_url' => $customUrl,
                'image_path' => filled($imagePath) ? $imagePath : null,
                'is_active' => true,
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
