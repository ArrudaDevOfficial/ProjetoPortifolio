<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggling_approval_marks_task_as_approved(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $task = Task::factory()->create(['client_approval_status' => 'Pendente']);

        $response = $this->actingAs($employee)->patchJson(route('tasks.approve', $task));

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertEquals('Aprovado', $task->fresh()->client_approval_status);
        $this->assertNotNull($task->fresh()->approved_at);
    }

    public function test_toggling_approval_again_reverts_to_pendente(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $task = Task::factory()->create(['client_approval_status' => 'Aprovado', 'approved_at' => now()]);

        $response = $this->actingAs($employee)->patchJson(route('tasks.approve', $task));

        $response->assertOk();
        $this->assertEquals('Pendente', $task->fresh()->client_approval_status);
    }

    public function test_toggling_approval_logs_history(): void
    {
        $employee = Employee::factory()->create(['role' => 'designer']);
        $task = Task::factory()->create(['client_approval_status' => 'Pendente']);

        $this->actingAs($employee)->patchJson(route('tasks.approve', $task));

        $this->assertDatabaseHas('history', [
            'task_id' => $task->id,
            'employee_id' => $employee->id,
            'field_changed' => 'client_approval_status',
            'old_value' => 'Pendente',
            'new_value' => 'Aprovado',
        ]);
    }
}
