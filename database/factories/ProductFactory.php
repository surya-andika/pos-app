<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'sku'         => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'name'        => fake()->words(2, true),
            'description' => fake()->sentence(),
            'category'    => fake()->randomElement(['Makanan', 'Minuman', 'Pakaian']),
            'price'       => fake()->numberBetween(5000, 100000),
            'cost_price'  => fake()->numberBetween(3000, 80000),
            'unit'        => 'pcs',
            'unit_type'   => 'integer',
            'stock'       => 100,
            'min_stock'   => 5,
            'is_active'   => true,
        ];
    }
}
