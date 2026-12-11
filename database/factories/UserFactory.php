<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_PEMILIK,
            'status_aktif' => 1,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State untuk user yang belum terverifikasi / belum aktif.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => 0,
        ]);
    }
}
