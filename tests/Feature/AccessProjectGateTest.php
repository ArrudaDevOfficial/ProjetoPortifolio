<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AccessProjectGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_any_project(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('access-project', $project));
    }

    public function test_manager_can_access_any_project(): void
    {
        $manager = Employee::factory()->create(['role' => 'manager']);
        $project = Project::factory()->create();

        $this->assertTrue(Gate::forUser($manager)->allows('access-project', $project));
    }

    public function test_designer_without_a_task_on_the_project_is_denied(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();

        $this->assertFalse(Gate::forUser($designer)->allows('access-project', $project));
    }

    public function test_designer_with_a_task_on_the_project_is_allowed(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        Task::factory()->create(['project_id' => $project->id, 'employee_id' => $designer->id]);

        $this->assertTrue(Gate::forUser($designer)->allows('access-project', $project));
    }
}
