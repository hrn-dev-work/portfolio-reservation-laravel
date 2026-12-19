<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => '架空 '.fake()->unique()->numerify('客###'),
            'kana' => null,
            'email' => fake()->unique()->userName().'@example.com',
            'phone' => '090-0000-'.fake()->numerify('####'),
            'note' => null,
        ];
    }
}
