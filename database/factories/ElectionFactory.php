<?php

namespace Database\Factories;

use App\Enums\ElectionStatus;
use App\Models\Election;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Election>
 */
class ElectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'SSG Election '.fake()->year(),
            'description' => fake()->sentence(),
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(3),
            'status' => ElectionStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ElectionStatus::Draft]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => ['status' => ElectionStatus::Scheduled]);
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'status' => ElectionStatus::Open,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => ElectionStatus::Closed,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function published(): static
    {
        return $this->closed()->state(fn () => [
            'status' => ElectionStatus::Published,
            'results_published_at' => now()->subHour(),
        ]);
    }
}
