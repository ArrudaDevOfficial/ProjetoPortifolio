<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskChecklistControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_with_access_can_add_a_checklist_item(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'employee_id' => $employee->id]);

        $response = $this->actingAs($employee)->postJson(route('tasks.checklist.store', $task), [
            'description' => 'Revisar arte',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_checklist_items', ['task_id' => $task->id, 'description' => 'Revisar arte']);
    }

    public function test_employee_without_access_cannot_add_a_checklist_item(): void
    {
        $outsider = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id]);

        $response = $this->actingAs($outsider)->postJson(route('tasks.checklist.store', $task), [
            'description' => 'Revisar arte',
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_can_toggle_a_checklist_item(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'employee_id' => $employee->id]);
        $item = TaskChecklistItem::create(['task_id' => $task->id, 'description' => 'Item', 'position' => 0]);

        $response = $this->actingAs($employee)->patchJson(route('tasks.checklist.update', $item), [
            'is_done' => true,
        ]);

        $response->assertOk()->assertJsonPath('data.item.is_done', true);
    }

    public function test_can_delete_a_checklist_item(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'employee_id' => $employee->id]);
        $item = TaskChecklistItem::create(['task_id' => $task->id, 'description' => 'Item', 'position' => 0]);

        $response = $this->actingAs($employee)->deleteJson(route('tasks.checklist.destroy', $item));

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertDatabaseMissing('task_checklist_items', ['id' => $item->id]);
    }

    public function test_can_list_checklist_items_for_a_task(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'employee_id' => $employee->id]);
        TaskChecklistItem::create(['task_id' => $task->id, 'description' => 'Item 1', 'position' => 0]);

        $response = $this->actingAs($employee)->getJson(route('tasks.checklist.index', $task));

        $response->assertOk()->assertJsonCount(1, 'data.items');
    }

    public function test_employee_can_add_a_checklist_item_to_a_standalone_board_task(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $employee->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($employee)->postJson(route('tasks.checklist.store', $task), [
            'description' => 'Item de quadro independente',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
    }
}
