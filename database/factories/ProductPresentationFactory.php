<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductPresentation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPresentation>
 */
class ProductPresentationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->unique()->word(),
            'sku' => null,
            'price' => '1200.00',
            'stock' => 0,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
