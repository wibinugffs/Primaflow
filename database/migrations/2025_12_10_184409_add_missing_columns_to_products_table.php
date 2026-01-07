<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            if (!Schema::hasColumn('products', 'image')) {
                $table->string('image')->nullable();
            }

            if (!Schema::hasColumn('products', 'brand_id')) {
                $table->unsignedBigInteger('brand_id')->nullable();
            }

            if (!Schema::hasColumn('products', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable();
            }

            if (!Schema::hasColumn('products', 'sub_category_id')) {
                $table->unsignedBigInteger('sub_category_id')->nullable();
            }

            if (!Schema::hasColumn('products', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }

            if (!Schema::hasColumn('products', 'in_stock')) {
                $table->boolean('in_stock')->default(true);
            }

            if (!Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->nullable();
            }

            if (!Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode')->nullable();
            }

            if (!Schema::hasColumn('products', 'description')) {
                $table->text('description')->nullable();
            }

            if (!Schema::hasColumn('products', 'base_price')) {
                $table->decimal('base_price', 10, 2)->nullable();
            }
        });
    }
};
