<?php

namespace Database\Factories;

use App\Models\UploadRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UploadRequest> */
class UploadRequestFactory extends Factory
{
    protected $model = UploadRequest::class;

    public function definition(): array
    {
        return [
            'title' => 'Files for '.rtrim($this->faker->sentence(2), '.'),
            'client_name' => $this->faker->company(),
            'note' => null,
            'expires_at' => now()->addDays(10),
            'max_files' => 5,
            'revoked_at' => null,
        ];
    }
}
