<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskQuickStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_quick_create_a_task_in_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'project_id' => $project->id,
            'column_id' => $column->id,
            'title' => 'Nova tarefa',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Nova tarefa',
            'column_id' => $column->id,
            'project_id' => $project->id,
        ]);
    }

    public function test_employee_without_access_to_the_project_cannot_quick_create(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);

        $response = $this->actingAs($designer)->postJson(route('tasks.quick-store'), [
            'project_id' => $project->id,
            'column_id' => $column->id,
            'title' => 'Nova tarefa',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }
}
