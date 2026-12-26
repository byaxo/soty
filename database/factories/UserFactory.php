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
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'username' => fake()->unique()->regexify('[a-z]{6,12}'),
            'password' => static::$password ??= Hash::make('password'),
            'timezone' => 'Europe/Madrid',
            'recovery_code' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'terms_accepted_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }
}
