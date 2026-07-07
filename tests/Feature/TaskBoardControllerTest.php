<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskBoardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_accessible_projects_for_non_admin(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $projectWithTask = Project::factory()->create();
        $projectWithoutTask = Project::factory()->create();
        Task::factory()->create(['project_id' => $projectWithTask->id, 'employee_id' => $designer->id]);
        Task::factory()->create(['project_id' => $projectWithoutTask->id]);

        $response = $this->actingAs($designer)->get(route('tasks.index'));

        $response->assertOk();
        $response->assertSee($projectWithTask->title);
        $response->assertDontSee($projectWithoutTask->title);
    }

    public function test_opening_a_board_without_columns_seeds_four_default_columns(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $existingTask = Task::factory()->create(['project_id' => $project->id]);

        $response = $this->actingAs($admin)->get(route('tasks.board', $project));

        $response->assertOk();
        $this->assertEquals(4, $project->taskColumns()->count());
        $firstColumn = $project->taskColumns()->orderBy('position')->first();
        $this->assertEquals('A Fazer', $firstColumn->title);
        $this->assertEquals($firstColumn->id, $existingTask->fresh()->column_id);
        $this->assertEquals(4, $project->taskColumns()->distinct()->count('color'));
    }

    public function test_employee_without_a_task_on_the_project_cannot_open_the_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();

        $response = $this->actingAs($designer)->get(route('tasks.board', $project));

        $response->assertForbidden();
    }

    public function test_employee_with_a_task_on_the_project_can_open_the_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        Task::factory()->create(['project_id' => $project->id, 'employee_id' => $designer->id]);

        $response = $this->actingAs($designer)->get(route('tasks.board', $project));

        $response->assertOk();
    }

    public function test_board_page_shows_a_back_link_to_the_tasks_index(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->get(route('tasks.board', $project));

        $response->assertOk();
        $response->assertSee('Voltar');
        $response->assertSee(route('tasks.index'), false);
    }

    public function test_index_shows_independent_boards_section(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->get(route('tasks.index'));

        $response->assertOk()->assertSee('Quadros Independentes')->assertSee('Operação dos Clientes');
    }

    public function test_index_shows_create_board_button_only_for_admin_and_manager(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);

        $response = $this->actingAs($designer)->get(route('tasks.index'));

        $response->assertOk()->assertDontSee('Criar quadro');
    }
}
