<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MenuFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'カット', 'duration_minutes' => 60, 'price' => 4400, 'is_active' => true];
    }
}
