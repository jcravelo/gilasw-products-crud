<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'sku' => strtoupper($this->faker->unique()->bothify('??-####')),
            'name' => ucfirst($this->faker->words(2, true)),
            'description' => $this->faker->sentence(),
            'category_id' => Category::query()->inRandomOrder()->value('id') ?? Category::factory(),
            'status_id' => Status::ENABLE,
            'price' => $this->faker->randomFloat(2, 1, 500),
            'stock' => $this->faker->numberBetween(1, 500),
            'weight_kg' => $this->faker->randomFloat(2, 0, 50),
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['status_id' => Status::DISABLE]);
    }

    public function forCheck(): static
    {
        return $this->state(fn () => ['status_id' => Status::FOR_CHECK]);
    }
}
