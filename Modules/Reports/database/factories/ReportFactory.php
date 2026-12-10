<?php

namespace Modules\Reports\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Reports\Enums\ReportStatus;
use Modules\Reports\Models\Report;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Report::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'latitude' => fake()->latitude(-7.0, -6.8),
            'longitude' => fake()->longitude(107.5, 107.7),
            'address' => fake()->address(),
            'photo_path' => null,
            'description' => fake()->sentence(),
            'status' => ReportStatus::Pending,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    /**
     * Indicate that the report has been verified by an admin.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Verified,
            'verified_by' => User::factory()->admin(),
            'verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the report has been rejected by an admin.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Rejected,
            'verified_by' => User::factory()->admin(),
            'verified_at' => now(),
        ]);
    }
}
