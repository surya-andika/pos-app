<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->name(),
            'phone'       => fake()->unique()->numerify('08##########'),
            'address'     => fake()->address(),
            'total_debt'  => 0,
            'total_spent' => 0,
        ];
    }
}
