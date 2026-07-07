<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_can_be_created_without_a_creator(): void
    {
        $board = Board::create(['name' => 'Quadro sem dono', 'color' => '#5b3df0']);

        $this->assertDatabaseHas('boards', ['name' => 'Quadro sem dono', 'color' => '#5b3df0']);
        $this->assertNull($board->creator);
    }

    public function test_board_belongs_to_its_creator(): void
    {
        $employee = Employee::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0', 'created_by' => $employee->id]);

        $this->assertTrue($board->creator->is($employee));
    }

    public function test_board_has_many_columns(): void
    {
        $board = Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);
        $column = \App\Models\TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $this->assertTrue($board->columns->first()->is($column));
        $this->assertTrue($column->board->is($board));
        $this->assertNull($column->project_id);
    }

    public function test_task_can_belong_to_a_standalone_board_without_a_project(): void
    {
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = \App\Models\TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $employee = Employee::factory()->create();

        $task = \App\Models\Task::create([
            'project_id' => null,
            'employee_id' => $employee->id,
            'title' => 'Tarefa livre',
            'content_type_id' => null,
            'client_approval_status' => 'Pendente',
            'column_id' => $column->id,
            'position' => 0,
        ]);

        $this->assertNull($task->fresh()->project_id);
        $this->assertNull($task->fresh()->content_type_id);
        $this->assertTrue($task->column->is($column));
    }
}
