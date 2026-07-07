<?php

namespace Tests\Feature;

use App\Models\Board;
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
            'color' => '#e8348f',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_columns', ['project_id' => $project->id, 'title' => 'Em Revisão', 'color' => '#e8348f']);
    }

    public function test_column_gets_default_color_when_not_provided(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Sem cor',
        ]);

        $response->assertCreated()->assertJsonPath('data.column.color', '#5b3df0');
    }

    public function test_invalid_color_is_rejected(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Cor inválida',
            'color' => 'not-a-color',
        ]);

        $response->assertStatus(422);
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
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Antigo', 'color' => '#5b3df0', 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.columns.update', $column), [
            'title' => 'Novo nome',
        ]);

        $response->assertOk()->assertJsonPath('data.column.title', 'Novo nome');
    }

    public function test_admin_can_change_a_column_color_without_changing_the_title(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Mantém título', 'color' => '#5b3df0', 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.columns.update', $column), [
            'title' => 'Mantém título',
            'color' => '#ff6b35',
        ]);

        $response->assertOk()->assertJsonPath('data.column.color', '#ff6b35');
        $this->assertDatabaseHas('task_columns', ['id' => $column->id, 'title' => 'Mantém título', 'color' => '#ff6b35']);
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

    public function test_admin_can_create_a_column_for_a_standalone_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'board_id' => $board->id,
            'title' => 'Planejamento',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_columns', ['board_id' => $board->id, 'project_id' => null, 'title' => 'Planejamento']);
    }

    public function test_column_cannot_be_created_with_both_a_project_and_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'board_id' => $board->id,
            'title' => 'Inválida',
        ]);

        $response->assertStatus(422);
    }

    public function test_column_cannot_be_created_without_a_project_or_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'title' => 'Órfã',
        ]);

        $response->assertStatus(422);
    }
}
