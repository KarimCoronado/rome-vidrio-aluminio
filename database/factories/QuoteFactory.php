<?php

namespace Database\Factories;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuoteFactory extends Factory
{
    /** Una cotización que el cliente ya borró: queda cancelada y con fecha de borrado. */
    public function cancelada(): static
    {
        return $this->afterCreating(fn (Quote $quote) => $quote->cancelar());
    }

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => 'pendiente',
            'notes' => fake()->sentence(),
        ];
    }
}
