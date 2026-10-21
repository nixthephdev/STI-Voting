<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'election_id' => fn (array $attributes) => Position::find($attributes['position_id'])->election_id,
            'name' => fake()->name(),
            'course' => fake()->randomElement(User::COURSES),
            'year_level' => fake()->numberBetween(1, 4),
            'platform' => fake()->paragraph(),
            'sort_order' => 0,
        ];
    }
}
