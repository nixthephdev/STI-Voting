<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'student_id' => '0200'.fake()->unique()->numerify('#######'),
            'name' => fake()->name(),
            'email' => null,
            'password' => static::$password ??= Hash::make('password'),
            'course' => fake()->randomElement(User::COURSES),
            'year_level' => fake()->numberBetween(1, 4),
            'section' => fake()->randomElement(['A', 'B', 'C']).fake()->numberBetween(1, 4).'01',
            'role' => UserRole::Student,
            'is_active' => true,
            'must_change_password' => false,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'student_id' => 'ADMIN-'.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'course' => null,
            'year_level' => null,
            'section' => null,
            'role' => UserRole::Admin,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
