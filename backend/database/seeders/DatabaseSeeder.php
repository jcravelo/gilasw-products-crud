<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Reference data + staging rows. The products catalog is filled by the import pipeline.
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            StatusSeeder::class,
            CategorySeeder::class,
            SeedProductsSeeder::class,
        ]);
    }
}
