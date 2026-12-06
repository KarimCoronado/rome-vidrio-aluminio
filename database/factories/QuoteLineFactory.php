<?php

namespace Database\Factories;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuoteLineFactory extends Factory
{
    /** Por defecto, una línea de un producto con asesor: sin material y sin precio. */
    public function definition(): array
    {
        return [
            'quote_id' => Quote::factory(),
            'material_id' => null,
            'category' => 'mosquiteros',
            'quantity' => 1,
            'notes' => fake()->sentence(),
            'calculation_method' => 'manual',
        ];
    }
}
