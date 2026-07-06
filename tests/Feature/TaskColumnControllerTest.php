<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskColumnControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Em Revisão',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_columns', ['project_id' => $project->id, 'title' => 'Em Revisão']);
    }

    public function test_non_admin_cannot_create_a_column(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();

        $response = $this->actingAs($designer)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Em Revisão',
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_admin_can_rename_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Antigo', 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.columns.update', $column), [
            'title' => 'Novo nome',
        ]);

        $response->assertOk()->assertJsonPath('data.column.title', 'Novo nome');
    }

    public function test_cannot_delete_a_column_that_still_has_tasks(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);
        Task::factory()->create(['project_id' => $project->id, 'column_id' => $column->id]);

        $response = $this->actingAs($admin)->deleteJson(route('tasks.columns.destroy', $column));

        $response->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertDatabaseHas('task_columns', ['id' => $column->id]);
    }

    public function test_can_delete_an_empty_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Vazia', 'position' => 0]);

        $response = $this->actingAs($admin)->deleteJson(route('tasks.columns.destroy', $column));

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertDatabaseMissing('task_columns', ['id' => $column->id]);
    }
}
