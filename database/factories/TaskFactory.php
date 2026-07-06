<?php

namespace Database\Factories;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'employee_id' => Employee::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'content_type_id' => ContentType::factory(),
            'due_date' => null,
            'drive_link' => null,
            'client_approval_status' => 'Pendente',
            'client_feedback' => null,
            'approved_at' => null,
            'published_at' => null,
            'column_id' => null,
            'position' => 0,
        ];
    }
}
