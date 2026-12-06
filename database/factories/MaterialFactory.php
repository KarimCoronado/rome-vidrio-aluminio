<?php

namespace Database\Factories;

use App\Models\MaterialType;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_type_id' => MaterialType::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'thickness_mm' => fake()->randomElement([3, 4, 5, 6, 8, 10, 12]),
            'color' => fake()->randomElement(['Transparente', 'Bronce', 'Gris', 'Natural', 'Negro']),
            'price' => fake()->randomFloat(2, 80, 900),
            'price_unit' => 'm²',
            'is_active' => true,
        ];
    }
}
