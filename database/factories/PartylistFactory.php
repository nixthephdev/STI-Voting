<?php

namespace Database\Factories;

use App\Models\Election;
use App\Models\Partylist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partylist>
 */
class PartylistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'name' => fake()->unique()->words(2, true).' Party',
            'color' => fake()->hexColor(),
        ];
    }
}
