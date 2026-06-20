<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // All-string staging table: every data column is a loose string so the
    // malformed seed loads verbatim for the import pipeline to clean. Only id
    // and the status_id gating FK are typed.
    public function up(): void
    {
        Schema::create('seed_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255)->nullable();
            $table->string('sku', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('category_id', 50)->nullable();
            $table->string('price', 50)->nullable();
            $table->string('stock', 50)->nullable();
            $table->string('weight_kg', 50)->nullable();
            $table->unsignedInteger('status_id')->default(0);

            $table->index('status_id');
            $table->foreign('status_id')
                ->references('id')->on('status')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seed_products');
    }
};
