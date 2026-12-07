<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_category_cards', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'home_cards_active_sort_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_featured', 'status', 'is_quotable', 'featured_sort_order'], 'products_featured_public_idx');
            $table->index(['sort_order', 'name'], 'products_catalog_sort_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order', 'name'], 'categories_active_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('home_category_cards', function (Blueprint $table) {
            $table->dropIndex('home_cards_active_sort_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_featured_public_idx');
            $table->dropIndex('products_catalog_sort_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_active_sort_idx');
        });
    }
};
