<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ClassGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Grade ' . $this->faker->unique()->numberBetween(1, 12),
            'description' => $this->faker->sentence(),
            'status' => 'active',
        ];
    }
}