<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plans = ['Basic', 'Standard', 'Premium'];
        $statuses = ['Active', 'Expiring', 'Expired'];

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('98########'),
            'rfid_tag' => strtoupper(fake()->unique()->bothify('??##??##??')),
            'plan' => fake()->randomElement($plans),
            'status' => fake()->randomElement($statuses),
            'joined_at' => fake()->dateTimeBetween('-9 months', 'now')->format('Y-m-d'),
        ];
    }
}
