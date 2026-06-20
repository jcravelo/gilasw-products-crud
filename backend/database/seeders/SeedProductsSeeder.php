<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SeedProductsSeeder extends Seeder
{
    // Loads the malformed staging rows from the curated data file. Idempotent:
    // staging is cleared first. Requires StatusSeeder (status_id FK).
    public function run(): void
    {
        $sql = file_get_contents(database_path('sql/seed_products.sql'));

        if ($sql === false) {
            throw new \RuntimeException('Unable to read database/sql/seed_products.sql');
        }

        DB::table('seed_products')->delete();
        DB::unprepared($sql);
    }
}
