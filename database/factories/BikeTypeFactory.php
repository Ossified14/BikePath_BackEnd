<?php

namespace Database\Factories;

use App\Models\BikeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BikeType>
 */
class BikeTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Road Bike',
                'MTB',
                'BMX',
                'Gravel Bike',
                'Folding Bike',
                'Hybrid Bike',
                'Fixie',
                'E-Bike',
            ]),
        ];
    }
}
