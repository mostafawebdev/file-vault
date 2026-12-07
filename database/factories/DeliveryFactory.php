<?php

namespace Database\Factories;

use App\Models\Delivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Delivery> */
class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    public function definition(): array
    {
        return [
            'title' => rtrim($this->faker->sentence(3), '.'),
            'client_name' => $this->faker->company(),
            'client_email' => $this->faker->safeEmail(),
            'message' => null,
            'expires_at' => now()->addDays(7),
            'max_downloads' => null,
            'download_count' => 0,
            'password_hash' => null,
            'revoked_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['revoked_at' => now()->subHour()]);
    }

    public function withPassword(string $password = 'hunter2'): static
    {
        return $this->state(fn () => ['password_hash' => bcrypt($password)]);
    }
}
