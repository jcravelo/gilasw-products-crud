<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    // upsert keeps this idempotent across re-runs.
    public function run(): void
    {
        DB::table('status')->upsert([
            ['id' => Status::DISABLE, 'description' => 'disable'],
            ['id' => Status::ENABLE, 'description' => 'enable'],
            ['id' => Status::FOR_CHECK, 'description' => 'for check'],
        ], ['id'], ['description']);
    }
}
