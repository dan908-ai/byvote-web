<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->firstName().' '.fake('id_ID')->lastName(),
            'msisdn' => '628'.fake()->unique()->numerify('##########'),
            'role' => User::ROLE_USER,
            'hide_name' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_ADMIN]);
    }

    public function panitia(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_PANITIA]);
    }
}
