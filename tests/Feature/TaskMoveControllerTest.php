<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskMoveControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_move_a_task_to_another_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $colA = TaskColumn::create(['project_id' => $project->id, 'title' => 'A', 'position' => 0]);
        $colB = TaskColumn::create(['project_id' => $project->id, 'title' => 'B', 'position' => 1]);
        $task = Task::factory()->create(['project_id' => $project->id, 'column_id' => $colA->id, 'position' => 0]);
        $other = Task::factory()->create(['project_id' => $project->id, 'column_id' => $colB->id, 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.move', $task), [
            'column_id' => $colB->id,
            'position' => 0,
        ]);

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertEquals($colB->id, $task->fresh()->column_id);
        $this->assertEquals(0, $task->fresh()->position);
        $this->assertEquals(1, $other->fresh()->position);
    }

    public function test_designer_cannot_move_a_task_assigned_to_someone_else(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $owner = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        $colA = TaskColumn::create(['project_id' => $project->id, 'title' => 'A', 'position' => 0]);
        $colB = TaskColumn::create(['project_id' => $project->id, 'title' => 'B', 'position' => 1]);
        Task::factory()->create(['project_id' => $project->id, 'employee_id' => $designer->id, 'column_id' => $colA->id, 'position' => 0]);
        $task = Task::factory()->create(['project_id' => $project->id, 'employee_id' => $owner->id, 'column_id' => $colA->id, 'position' => 1]);

        $response = $this->actingAs($designer)->patchJson(route('tasks.move', $task), [
            'column_id' => $colB->id,
            'position' => 0,
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_cannot_move_a_task_to_a_column_from_another_project(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $colA = TaskColumn::create(['project_id' => $projectA->id, 'title' => 'A', 'position' => 0]);
        $colOther = TaskColumn::create(['project_id' => $projectB->id, 'title' => 'Other', 'position' => 0]);
        $task = Task::factory()->create(['project_id' => $projectA->id, 'column_id' => $colA->id, 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.move', $task), [
            'column_id' => $colOther->id,
            'position' => 0,
        ]);

        $response->assertStatus(422)->assertJsonPath('status', 'error');
    }

    public function test_can_move_a_task_between_columns_of_the_same_standalone_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $colA = TaskColumn::create(['board_id' => $board->id, 'title' => 'A', 'position' => 0]);
        $colB = TaskColumn::create(['board_id' => $board->id, 'title' => 'B', 'position' => 1]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $colA->id,
            'position' => 0,
        ]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.move', $task), [
            'column_id' => $colB->id,
            'position' => 0,
        ]);

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertEquals($colB->id, $task->fresh()->column_id);
    }

    public function test_cannot_move_a_standalone_task_to_a_column_from_another_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $boardA = Board::create(['name' => 'A', 'color' => '#5b3df0']);
        $boardB = Board::create(['name' => 'B', 'color' => '#5b3df0']);
        $colA = TaskColumn::create(['board_id' => $boardA->id, 'title' => 'A', 'position' => 0]);
        $colOther = TaskColumn::create(['board_id' => $boardB->id, 'title' => 'Other', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $colA->id,
            'position' => 0,
        ]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.move', $task), [
            'column_id' => $colOther->id,
            'position' => 0,
        ]);

        $response->assertStatus(422)->assertJsonPath('status', 'error');
    }
}
