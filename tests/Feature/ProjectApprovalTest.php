<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggling_approval_marks_project_as_approved(): void
    {
        $employee = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['client_approval_status' => 'Pendente']);

        $response = $this->actingAs($employee)->patchJson(route('projects.approve', $project));

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertEquals('Aprovado', $project->fresh()->client_approval_status);
        $this->assertNotNull($project->fresh()->approved_at);
    }

    public function test_toggling_approval_again_reverts_to_pendente(): void
    {
        $employee = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['client_approval_status' => 'Aprovado', 'approved_at' => now()]);

        $response = $this->actingAs($employee)->patchJson(route('projects.approve', $project));

        $response->assertOk();
        $this->assertEquals('Pendente', $project->fresh()->client_approval_status);
    }

    public function test_approved_at_is_not_overwritten_on_repeat_approval(): void
    {
        $employee = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['client_approval_status' => 'Pendente']);

        $this->actingAs($employee)->patchJson(route('projects.approve', $project));
        $approvedAtFirst = $project->fresh()->approved_at;

        $this->actingAs($employee)->patchJson(route('projects.approve', $project)); // volta pra Pendente
        $this->actingAs($employee)->patchJson(route('projects.approve', $project)); // aprova de novo

        $this->assertEquals($approvedAtFirst->timestamp, $project->fresh()->approved_at->timestamp);
    }
}
