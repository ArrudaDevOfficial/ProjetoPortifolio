<?php

namespace Tests\Feature;

use App\Models\Board;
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

    public function test_admin_can_quick_create_a_task_on_a_standalone_board_without_a_content_type(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'column_id' => $column->id,
            'title' => 'Tarefa livre',
            'employee_id' => $employee->id,
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Tarefa livre',
            'column_id' => $column->id,
            'project_id' => null,
            'content_type_id' => null,
        ]);
    }

    public function test_content_type_id_is_rejected_on_a_standalone_board_task(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'column_id' => $column->id,
            'title' => 'Tarefa livre',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertStatus(422);
    }
}
