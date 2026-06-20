<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    // 18 categories in canonical id order so staging category_id values resolve.
    private const CATEGORIES = [
        1 => 'Electronics',
        2 => 'Home & Office',
        3 => 'Sports',
        4 => 'Accessories',
        5 => 'Beauty',
        6 => 'Outdoors',
        7 => 'Kitchen',
        8 => 'Food & Beverage',
        9 => 'Footwear',
        10 => 'Stationery',
        11 => 'Games',
        12 => 'Books',
        13 => 'Clothing',
        14 => 'Gifts',
        15 => 'Health',
        16 => 'Pets',
        17 => 'Tools',
        18 => 'Misc',
    ];

    public function run(): void
    {
        $rows = [];
        foreach (self::CATEGORIES as $id => $name) {
            $rows[] = ['id' => $id, 'name' => $name];
        }

        DB::table('categories')->upsert($rows, ['id'], ['name']);
    }
}
