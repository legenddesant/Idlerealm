<?php

namespace Database\Factories;

use App\Models\ProducerType;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Resource;

/**
 * @extends Factory<ProducerType>
 */
class ProducerTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resource_id' => Resource::factory(),
            'name' => fake()->word(),
            'slug' => fake()->unique()->slug(),
            'price' => 100,
            'production_rate' => 0.5,
        ];
    }
}
