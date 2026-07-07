<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_when_a_standalone_board_task_exists(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_employee_dashboard_renders_when_a_standalone_board_task_exists(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $employee->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($employee)->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_standalone_board_tasks_are_excluded_from_admin_task_counts(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        Task::factory()->create(['client_approval_status' => 'Pendente']);

        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
            'client_approval_status' => 'Pendente',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()->assertViewHas('totalTasks', 1);
    }
}
