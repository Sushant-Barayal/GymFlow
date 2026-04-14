<?php

namespace Database\Factories;

use App\Models\MembershipApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipApplication>
 */
class MembershipApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('98########'),
            'plan' => fake()->randomElement(['Basic', 'Standard', 'Premium']),
            'applied_at' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
            'status' => fake()->randomElement(['Pending', 'Approved', 'Rejected']),
            'note' => fake()->sentence(),
        ];
    }
}
