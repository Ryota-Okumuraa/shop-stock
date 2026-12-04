<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->word(),
            'price' => fake()->numberBetween(100, 1000),
            'stock' => fake()->numberBetween(0, 500),
            'alert_threshold' => fake()->numberBetween(5, 15),
        ];
    }
}
