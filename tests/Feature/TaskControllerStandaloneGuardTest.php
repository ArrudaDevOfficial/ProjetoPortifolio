<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerStandaloneGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewing_a_standalone_board_task_redirects_to_its_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.show', $task));

        $response->assertRedirect(route('tasks.boards.show', $board));
    }

    public function test_editing_a_standalone_board_task_redirects_to_its_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.edit', $task));

        $response->assertRedirect(route('tasks.boards.show', $board));
    }

    public function test_viewing_a_project_task_still_works_normally(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create(['employee_id' => $admin->id]);

        $response = $this->actingAs($admin)->get(route('tasks.show', $task));

        $response->assertOk();
    }
}
