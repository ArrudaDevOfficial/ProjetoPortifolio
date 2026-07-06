<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'contact_email' => fake()->unique()->safeEmail(),
            'contact_phone' => '5511999999999',
            // The `clients.drive_link` column has a pre-existing migration bug
            // (`->nullable;` instead of `->nullable()`) that leaves it NOT NULL
            // at the DB level, even though app validation treats it as optional.
            // Using a real value here avoids that unrelated issue.
            'drive_link' => 'https://drive.example.com',
            'is_active' => true,
        ];
    }
}
