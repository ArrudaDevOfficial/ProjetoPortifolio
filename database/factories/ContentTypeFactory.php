<?php

namespace Database\Factories;

use App\Models\ContentType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContentTypeFactory extends Factory
{
    protected $model = ContentType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'estimated_hours' => 2,
            'is_active' => true,
        ];
    }
}
