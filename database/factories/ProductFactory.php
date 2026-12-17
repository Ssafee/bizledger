<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->words(3, true), 'unit' => 'pcs', 'default_selling_price' => '100.00'];
    }
}
