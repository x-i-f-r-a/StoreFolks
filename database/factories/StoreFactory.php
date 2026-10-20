<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => User::factory(),
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'status' => 'active',
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'onboarded_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['onboarded_at' => null]);
    }
}
