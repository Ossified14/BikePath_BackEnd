<?php

namespace Modules\Routes\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Routes\Enums\RouteDifficulty;
use Modules\Routes\Models\Route;

/**
 * @extends Factory<Route>
 */
class RouteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Route::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startLat = fake()->latitude(-7.0, -6.8);
        $startLng = fake()->longitude(107.5, 107.7);

        return [
            'name' => fake()->streetName().' Loop',
            'description' => fake()->sentence(),
            'distance' => fake()->randomFloat(2, 1.5, 50.0),
            'difficulty' => fake()->randomElement(RouteDifficulty::cases()),
            'path' => [
                ['lat' => $startLat, 'lng' => $startLng],
                ['lat' => $startLat + 0.01, 'lng' => $startLng + 0.01],
            ],
            'is_published' => false,
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the route is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
        ]);
    }
}
