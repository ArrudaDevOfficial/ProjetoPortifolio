<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactorySmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_factory_creates_a_persisted_row(): void
    {
        $employee = Employee::factory()->create();
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_client_factory_creates_a_persisted_row(): void
    {
        $client = Client::factory()->create();
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_project_factory_creates_a_persisted_row(): void
    {
        $project = Project::factory()->create();
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_content_type_factory_creates_a_persisted_row(): void
    {
        $contentType = ContentType::factory()->create();
        $this->assertDatabaseHas('content_types', ['id' => $contentType->id]);
    }
}
