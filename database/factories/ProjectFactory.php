<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'start_date' => null,
            'end_date' => null,
            'status' => 'Em andamento',
        ];
    }
}
