<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_a_task(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $contentType = ContentType::factory()->create();
        $task = Task::factory()->create(['content_type_id' => $contentType->id, 'title' => 'Antigo']);

        $response = $this->actingAs($admin)->put(route('tasks.update', $task), [
            'project_id' => $task->project_id,
            'employee_id' => $task->employee_id,
            'title' => 'Novo título',
            'content_type_id' => $contentType->id,
            'client_approval_status' => 'Pendente',
        ]);

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertEquals('Novo título', $task->fresh()->title);
        $this->assertEquals($contentType->id, $task->fresh()->content_type_id);
    }
}
