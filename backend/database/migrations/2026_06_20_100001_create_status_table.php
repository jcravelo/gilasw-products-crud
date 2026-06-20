<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fixed-domain reference table (0=disable, 1=enable, 2=for check); id is not
    // auto-increment since the values are meaningful and assigned by the seeder.
    public function up(): void
    {
        Schema::create('status', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('description', 50);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status');
    }
};
