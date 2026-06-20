<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The strict catalog. Non-negative price/stock are enforced by the app
    // (Form Requests + import pipeline), since MariaDB 10.1 ignores CHECK.
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sku', 100)->unique();
            // 191 (not 255) so the index fits MariaDB 10.1's 767-byte utf8mb4 limit.
            $table->string('name', 191);
            $table->text('description')->nullable();

            $table->unsignedBigInteger('category_id');
            $table->unsignedInteger('status_id')->default(0);

            $table->decimal('price', 10, 2);
            $table->integer('stock');
            $table->decimal('weight_kg', 10, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Search-supporting indexes; sku is already unique-indexed.
            $table->index('name');
            $table->index('category_id');
            $table->index('status_id');

            $table->foreign('category_id')
                ->references('id')->on('categories')
                ->onDelete('restrict');

            $table->foreign('status_id')
                ->references('id')->on('status')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
