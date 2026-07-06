<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskColumnRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_belongs_to_a_column(): void
    {
        $project = Project::factory()->create();
        $column = TaskColumn::create([
            'project_id' => $project->id,
            'title' => 'A Fazer',
            'position' => 0,
        ]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'column_id' => $column->id,
            'position' => 0,
        ]);

        $this->assertTrue($task->column->is($column));
        $this->assertTrue($column->tasks->first()->is($task));
    }

    public function test_task_has_many_checklist_items_ordered_by_position(): void
    {
        $task = Task::factory()->create();
        TaskChecklistItem::create(['task_id' => $task->id, 'description' => 'Segundo', 'position' => 1]);
        TaskChecklistItem::create(['task_id' => $task->id, 'description' => 'Primeiro', 'position' => 0]);

        $this->assertEquals(['Primeiro', 'Segundo'], $task->checklistItems->pluck('description')->all());
    }
}
