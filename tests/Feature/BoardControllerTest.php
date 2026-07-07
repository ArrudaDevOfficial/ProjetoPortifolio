<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('tasks.boards.store'), [
            'name' => 'Operação dos Clientes',
            'color' => '#e8348f',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('boards', [
            'name' => 'Operação dos Clientes',
            'color' => '#e8348f',
            'created_by' => $admin->id,
        ]);
    }

    public function test_designer_cannot_create_a_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);

        $response = $this->actingAs($designer)->postJson(route('tasks.boards.store'), [
            'name' => 'Quadro',
        ]);

        $response->assertForbidden();
    }

    public function test_any_employee_can_view_a_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $board = Board::create(['name' => 'Quadro Geral', 'color' => '#5b3df0']);
        TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $response = $this->actingAs($designer)->get(route('tasks.boards.show', $board));

        $response->assertOk()->assertSee('Quadro Geral');
    }

    public function test_admin_can_rename_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Antigo', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->patchJson(route('tasks.boards.update', $board), [
            'name' => 'Novo nome',
            'color' => '#ff6b35',
        ]);

        $response->assertOk()->assertJsonPath('data.board.name', 'Novo nome');
    }

    public function test_admin_can_delete_a_board_and_its_columns_cascade(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Para apagar', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);

        $response = $this->actingAs($admin)->delete(route('tasks.boards.destroy', $board));

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseMissing('boards', ['id' => $board->id]);
        $this->assertDatabaseMissing('task_columns', ['id' => $column->id]);
    }
}
