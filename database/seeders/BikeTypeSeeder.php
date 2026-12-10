<?php

namespace Database\Seeders;

use App\Models\BikeType;
use Illuminate\Database\Seeder;

class BikeTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            'Road Bike',
            'MTB',
            'BMX',
            'Gravel Bike',
            'Folding Bike',
            'Hybrid Bike',
        ];

        foreach ($types as $name) {
            BikeType::query()->firstOrCreate(['name' => $name]);
        }
    }
}
