# Kanban Task Board Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the paginated `/tasks` table with a per-project Kanban board (custom columns, drag-and-drop, checklist) backed by JSON AJAX endpoints, and introduce a reusable "React island" front-end pattern (the project's first use of React alongside its existing Blade+Alpine stack).

**Architecture:** Laravel controllers/FormRequests expose JSON endpoints (`{status, message, data}` envelope) for column CRUD, card move, quick-create, and checklist CRUD, all gated by a `access-project` Gate plus role middleware for structural (column) changes. The board page server-renders one `<div data-react-island="KanbanBoard" data-initial-props="...">` with the full initial board state; a small generic mounting runtime (`resources/js/islands/mount.jsx`) hydrates it into a React component tree that talks to the backend via `axios`.

**Tech Stack:** Laravel 11, MySQL, PHPUnit (Feature tests via `Employee::factory()`), Vite, React, `@dnd-kit/*` for drag-and-drop, Tailwind (existing brand tokens from the shell restyle).

## Global Constraints

- Auth model is `App\Models\Employee` (roles: `admin`, `manager`, `designer`, `copywriter`, `editor`) — never `App\Models\User`.
- Every AJAX endpoint returns `{status: "success"|"error", message: string, data: mixed}`, including validation (422) and authorization (403) failures.
- Columns are per-project, independent of `tasks.client_approval_status` (moving a card never touches that field).
- A project with zero columns gets 4 seeded on first board visit: `A Fazer`, `Em Progresso`, `Em Revisão`, `Aprovado` (positions 0-3); existing tasks without a column go to the first one, ordered by `created_at`.
- Column CRUD is admin/manager only (route middleware `role:admin,manager`). Deleting a non-empty column is blocked (422).
- Access to a project's board: admin/manager always; other roles only if they have ≥1 task in that project (`Gate::define('access-project', ...)`). Non-admin/manager can only move/edit their own cards.
- `position` sent to the move endpoint is the zero-based index in the **destination** column **not counting the card being moved** — front-end and back-end must agree on this contract.
- No column drag-reordering, no checklist item reordering, no real-time multi-user sync, no changes to `tasks/create.blade.php` / `tasks/edit.blade.php` — out of scope per the spec.
- No new JS test runner (no vitest/jest exists in this project) — front-end verification is `npm run build` succeeding plus the manual end-to-end task at the end of this plan.
- Tailwind brand tokens (`colors.brand.*`, `font-display`) already exist from a prior plan — reuse them, don't redefine.

---

### Task 0: Test database + base model factories

**Files:**
- Create: `database/factories/EmployeeFactory.php`
- Create: `database/factories/ClientFactory.php`
- Create: `database/factories/ProjectFactory.php`
- Create: `database/factories/ContentTypeFactory.php`
- Modify: `phpunit.xml`
- Modify: `app/Models/Employee.php`
- Modify: `app/Models/Client.php`
- Modify: `app/Models/Project.php`
- Modify: `app/Models/ContentType.php`
- Test: `tests/Feature/FactorySmokeTest.php`

**Interfaces:**
- Consumes: none.
- Produces: `Employee::factory()`, `Client::factory()`, `Project::factory()`, `ContentType::factory()` — used by every later task's tests. A working `sgt_testing` MySQL database that `RefreshDatabase` can migrate.

- [ ] **Step 1: Create the test database**

Run: `mysql -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS sgt_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
Expected: no output, exit code 0.

- [ ] **Step 2: Point `phpunit.xml` at MySQL instead of SQLite**

Change:
```xml
        <env name="DB_CONNECTION" value="sqlite"/>
        <env name="DB_DATABASE" value=":memory:"/>
        <env name="DB_URL" value=""/>
```
to:
```xml
        <env name="DB_CONNECTION" value="mysql"/>
        <env name="DB_HOST" value="127.0.0.1"/>
        <env name="DB_PORT" value="3306"/>
        <env name="DB_DATABASE" value="sgt_testing"/>
        <env name="DB_USERNAME" value="root"/>
        <env name="DB_PASSWORD" value=""/>
        <env name="DB_URL" value=""/>
```

- [ ] **Step 3: Add `HasFactory` to the 4 models that need factories**

In `app/Models/Employee.php`, `app/Models/Client.php`, `app/Models/Project.php`, `app/Models/ContentType.php`, add the import and trait. Example for `app/Models/Employee.php`:

Change:
```php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
```
to:
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
    use HasFactory;

```
Apply the same pattern (import `Illuminate\Database\Eloquent\Factories\HasFactory;` + `use HasFactory;` as the first line of the class body) to `Client`, `Project`, and `ContentType`.

- [ ] **Step 4: Create the factories**

`database/factories/EmployeeFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => 'designer',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ];
    }
}
```

`database/factories/ClientFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'contact_email' => fake()->unique()->safeEmail(),
            'contact_phone' => '5511999999999',
            'drive_link' => null,
            'is_active' => true,
        ];
    }
}
```

`database/factories/ProjectFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'start_date' => null,
            'end_date' => null,
            'status' => 'Em andamento',
        ];
    }
}
```

`database/factories/ContentTypeFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\ContentType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContentTypeFactory extends Factory
{
    protected $model = ContentType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'estimated_hours' => 2,
            'is_active' => true,
        ];
    }
}
```

- [ ] **Step 5: Write the smoke test**

`tests/Feature/FactorySmokeTest.php`:
```php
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
```

- [ ] **Step 6: Run it**

Run: `php artisan test --filter=FactorySmokeTest`
Expected: `4 passed`.

- [ ] **Step 7: Commit**

```bash
git add phpunit.xml app/Models/Employee.php app/Models/Client.php app/Models/Project.php app/Models/ContentType.php database/factories tests/Feature/FactorySmokeTest.php
git commit -m "Switch test database to MySQL and add base model factories"
```

---

### Task 1: Migrations and models for columns, task position, and checklist items

**Files:**
- Create: `database/migrations/2026_07_06_100000_create_task_columns_table.php`
- Create: `database/migrations/2026_07_06_100001_add_column_id_and_position_to_tasks_table.php`
- Create: `database/migrations/2026_07_06_100002_create_task_checklist_items_table.php`
- Create: `app/Models/TaskColumn.php`
- Create: `app/Models/TaskChecklistItem.php`
- Create: `database/factories/TaskFactory.php`
- Modify: `app/Models/Task.php`
- Modify: `app/Models/Project.php`
- Test: `tests/Feature/TaskColumnRelationsTest.php`

**Interfaces:**
- Consumes: `Employee::factory()`, `Client::factory()`, `Project::factory()`, `ContentType::factory()` (Task 0).
- Produces: `Task::factory()`; `TaskColumn` model (`project()`, `tasks()`); `TaskChecklistItem` model (`task()`); `Task::column()`, `Task::checklistItems()`; `Project::taskColumns()`. All later tasks depend on these.

- [ ] **Step 1: Write the migrations**

`database/migrations/2026_07_06_100000_create_task_columns_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_columns');
    }
};
```

`database/migrations/2026_07_06_100001_add_column_id_and_position_to_tasks_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('column_id')->nullable()->after('project_id')
                ->constrained('task_columns')->nullOnDelete();
            $table->unsignedInteger('position')->default(0)->after('column_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['column_id']);
            $table->dropColumn(['column_id', 'position']);
        });
    }
};
```

`database/migrations/2026_07_06_100002_create_task_checklist_items_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('description');
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_checklist_items');
    }
};
```

- [ ] **Step 2: Run the migrations**

Run: `php artisan migrate`
Expected: the 3 new migrations run and show `DONE`.

- [ ] **Step 3: Create the `TaskColumn` model**

`app/Models/TaskColumn.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskColumn extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'position',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'column_id')->orderBy('position');
    }
}
```

- [ ] **Step 4: Create the `TaskChecklistItem` model**

`app/Models/TaskChecklistItem.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskChecklistItem extends Model
{
    protected $fillable = [
        'task_id',
        'description',
        'is_done',
        'position',
    ];

    protected $casts = [
        'is_done' => 'boolean',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
```

- [ ] **Step 5: Update the `Task` model**

Change:
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'project_id',
        'employee_id',
        'title',
        'description',
        'content_type_id',
        'due_date',
        'drive_link',
        'client_approval_status',
        'client_feedback',
        'approved_at',
        'published_at',
    ];
```
to:
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'employee_id',
        'title',
        'description',
        'content_type_id',
        'due_date',
        'drive_link',
        'client_approval_status',
        'client_feedback',
        'approved_at',
        'published_at',
        'column_id',
        'position',
    ];
```

Then add these two methods next to the existing `project()`/`employee()` relations:
```php
    public function column()
    {
        return $this->belongsTo(TaskColumn::class, 'column_id');
    }

    public function checklistItems()
    {
        return $this->hasMany(TaskChecklistItem::class)->orderBy('position');
    }
```

- [ ] **Step 6: Add `Project::taskColumns()`**

In `app/Models/Project.php`, add next to the existing `tasks()` relation:
```php
    public function taskColumns()
    {
        return $this->hasMany(TaskColumn::class);
    }
```

- [ ] **Step 7: Create `TaskFactory`**

`database/factories/TaskFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'employee_id' => Employee::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'content_type_id' => ContentType::factory(),
            'due_date' => null,
            'drive_link' => null,
            'client_approval_status' => 'Pendente',
            'client_feedback' => null,
            'approved_at' => null,
            'published_at' => null,
            'column_id' => null,
            'position' => 0,
        ];
    }
}
```

- [ ] **Step 8: Write the failing test**

`tests/Feature/TaskColumnRelationsTest.php`:
```php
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
```

- [ ] **Step 9: Run it**

Run: `php artisan test --filter=TaskColumnRelationsTest`
Expected: `2 passed`.

- [ ] **Step 10: Commit**

```bash
git add database/migrations database/factories/TaskFactory.php app/Models/TaskColumn.php app/Models/TaskChecklistItem.php app/Models/Task.php app/Models/Project.php tests/Feature/TaskColumnRelationsTest.php
git commit -m "Add task_columns, task_checklist_items tables and their models"
```

---

### Task 2: `access-project` Gate, `JsonFormRequest` base class, and JSON-shaped error responses

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `bootstrap/app.php`
- Create: `app/Http/Requests/JsonFormRequest.php`
- Test: `tests/Feature/AccessProjectGateTest.php`

**Interfaces:**
- Consumes: `Task::factory()`, `Project::factory()`, `Employee::factory()` (Tasks 0-1).
- Produces: `Gate::allows('access-project', $project)` / `Gate::authorize('access-project', $project)`; abstract `App\Http\Requests\JsonFormRequest` (all later FormRequests extend it); every 403 (`AuthorizationException` or role-middleware `abort(403, ...)`) and 422 raised through these paths now render as `{status, message, data}` JSON when the request expects JSON.

- [ ] **Step 1: Define the Gate**

In `app/Providers/AppServiceProvider.php`, change:
```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
```
to:
```php
<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\Project;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-project', function (Employee $employee, Project $project) {
            if (in_array($employee->role, ['admin', 'manager'])) {
                return true;
            }

            return $project->tasks()->where('employee_id', $employee->id)->exists();
        });
    }
}
```

- [ ] **Step 2: Write the failing test**

`tests/Feature/AccessProjectGateTest.php`:
```php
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
```

- [ ] **Step 3: Run it**

Run: `php artisan test --filter=AccessProjectGateTest`
Expected: `4 passed`.

- [ ] **Step 4: Create `JsonFormRequest`**

`app/Http/Requests/JsonFormRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class JsonFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Dados inválidos.',
            'data' => ['errors' => $validator->errors()],
        ], 422));
    }

    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Acesso não autorizado.',
            'data' => null,
        ], 403));
    }
}
```

- [ ] **Step 5: Make role-middleware and inline Gate 403s JSON-shaped too**

`JsonFormRequest` only covers requests that go through a FormRequest. `CheckRole`'s `abort(403, ...)` and any inline `Gate::authorize(...)` call in a controller throw exceptions that bypass it. Change `bootstrap/app.php`:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
```
to:
```php
<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: 'Acesso não autorizado.',
                    'data' => null,
                ], 403);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: 'Erro.',
                    'data' => null,
                ], $e->getStatusCode());
            }
        });
    })->create();
```

This task has no standalone HTTP endpoint to exercise yet — Task 3's tests (`test_non_admin_cannot_create_a_column`) are the first to hit this path over HTTP and confirm it end-to-end.

- [ ] **Step 6: Commit**

```bash
git add app/Providers/AppServiceProvider.php bootstrap/app.php app/Http/Requests/JsonFormRequest.php tests/Feature/AccessProjectGateTest.php
git commit -m "Add access-project Gate and JSON-shaped error responses"
```

---

### Task 3: Column CRUD (admin/manager only)

**Files:**
- Create: `app/Http/Requests/StoreTaskColumnRequest.php`
- Create: `app/Http/Requests/UpdateTaskColumnRequest.php`
- Create: `app/Http/Controllers/TaskColumnController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TaskColumnControllerTest.php`

**Interfaces:**
- Consumes: `TaskColumn` model (Task 1), `JsonFormRequest` (Task 2).
- Produces: routes `tasks.columns.store`, `tasks.columns.update`, `tasks.columns.destroy`.

- [ ] **Step 1: Create the FormRequests**

`app/Http/Requests/StoreTaskColumnRequest.php`:
```php
<?php

namespace App\Http\Requests;

class StoreTaskColumnRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
```

`app/Http/Requests/UpdateTaskColumnRequest.php`:
```php
<?php

namespace App\Http\Requests;

class UpdateTaskColumnRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
```

- [ ] **Step 2: Create `TaskColumnController`**

`app/Http/Controllers/TaskColumnController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskColumnRequest;
use App\Http\Requests\UpdateTaskColumnRequest;
use App\Models\TaskColumn;
use Illuminate\Http\JsonResponse;

class TaskColumnController extends Controller
{
    public function store(StoreTaskColumnRequest $request): JsonResponse
    {
        $position = TaskColumn::where('project_id', $request->project_id)->max('position');

        $column = TaskColumn::create([
            'project_id' => $request->project_id,
            'title' => $request->title,
            'position' => $position === null ? 0 : $position + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Coluna criada com sucesso.',
            'data' => ['column' => $column],
        ], 201);
    }

    public function update(UpdateTaskColumnRequest $request, TaskColumn $column): JsonResponse
    {
        $column->update(['title' => $request->title]);

        return response()->json([
            'status' => 'success',
            'message' => 'Coluna atualizada com sucesso.',
            'data' => ['column' => $column],
        ]);
    }

    public function destroy(TaskColumn $column): JsonResponse
    {
        if ($column->tasks()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Só é possível apagar colunas vazias.',
                'data' => null,
            ], 422);
        }

        $column->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Coluna removida com sucesso.',
            'data' => null,
        ]);
    }
}
```

- [ ] **Step 3: Wire the routes**

In `routes/web.php`, add the import:
```php
use App\Http\Controllers\TaskColumnController;
```
next to the other controller imports. Then, inside the existing `Route::middleware(['role:admin,manager,designer,copywriter,editor'])->group(function () { ... })` block, right after the `Route::patch('tasks/{task}/publish', ...)` line, add:
```php
        Route::prefix('tasks')->name('tasks.')->group(function () {
            Route::middleware(['role:admin,manager'])->group(function () {
                Route::post('/columns', [TaskColumnController::class, 'store'])->name('columns.store');
                Route::patch('/columns/{column}', [TaskColumnController::class, 'update'])->name('columns.update');
                Route::delete('/columns/{column}', [TaskColumnController::class, 'destroy'])->name('columns.destroy');
            });
        });
```
(This nested `tasks.` group is deliberately reused and extended by Tasks 4-7 below — later tasks add sibling routes inside the same `Route::prefix('tasks')->name('tasks.')->group(...)`.)

- [ ] **Step 4: Write the failing tests**

`tests/Feature/TaskColumnControllerTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskColumnControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Em Revisão',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_columns', ['project_id' => $project->id, 'title' => 'Em Revisão']);
    }

    public function test_non_admin_cannot_create_a_column(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();

        $response = $this->actingAs($designer)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'title' => 'Em Revisão',
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_admin_can_rename_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Antigo', 'position' => 0]);

        $response = $this->actingAs($admin)->patchJson(route('tasks.columns.update', $column), [
            'title' => 'Novo nome',
        ]);

        $response->assertOk()->assertJsonPath('data.column.title', 'Novo nome');
    }

    public function test_cannot_delete_a_column_that_still_has_tasks(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);
        Task::factory()->create(['project_id' => $project->id, 'column_id' => $column->id]);

        $response = $this->actingAs($admin)->deleteJson(route('tasks.columns.destroy', $column));

        $response->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertDatabaseHas('task_columns', ['id' => $column->id]);
    }

    public function test_can_delete_an_empty_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'Vazia', 'position' => 0]);

        $response = $this->actingAs($admin)->deleteJson(route('tasks.columns.destroy', $column));

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertDatabaseMissing('task_columns', ['id' => $column->id]);
    }
}
```

- [ ] **Step 5: Run it**

Run: `php artisan test --filter=TaskColumnControllerTest`
Expected: `5 passed`.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/StoreTaskColumnRequest.php app/Http/Requests/UpdateTaskColumnRequest.php app/Http/Controllers/TaskColumnController.php routes/web.php tests/Feature/TaskColumnControllerTest.php
git commit -m "Add column CRUD endpoints for the Kanban board"
```

---

### Task 4: Board picker + board page with column auto-seeding

**Files:**
- Create: `app/Http/Controllers/TaskBoardController.php`
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/TaskController.php` (remove the now-dead `index()` method)
- Rewrite: `resources/views/tasks/index.blade.php` (project picker)
- Create: `resources/views/tasks/board.blade.php` (minimal stub — Task 11 replaces its body with the React mount point once the front-end exists)
- Test: `tests/Feature/TaskBoardControllerTest.php`

**Interfaces:**
- Consumes: `Gate::authorize('access-project', ...)` (Task 2), `TaskColumn`/`Project::taskColumns()` (Task 1).
- Produces: routes `tasks.index`, `tasks.board`; `$boardData` array shape (`project`, `columns[].tasks[]`, `employees`, `content_types`, `is_admin_or_manager`) consumed by Task 11's view and the React components (Tasks 9-10).

- [ ] **Step 1: Create `TaskBoardController`**

`app/Http/Controllers/TaskBoardController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\TaskColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskBoardController extends Controller
{
    private const DEFAULT_COLUMNS = ['A Fazer', 'Em Progresso', 'Em Revisão', 'Aprovado'];

    public function index(): View
    {
        $employee = auth()->user();

        $projects = Project::with('client')
            ->when(!in_array($employee->role, ['admin', 'manager']), function ($query) use ($employee) {
                $query->whereHas('tasks', function ($q) use ($employee) {
                    $q->where('employee_id', $employee->id);
                });
            })
            ->orderBy('title')
            ->get();

        return view('tasks.index', compact('projects'));
    }

    public function show(Project $project): View
    {
        Gate::authorize('access-project', $project);

        if ($project->taskColumns()->count() === 0) {
            $this->seedDefaultColumns($project);
        }

        $employee = auth()->user();
        $isAdminOrManager = in_array($employee->role, ['admin', 'manager']);

        $columns = $project->taskColumns()
            ->orderBy('position')
            ->with(['tasks' => function ($query) {
                $query->orderBy('position')->with('employee', 'contentType', 'checklistItems');
            }])
            ->get()
            ->map(function (TaskColumn $column) use ($isAdminOrManager, $employee) {
                return [
                    'id' => $column->id,
                    'title' => $column->title,
                    'position' => $column->position,
                    'tasks' => $column->tasks->map(function ($task) use ($isAdminOrManager, $employee) {
                        return [
                            'id' => $task->id,
                            'title' => $task->title,
                            'position' => $task->position,
                            'employee' => ['id' => $task->employee->id, 'name' => $task->employee->name],
                            'content_type' => ['id' => $task->contentType->id, 'name' => $task->contentType->name],
                            'due_date' => optional($task->due_date)->toDateString(),
                            'checklist_total' => $task->checklistItems->count(),
                            'checklist_done' => $task->checklistItems->where('is_done', true)->count(),
                            'can_edit' => $isAdminOrManager || $task->employee_id === $employee->id,
                        ];
                    })->values(),
                ];
            });

        $boardData = [
            'project' => ['id' => $project->id, 'title' => $project->title],
            'columns' => $columns,
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'content_types' => ContentType::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'is_admin_or_manager' => $isAdminOrManager,
        ];

        return view('tasks.board', compact('project', 'boardData'));
    }

    private function seedDefaultColumns(Project $project): void
    {
        DB::transaction(function () use ($project) {
            $firstColumn = null;

            foreach (self::DEFAULT_COLUMNS as $index => $title) {
                $column = TaskColumn::create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'position' => $index,
                ]);

                $firstColumn ??= $column;
            }

            $project->tasks()
                ->whereNull('column_id')
                ->orderBy('created_at')
                ->get()
                ->each(function ($task, $index) use ($firstColumn) {
                    $task->update([
                        'column_id' => $firstColumn->id,
                        'position' => $index,
                    ]);
                });
        });
    }
}
```

- [ ] **Step 2: Wire the routes and retire the old `tasks.index`**

In `routes/web.php`, add the import:
```php
use App\Http\Controllers\TaskBoardController;
```
Change:
```php
        Route::resource('tasks', TaskController::class);
        Route::patch('tasks/{task}/publish', [TaskController::class, 'publish'])->name('tasks.publish');

        Route::prefix('tasks')->name('tasks.')->group(function () {
            Route::middleware(['role:admin,manager'])->group(function () {
```
to:
```php
        Route::resource('tasks', TaskController::class)->except(['index']);
        Route::patch('tasks/{task}/publish', [TaskController::class, 'publish'])->name('tasks.publish');

        Route::prefix('tasks')->name('tasks.')->group(function () {
            Route::get('/', [TaskBoardController::class, 'index'])->name('index');
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');

            Route::middleware(['role:admin,manager'])->group(function () {
```

- [ ] **Step 3: Delete the now-dead `TaskController::index()`**

In `app/Http/Controllers/TaskController.php`, remove this method entirely (the route that called it no longer exists):
```php
    public function index()
    {
        $user = auth()->user();

        // Admin e manager veem todas as tarefas
        // Demais funcionários veem apenas as suas
        $tasks = Task::with('project', 'employee', 'contentType')
            ->when(!$user->isAdmin() && $user->role !== 'manager', function ($query) use ($user) {
                $query->where('employee_id', $user->id);
            })
            ->orderBy('due_date')
            ->paginate(10);

        return view('tasks.index', compact('tasks'));
    }
```

- [ ] **Step 4: Rewrite the project picker view**

`resources/views/tasks/index.blade.php`:
```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tarefas</h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">

        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        <p class="text-sm text-gray-500 mb-4">Escolha um projeto para abrir o quadro de tarefas.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($projects as $project)
                <a href="{{ route('tasks.board', $project) }}"
                   class="bg-white shadow rounded-lg p-5 hover:shadow-md transition">
                    <p class="font-semibold text-gray-800">{{ $project->title }}</p>
                    <p class="text-sm text-gray-500">{{ $project->client->name }}</p>
                </a>
            @empty
                <p class="text-gray-400">Nenhum projeto encontrado.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 5: Create the board view stub**

`resources/views/tasks/board.blade.php`:
```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">
        <p class="text-gray-400">Quadro em construção.</p>
    </div>
</x-app-layout>
```

- [ ] **Step 6: Write the failing tests**

`tests/Feature/TaskBoardControllerTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskBoardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_accessible_projects_for_non_admin(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $projectWithTask = Project::factory()->create();
        $projectWithoutTask = Project::factory()->create();
        Task::factory()->create(['project_id' => $projectWithTask->id, 'employee_id' => $designer->id]);
        Task::factory()->create(['project_id' => $projectWithoutTask->id]);

        $response = $this->actingAs($designer)->get(route('tasks.index'));

        $response->assertOk();
        $response->assertSee($projectWithTask->title);
        $response->assertDontSee($projectWithoutTask->title);
    }

    public function test_opening_a_board_without_columns_seeds_four_default_columns(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $existingTask = Task::factory()->create(['project_id' => $project->id]);

        $response = $this->actingAs($admin)->get(route('tasks.board', $project));

        $response->assertOk();
        $this->assertEquals(4, $project->taskColumns()->count());
        $firstColumn = $project->taskColumns()->orderBy('position')->first();
        $this->assertEquals('A Fazer', $firstColumn->title);
        $this->assertEquals($firstColumn->id, $existingTask->fresh()->column_id);
    }

    public function test_employee_without_a_task_on_the_project_cannot_open_the_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();

        $response = $this->actingAs($designer)->get(route('tasks.board', $project));

        $response->assertForbidden();
    }

    public function test_employee_with_a_task_on_the_project_can_open_the_board(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $project = Project::factory()->create();
        Task::factory()->create(['project_id' => $project->id, 'employee_id' => $designer->id]);

        $response = $this->actingAs($designer)->get(route('tasks.board', $project));

        $response->assertOk();
    }
}
```

- [ ] **Step 7: Run it**

Run: `php artisan test --filter=TaskBoardControllerTest`
Expected: `4 passed`.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/TaskBoardController.php app/Http/Controllers/TaskController.php routes/web.php resources/views/tasks/index.blade.php resources/views/tasks/board.blade.php tests/Feature/TaskBoardControllerTest.php
git commit -m "Replace the tasks table with a project picker and Kanban board page"
```

---

### Task 5: Move a card between/within columns

**Files:**
- Create: `app/Http/Requests/MoveTaskRequest.php`
- Create: `app/Http/Controllers/TaskMoveController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TaskMoveControllerTest.php`

**Interfaces:**
- Consumes: `Task`, `TaskColumn` (Task 1), `access-project` Gate (Task 2).
- Produces: route `tasks.move`. Contract: request body `{column_id, position}` where `position` is the 0-based index in the destination column **excluding** the moved task — Task 9's front-end must compute it this way.

- [ ] **Step 1: Create `MoveTaskRequest`**

`app/Http/Requests/MoveTaskRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (!Gate::allows('access-project', $task->project)) {
            return false;
        }

        $employee = $this->user();
        if (!in_array($employee->role, ['admin', 'manager']) && $task->employee_id !== $employee->id) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $task = $this->route('task');

        return [
            'column_id' => [
                'required',
                Rule::exists('task_columns', 'id')->where('project_id', $task->project_id),
            ],
            'position' => ['required', 'integer', 'min:0'],
        ];
    }
}
```

- [ ] **Step 2: Create `TaskMoveController`**

`app/Http/Controllers/TaskMoveController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveTaskRequest;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TaskMoveController extends Controller
{
    public function move(MoveTaskRequest $request, Task $task): JsonResponse
    {
        DB::transaction(function () use ($request, $task) {
            $originColumnId = $task->column_id;
            $targetColumnId = (int) $request->column_id;
            $targetPosition = (int) $request->position;

            Task::where('column_id', $originColumnId)
                ->where('id', '!=', $task->id)
                ->orderBy('position')
                ->get()
                ->values()
                ->each(fn ($t, $index) => $t->update(['position' => $index]));

            Task::where('column_id', $targetColumnId)
                ->where('id', '!=', $task->id)
                ->orderBy('position')
                ->get()
                ->values()
                ->each(function ($t, $index) use ($targetPosition) {
                    $newPosition = $index >= $targetPosition ? $index + 1 : $index;
                    $t->update(['position' => $newPosition]);
                });

            $task->update([
                'column_id' => $targetColumnId,
                'position' => $targetPosition,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Tarefa movida com sucesso.',
            'data' => ['task' => $task->fresh(['column'])],
        ]);
    }
}
```

- [ ] **Step 3: Wire the route**

In `routes/web.php`, add the import:
```php
use App\Http\Controllers\TaskMoveController;
```
Change:
```php
            Route::get('/', [TaskBoardController::class, 'index'])->name('index');
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');

            Route::middleware(['role:admin,manager'])->group(function () {
```
to:
```php
            Route::get('/', [TaskBoardController::class, 'index'])->name('index');
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');

            Route::middleware(['role:admin,manager'])->group(function () {
```

- [ ] **Step 4: Write the failing tests**

`tests/Feature/TaskMoveControllerTest.php`:
```php
<?php

namespace Tests\Feature;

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
}
```

- [ ] **Step 5: Run it**

Run: `php artisan test --filter=TaskMoveControllerTest`
Expected: `3 passed`.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/MoveTaskRequest.php app/Http/Controllers/TaskMoveController.php routes/web.php tests/Feature/TaskMoveControllerTest.php
git commit -m "Add drag-and-drop move endpoint for Kanban cards"
```

---

### Task 6: Checklist CRUD

**Files:**
- Create: `app/Http/Requests/StoreChecklistItemRequest.php`
- Create: `app/Http/Requests/UpdateChecklistItemRequest.php`
- Create: `app/Http/Controllers/TaskChecklistController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TaskChecklistControllerTest.php`

**Interfaces:**
- Consumes: `TaskChecklistItem` (Task 1), `access-project` Gate (Task 2).
- Produces: routes `tasks.checklist.index`, `tasks.checklist.store`, `tasks.checklist.update`, `tasks.checklist.destroy` — the `index` route is what Task 10's `TaskModal` fetches from when a card is opened (the board payload only carries checklist counts, not the full item list).

- [ ] **Step 1: Create the FormRequests**

`app/Http/Requests/StoreChecklistItemRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class StoreChecklistItemRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-project', $this->route('task')->project);
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
        ];
    }
}
```

`app/Http/Requests/UpdateChecklistItemRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateChecklistItemRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-project', $this->route('item')->task->project);
    }

    public function rules(): array
    {
        return [
            'is_done' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
```

- [ ] **Step 2: Create `TaskChecklistController`**

`app/Http/Controllers/TaskChecklistController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChecklistItemRequest;
use App\Http\Requests\UpdateChecklistItemRequest;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TaskChecklistController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        Gate::authorize('access-project', $task->project);

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => ['items' => $task->checklistItems()->orderBy('position')->get()],
        ]);
    }

    public function store(StoreChecklistItemRequest $request, Task $task): JsonResponse
    {
        $position = $task->checklistItems()->max('position');

        $item = TaskChecklistItem::create([
            'task_id' => $task->id,
            'description' => $request->description,
            'is_done' => false,
            'position' => $position === null ? 0 : $position + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Item adicionado ao checklist.',
            'data' => ['item' => $item],
        ], 201);
    }

    public function update(UpdateChecklistItemRequest $request, TaskChecklistItem $item): JsonResponse
    {
        $item->update($request->only(['is_done', 'description']));

        return response()->json([
            'status' => 'success',
            'message' => 'Item do checklist atualizado.',
            'data' => ['item' => $item->fresh()],
        ]);
    }

    public function destroy(TaskChecklistItem $item): JsonResponse
    {
        Gate::authorize('access-project', $item->task->project);

        $item->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Item removido do checklist.',
            'data' => null,
        ]);
    }
}
```

- [ ] **Step 3: Wire the routes**

In `routes/web.php`, add the import:
```php
use App\Http\Controllers\TaskChecklistController;
```
Change:
```php
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');

            Route::middleware(['role:admin,manager'])->group(function () {
```
to:
```php
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');
            Route::get('/{task}/checklist', [TaskChecklistController::class, 'index'])->name('checklist.index');
            Route::post('/{task}/checklist', [TaskChecklistController::class, 'store'])->name('checklist.store');
            Route::patch('/checklist/{item}', [TaskChecklistController::class, 'update'])->name('checklist.update');
            Route::delete('/checklist/{item}', [TaskChecklistController::class, 'destroy'])->name('checklist.destroy');

            Route::middleware(['role:admin,manager'])->group(function () {
```

- [ ] **Step 4: Write the failing tests**

`tests/Feature/TaskChecklistControllerTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklistItem;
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
}
```

- [ ] **Step 5: Run it**

Run: `php artisan test --filter=TaskChecklistControllerTest`
Expected: `5 passed`.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/StoreChecklistItemRequest.php app/Http/Requests/UpdateChecklistItemRequest.php app/Http/Controllers/TaskChecklistController.php routes/web.php tests/Feature/TaskChecklistControllerTest.php
git commit -m "Add checklist CRUD endpoints for Kanban cards"
```

---

### Task 7: Quick task creation from a column

**Files:**
- Create: `app/Http/Requests/StoreQuickTaskRequest.php`
- Modify: `app/Http/Controllers/TaskBoardController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TaskQuickStoreTest.php`

**Interfaces:**
- Consumes: `TaskBoardController` (Task 4), `access-project` Gate (Task 2).
- Produces: route `tasks.quick-store`. Response `data.task` includes `employee`/`contentType` relations loaded, matching the shape Task 9's `handleTaskCreated` expects to append to a column.

- [ ] **Step 1: Create `StoreQuickTaskRequest`**

`app/Http/Requests/StoreQuickTaskRequest.php`:
```php
<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreQuickTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $project = Project::find($this->project_id);

        return $project && Gate::allows('access-project', $project);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'column_id' => [
                'required',
                Rule::exists('task_columns', 'id')->where('project_id', $this->project_id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'exists:employees,id'],
            'content_type_id' => ['required', 'exists:content_types,id'],
        ];
    }
}
```

- [ ] **Step 2: Add `quickStore` to `TaskBoardController`**

Change the top of `app/Http/Controllers/TaskBoardController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\TaskColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskBoardController extends Controller
{
    private const DEFAULT_COLUMNS = ['A Fazer', 'Em Progresso', 'Em Revisão', 'Aprovado'];

    public function index(): View
```
to:
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuickTaskRequest;
use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskBoardController extends Controller
{
    private const DEFAULT_COLUMNS = ['A Fazer', 'Em Progresso', 'Em Revisão', 'Aprovado'];

    public function quickStore(StoreQuickTaskRequest $request): JsonResponse
    {
        $position = Task::where('column_id', $request->column_id)->max('position');

        $task = Task::create([
            'project_id' => $request->project_id,
            'column_id' => $request->column_id,
            'employee_id' => $request->employee_id,
            'title' => $request->title,
            'content_type_id' => $request->content_type_id,
            'client_approval_status' => 'Pendente',
            'position' => $position === null ? 0 : $position + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Tarefa criada com sucesso.',
            'data' => ['task' => $task->fresh(['employee', 'contentType'])],
        ], 201);
    }

    public function index(): View
```

- [ ] **Step 3: Wire the route**

In `routes/web.php`, change:
```php
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');
```
to:
```php
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');
            Route::post('/quick', [TaskBoardController::class, 'quickStore'])->name('quick-store');
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');
```

- [ ] **Step 4: Write the failing tests**

`tests/Feature/TaskQuickStoreTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\Employee;
use App\Models\Project;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskQuickStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_quick_create_a_task_in_a_column(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'project_id' => $project->id,
            'column_id' => $column->id,
            'title' => 'Nova tarefa',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Nova tarefa',
            'column_id' => $column->id,
            'project_id' => $project->id,
        ]);
    }

    public function test_employee_without_access_to_the_project_cannot_quick_create(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $project = Project::factory()->create();
        $column = TaskColumn::create(['project_id' => $project->id, 'title' => 'A Fazer', 'position' => 0]);

        $response = $this->actingAs($designer)->postJson(route('tasks.quick-store'), [
            'project_id' => $project->id,
            'column_id' => $column->id,
            'title' => 'Nova tarefa',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertForbidden()->assertJsonPath('status', 'error');
    }
}
```

- [ ] **Step 5: Run it**

Run: `php artisan test --filter=TaskQuickStoreTest`
Expected: `2 passed`.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/StoreQuickTaskRequest.php app/Http/Controllers/TaskBoardController.php routes/web.php tests/Feature/TaskQuickStoreTest.php
git commit -m "Add quick task creation from a Kanban column"
```

---

### Task 8: React island front-end infrastructure

**Files:**
- Modify: `package.json` (via `npm install`)
- Modify: `vite.config.js`
- Modify: `tailwind.config.js`
- Modify: `resources/js/bootstrap.js`
- Modify: `resources/views/layouts/app.blade.php`
- Create: `resources/js/islands/mount.jsx`
- Create: `resources/js/islands/registry.js`
- Create: `resources/js/islands/kanban/KanbanBoard.jsx` (minimal stub — Task 9 replaces it with the full component)

**Interfaces:**
- Consumes: none.
- Produces: the generic `[data-react-island]` mounting convention that Task 11's `board.blade.php` uses; the `registry.js` map that Task 9 fills in; the axios CSRF header used by every `kanban/api.js` call (Task 9).

- [ ] **Step 1: Install the new dependencies**

Run: `npm install --save-dev react react-dom @vitejs/plugin-react @dnd-kit/core @dnd-kit/sortable @dnd-kit/utilities`
Expected: exit code 0, `package.json`'s `devDependencies` now lists all 6 packages.

- [ ] **Step 2: Update `vite.config.js`**

Change:
```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
```
to:
```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/islands/mount.jsx',
            ],
            refresh: true,
        }),
        react(),
    ],
});
```

- [ ] **Step 3: Make Tailwind scan the new `.jsx` files**

Change:
```js
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
```
to:
```js
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],
```

- [ ] **Step 4: Configure the CSRF header once, globally**

Change `resources/js/bootstrap.js`:
```js
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
```
to:
```js
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
```

- [ ] **Step 5: Add a scripts stack to the shell layout**

In `resources/views/layouts/app.blade.php`, change the very end of the file:
```html
    applySidebar();
</script>

</body>
</html>
```
to:
```html
    applySidebar();
</script>

@stack('scripts')
</body>
</html>
```

- [ ] **Step 6: Create the island-mounting runtime**

`resources/js/islands/mount.jsx`:
```jsx
import { createRoot } from 'react-dom/client';
import { registry } from './registry';

document.querySelectorAll('[data-react-island]').forEach(async (el) => {
    const name = el.dataset.reactIsland;
    const loader = registry[name];

    if (!loader) {
        console.error(`React island "${name}" não está registrado em registry.js`);
        return;
    }

    const props = el.dataset.initialProps ? JSON.parse(el.dataset.initialProps) : {};
    const { default: Component } = await loader();

    createRoot(el).render(<Component {...props} />);
});
```

`resources/js/islands/registry.js`:
```js
export const registry = {
    KanbanBoard: () => import('./kanban/KanbanBoard.jsx'),
};
```

`resources/js/islands/kanban/KanbanBoard.jsx` (stub; Task 9 replaces this file entirely):
```jsx
export default function KanbanBoard() {
    return <div>Kanban carregando…</div>;
}
```

- [ ] **Step 7: Verify it builds**

Run: `npm run build`
Expected: exit code 0; output lists a new chunk for `resources/js/islands/mount.jsx` alongside the existing `app.js`/`app.css` entries.

- [ ] **Step 8: Commit**

```bash
git add package.json package-lock.json vite.config.js tailwind.config.js resources/js/bootstrap.js resources/views/layouts/app.blade.php resources/js/islands
git commit -m "Add React island mounting infrastructure and drag-and-drop dependencies"
```

---

### Task 9: KanbanBoard, Column, and TaskCard components (drag-and-drop)

**Files:**
- Create: `resources/js/islands/kanban/api.js`
- Create: `resources/js/islands/kanban/TaskCard.jsx`
- Create: `resources/js/islands/kanban/Column.jsx`
- Rewrite: `resources/js/islands/kanban/KanbanBoard.jsx` (replaces the Task 8 stub)

**Interfaces:**
- Consumes: `PATCH /tasks/{id}/move`, `POST /tasks/quick`, `POST/PATCH/DELETE /tasks/columns[/…]` (Tasks 5, 7, 3); board payload shape from Task 4 (`project`, `columns[].tasks[]`, `employees`, `content_types`, `is_admin_or_manager`).
- Produces: `KanbanBoard` component (default export, props = the board payload) — this is what `registry.js` (Task 8) resolves and `mount.jsx` renders. `onOpenTask` callback wired up here is consumed by `TaskModal` in Task 10. This task also gives admin/manager a working UI for the column CRUD endpoints built in Task 3 (create/rename/delete column) — those endpoints had no consumer until now.

There is no JS test runner in this project (no vitest/jest configured) — verification here is `npm run build` succeeding; behavioral verification happens in Task 12's manual end-to-end pass.

- [ ] **Step 1: Create the API client**

`resources/js/islands/kanban/api.js`:
```js
import axios from 'axios';

export function moveTask(taskId, columnId, position) {
    return axios.patch(`/tasks/${taskId}/move`, { column_id: columnId, position });
}

export function quickCreateTask(payload) {
    return axios.post('/tasks/quick', payload);
}

export function getChecklist(taskId) {
    return axios.get(`/tasks/${taskId}/checklist`);
}

export function addChecklistItem(taskId, description) {
    return axios.post(`/tasks/${taskId}/checklist`, { description });
}

export function updateChecklistItem(itemId, payload) {
    return axios.patch(`/tasks/checklist/${itemId}`, payload);
}

export function deleteChecklistItem(itemId) {
    return axios.delete(`/tasks/checklist/${itemId}`);
}

export function createColumn(projectId, title) {
    return axios.post('/tasks/columns', { project_id: projectId, title });
}

export function renameColumn(columnId, title) {
    return axios.patch(`/tasks/columns/${columnId}`, { title });
}

export function deleteColumn(columnId) {
    return axios.delete(`/tasks/columns/${columnId}`);
}
```

- [ ] **Step 2: Create `TaskCard`**

`resources/js/islands/kanban/TaskCard.jsx`:
```jsx
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

export default function TaskCard({ task, onOpen }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
        id: task.id,
        disabled: !task.can_edit,
    });

    const style = {
        transform: CSS.Transform.toString(transform),
        transition,
        opacity: isDragging ? 0.5 : 1,
    };

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...attributes}
            {...listeners}
            onClick={() => onOpen(task)}
            className="bg-white rounded-lg shadow p-3 mb-2 cursor-pointer"
        >
            <p className="font-semibold text-sm text-gray-800">{task.title}</p>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
```

- [ ] **Step 3: Create `Column`**

`resources/js/islands/kanban/Column.jsx`:
```jsx
import { useState } from 'react';
import { SortableContext, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { useDroppable } from '@dnd-kit/core';
import TaskCard from './TaskCard.jsx';
import { quickCreateTask, renameColumn, deleteColumn } from './api.js';

export default function Column({ column, project, employees, contentTypes, isAdminOrManager, onOpenTask, onTaskCreated, onColumnRenamed, onColumnDeleted }) {
    const [showForm, setShowForm] = useState(false);
    const [title, setTitle] = useState('');
    const [employeeId, setEmployeeId] = useState(employees[0]?.id ?? '');
    const [contentTypeId, setContentTypeId] = useState(contentTypes[0]?.id ?? '');
    const [editingTitle, setEditingTitle] = useState(false);
    const [columnTitle, setColumnTitle] = useState(column.title);
    const { setNodeRef } = useDroppable({ id: `column-${column.id}`, data: { columnId: column.id } });

    async function handleCreate(e) {
        e.preventDefault();
        const response = await quickCreateTask({
            project_id: project.id,
            column_id: column.id,
            title,
            employee_id: employeeId,
            content_type_id: contentTypeId,
        });
        onTaskCreated(column.id, response.data.data.task);
        setTitle('');
        setShowForm(false);
    }

    async function handleRename(e) {
        e.preventDefault();
        const response = await renameColumn(column.id, columnTitle);
        onColumnRenamed(column.id, response.data.data.column.title);
        setEditingTitle(false);
    }

    async function handleDelete() {
        if (column.tasks.length > 0) {
            alert('Só é possível apagar colunas vazias.');
            return;
        }
        if (!confirm(`Apagar a coluna "${column.title}"?`)) return;
        await deleteColumn(column.id);
        onColumnDeleted(column.id);
    }

    return (
        <div className="bg-brand-beige rounded-lg p-3 w-72 flex-shrink-0">
            <div className="flex items-center justify-between mb-2">
                {editingTitle ? (
                    <form onSubmit={handleRename} className="flex-1">
                        <input
                            className="w-full text-sm font-display rounded border-gray-300"
                            value={columnTitle}
                            onChange={(e) => setColumnTitle(e.target.value)}
                            onBlur={handleRename}
                            autoFocus
                        />
                    </form>
                ) : (
                    <h3
                        className={`font-display text-sm ${isAdminOrManager ? 'cursor-pointer' : ''}`}
                        onClick={() => isAdminOrManager && setEditingTitle(true)}
                    >
                        {column.title}
                    </h3>
                )}
                {isAdminOrManager && (
                    <button onClick={handleDelete} className="text-xs text-red-500" title="Apagar coluna">×</button>
                )}
            </div>

            <SortableContext items={column.tasks.map((t) => t.id)} strategy={verticalListSortingStrategy}>
                <div ref={setNodeRef}>
                    {column.tasks.map((task) => (
                        <TaskCard key={task.id} task={task} onOpen={onOpenTask} />
                    ))}
                </div>
            </SortableContext>

            {showForm ? (
                <form onSubmit={handleCreate} className="mt-2 space-y-1">
                    <input
                        className="w-full text-sm rounded border-gray-300"
                        placeholder="Título da tarefa"
                        value={title}
                        onChange={(e) => setTitle(e.target.value)}
                        required
                    />
                    <select className="w-full text-sm rounded border-gray-300" value={employeeId} onChange={(e) => setEmployeeId(e.target.value)}>
                        {employees.map((emp) => (
                            <option key={emp.id} value={emp.id}>{emp.name}</option>
                        ))}
                    </select>
                    <select className="w-full text-sm rounded border-gray-300" value={contentTypeId} onChange={(e) => setContentTypeId(e.target.value)}>
                        {contentTypes.map((ct) => (
                            <option key={ct.id} value={ct.id}>{ct.name}</option>
                        ))}
                    </select>
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>
            ) : (
                <button onClick={() => setShowForm(true)} className="text-xs text-gray-500 mt-2">+ nova tarefa</button>
            )}
        </div>
    );
}
```

- [ ] **Step 4: Rewrite `KanbanBoard`**

`resources/js/islands/kanban/KanbanBoard.jsx` (replaces the Task 8 stub entirely):
```jsx
import { useState } from 'react';
import { DndContext, closestCenter } from '@dnd-kit/core';
import Column from './Column.jsx';
import { createColumn, moveTask } from './api.js';

export default function KanbanBoard({ project, columns: initialColumns, employees, content_types: contentTypes, is_admin_or_manager: isAdminOrManager }) {
    const [columns, setColumns] = useState(initialColumns);
    const [openTask, setOpenTask] = useState(null);
    const [newColumnTitle, setNewColumnTitle] = useState('');

    function findColumnOfTask(taskId) {
        return columns.find((col) => col.tasks.some((t) => t.id === taskId));
    }

    async function handleDragEnd(event) {
        const { active, over } = event;
        if (!over) return;

        const sourceColumn = findColumnOfTask(active.id);
        const overColumnId = over.data.current?.columnId ?? findColumnOfTask(over.id)?.id;
        const targetColumn = columns.find((col) => col.id === overColumnId);
        if (!sourceColumn || !targetColumn) return;

        const task = sourceColumn.tasks.find((t) => t.id === active.id);
        const withoutTask = targetColumn.tasks.filter((t) => t.id !== active.id);
        const overIndex = withoutTask.findIndex((t) => t.id === over.id);
        const targetPosition = overIndex === -1 ? withoutTask.length : overIndex;

        const previousColumns = columns;

        setColumns((cols) => cols.map((col) => {
            if (col.id === sourceColumn.id) {
                return { ...col, tasks: col.tasks.filter((t) => t.id !== active.id) };
            }
            if (col.id === targetColumn.id) {
                const next = [...withoutTask];
                next.splice(targetPosition, 0, task);
                return { ...col, tasks: next };
            }
            return col;
        }));

        try {
            await moveTask(task.id, targetColumn.id, targetPosition);
        } catch (error) {
            setColumns(previousColumns);
        }
    }

    function handleTaskCreated(columnId, task) {
        setColumns((cols) => cols.map((col) => (
            col.id === columnId ? { ...col, tasks: [...col.tasks, task] } : col
        )));
    }

    function handleColumnRenamed(columnId, title) {
        setColumns((cols) => cols.map((col) => (col.id === columnId ? { ...col, title } : col)));
    }

    function handleColumnDeleted(columnId) {
        setColumns((cols) => cols.filter((col) => col.id !== columnId));
    }

    async function handleCreateColumn(e) {
        e.preventDefault();
        if (!newColumnTitle.trim()) return;
        const response = await createColumn(project.id, newColumnTitle);
        setColumns((cols) => [...cols, { ...response.data.data.column, tasks: [] }]);
        setNewColumnTitle('');
    }

    return (
        <div>
            {isAdminOrManager && (
                <form onSubmit={handleCreateColumn} className="flex gap-2 px-4 pt-4">
                    <input
                        className="text-sm rounded border-gray-300"
                        placeholder="Nova coluna"
                        value={newColumnTitle}
                        onChange={(e) => setNewColumnTitle(e.target.value)}
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">+ nova coluna</button>
                </form>
            )}

            <DndContext collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
                <div className="flex gap-4 overflow-x-auto p-4">
                    {columns.map((column) => (
                        <Column
                            key={column.id}
                            column={column}
                            project={project}
                            employees={employees}
                            contentTypes={contentTypes}
                            isAdminOrManager={isAdminOrManager}
                            onOpenTask={setOpenTask}
                            onTaskCreated={handleTaskCreated}
                            onColumnRenamed={handleColumnRenamed}
                            onColumnDeleted={handleColumnDeleted}
                        />
                    ))}
                </div>
            </DndContext>
        </div>
    );
}
```

(`openTask`/`setOpenTask` state and the modal render are wired in Task 10, which adds `TaskModal` back into this file.)

- [ ] **Step 5: Verify it builds**

Run: `npm run build`
Expected: exit code 0, no unresolved-import errors.

- [ ] **Step 6: Commit**

```bash
git add resources/js/islands/kanban/api.js resources/js/islands/kanban/TaskCard.jsx resources/js/islands/kanban/Column.jsx resources/js/islands/kanban/KanbanBoard.jsx
git commit -m "Add Kanban board, column, and card React components with drag-and-drop"
```

---

### Task 10: Checklist modal

**Files:**
- Create: `resources/js/islands/kanban/TaskModal.jsx`
- Modify: `resources/js/islands/kanban/KanbanBoard.jsx`

**Interfaces:**
- Consumes: `GET/POST/PATCH/DELETE /tasks/{id}/checklist[/…]` (`api.js`, Task 9); `openTask`/`setOpenTask` state already present in `KanbanBoard` (Task 9).
- Produces: none (leaf UI component for this plan).

- [ ] **Step 1: Create `TaskModal`**

`resources/js/islands/kanban/TaskModal.jsx`:
```jsx
import { useEffect, useState } from 'react';
import { addChecklistItem, deleteChecklistItem, getChecklist, updateChecklistItem } from './api.js';

export default function TaskModal({ task, onClose }) {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [newItem, setNewItem] = useState('');

    useEffect(() => {
        getChecklist(task.id).then((response) => {
            setItems(response.data.data.items);
            setLoading(false);
        });
    }, [task.id]);

    async function handleAdd(e) {
        e.preventDefault();
        if (!newItem.trim()) return;
        const response = await addChecklistItem(task.id, newItem);
        setItems((prev) => [...prev, response.data.data.item]);
        setNewItem('');
    }

    async function handleToggle(item) {
        const response = await updateChecklistItem(item.id, { is_done: !item.is_done });
        setItems((prev) => prev.map((i) => (i.id === item.id ? response.data.data.item : i)));
    }

    async function handleDelete(item) {
        await deleteChecklistItem(item.id);
        setItems((prev) => prev.filter((i) => i.id !== item.id));
    }

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50" onClick={onClose}>
            <div className="bg-white rounded-lg p-6 w-full max-w-md" onClick={(e) => e.stopPropagation()}>
                <h2 className="font-display text-lg mb-2">{task.title}</h2>
                <a href={`/tasks/${task.id}/edit`} className="text-xs text-brand-purple">Editar tarefa completa</a>

                {loading ? (
                    <p className="text-sm text-gray-400 mt-4">Carregando checklist…</p>
                ) : (
                    <ul className="mt-4 space-y-1">
                        {items.map((item) => (
                            <li key={item.id} className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={item.is_done} onChange={() => handleToggle(item)} />
                                <span className={item.is_done ? 'line-through text-gray-400' : ''}>{item.description}</span>
                                <button onClick={() => handleDelete(item)} className="text-xs text-red-500 ml-auto">remover</button>
                            </li>
                        ))}
                    </ul>
                )}

                <form onSubmit={handleAdd} className="mt-3 flex gap-2">
                    <input
                        className="flex-1 text-sm rounded border-gray-300"
                        placeholder="Novo item do checklist"
                        value={newItem}
                        onChange={(e) => setNewItem(e.target.value)}
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>

                <button onClick={onClose} className="mt-4 text-xs text-gray-500">Fechar</button>
            </div>
        </div>
    );
}
```

- [ ] **Step 2: Wire it into `KanbanBoard`**

In `resources/js/islands/kanban/KanbanBoard.jsx`, change:
```jsx
import { useState } from 'react';
import { DndContext, closestCenter } from '@dnd-kit/core';
import Column from './Column.jsx';
import { createColumn, moveTask } from './api.js';
```
to:
```jsx
import { useState } from 'react';
import { DndContext, closestCenter } from '@dnd-kit/core';
import Column from './Column.jsx';
import TaskModal from './TaskModal.jsx';
import { createColumn, moveTask } from './api.js';
```
and change the final `return`:
```jsx
    return (
        <div>
            {isAdminOrManager && (
                <form onSubmit={handleCreateColumn} className="flex gap-2 px-4 pt-4">
                    <input
                        className="text-sm rounded border-gray-300"
                        placeholder="Nova coluna"
                        value={newColumnTitle}
                        onChange={(e) => setNewColumnTitle(e.target.value)}
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">+ nova coluna</button>
                </form>
            )}

            <DndContext collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
                <div className="flex gap-4 overflow-x-auto p-4">
                    {columns.map((column) => (
                        <Column
                            key={column.id}
                            column={column}
                            project={project}
                            employees={employees}
                            contentTypes={contentTypes}
                            isAdminOrManager={isAdminOrManager}
                            onOpenTask={setOpenTask}
                            onTaskCreated={handleTaskCreated}
                            onColumnRenamed={handleColumnRenamed}
                            onColumnDeleted={handleColumnDeleted}
                        />
                    ))}
                </div>
            </DndContext>
        </div>
    );
}
```
to:
```jsx
    return (
        <div>
            {isAdminOrManager && (
                <form onSubmit={handleCreateColumn} className="flex gap-2 px-4 pt-4">
                    <input
                        className="text-sm rounded border-gray-300"
                        placeholder="Nova coluna"
                        value={newColumnTitle}
                        onChange={(e) => setNewColumnTitle(e.target.value)}
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">+ nova coluna</button>
                </form>
            )}

            <DndContext collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
                <div className="flex gap-4 overflow-x-auto p-4">
                    {columns.map((column) => (
                        <Column
                            key={column.id}
                            column={column}
                            project={project}
                            employees={employees}
                            contentTypes={contentTypes}
                            isAdminOrManager={isAdminOrManager}
                            onOpenTask={setOpenTask}
                            onTaskCreated={handleTaskCreated}
                            onColumnRenamed={handleColumnRenamed}
                            onColumnDeleted={handleColumnDeleted}
                        />
                    ))}
                </div>
            </DndContext>

            {openTask && (
                <TaskModal task={openTask} onClose={() => setOpenTask(null)} />
            )}
        </div>
    );
}
```

- [ ] **Step 3: Verify it builds**

Run: `npm run build`
Expected: exit code 0.

- [ ] **Step 4: Commit**

```bash
git add resources/js/islands/kanban/TaskModal.jsx resources/js/islands/kanban/KanbanBoard.jsx
git commit -m "Add checklist modal to Kanban cards"
```

---

### Task 11: Wire the React island into the board page

**Files:**
- Rewrite: `resources/views/tasks/board.blade.php`

**Interfaces:**
- Consumes: `$boardData` (Task 4), `resources/js/islands/mount.jsx` (Task 8), `KanbanBoard` component (Tasks 9-10).
- Produces: none (final integration point).

- [ ] **Step 1: Replace the stub body with the mount point**

Change `resources/views/tasks/board.blade.php`:
```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">
        <p class="text-gray-400">Quadro em construção.</p>
    </div>
</x-app-layout>
```
to:
```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>

    <div
        data-react-island="KanbanBoard"
        data-initial-props="{{ json_encode($boardData) }}"
    ></div>

    @push('scripts')
        @vite(['resources/js/islands/mount.jsx'])
    @endpush
</x-app-layout>
```

- [ ] **Step 2: Confirm the board tests still pass with the new view**

Run: `php artisan test --filter=TaskBoardControllerTest`
Expected: `4 passed` (unchanged from Task 4 — this step only confirms the new view doesn't break server-side rendering).

- [ ] **Step 3: Build the front-end**

Run: `npm run build`
Expected: exit code 0.

- [ ] **Step 4: Commit**

```bash
git add resources/views/tasks/board.blade.php
git commit -m "Mount the KanbanBoard React island on the board page"
```

---

### Task 12: Manual end-to-end verification

**Files:** none (verification-only task).

**Interfaces:**
- Consumes: the fully wired feature from Tasks 0-11.
- Produces: sign-off that the Kanban board works end-to-end in a real browser (drag-and-drop and modal interactions have no automated coverage in this plan).

- [ ] **Step 1: Run the full test suite**

Run: `php artisan test`
Expected: all tests pass (existing Auth/Profile tests now run against `sgt_testing` MySQL instead of the missing SQLite driver, plus every test added in Tasks 0-7).

- [ ] **Step 2: Start the app and log in**

Use whatever local flow this project already uses to serve the app (dev server + `npm run dev` or `npm run build` output) and log in as a seeded employee.

- [ ] **Step 3: Open a project's board for the first time**

Navigate to `/tasks`, pick a project that has existing tasks but no columns yet. Confirm:
- The 4 default columns appear (`A Fazer`, `Em Progresso`, `Em Revisão`, `Aprovado`).
- Pre-existing tasks for that project show up under `A Fazer`.

- [ ] **Step 4: Drag a card between columns**

Drag a card from one column to another. Confirm the card visually moves, and after a page reload it's still in the new column (persisted via the `/move` endpoint).

- [ ] **Step 5: Create a task from a column**

Use the "+ nova tarefa" mini-form in a column footer. Confirm the new card appears in that column without a page reload.

- [ ] **Step 6: Use the checklist**

Click a card to open its modal, add a checklist item, toggle it done, then remove it. Confirm the card's "`X/Y itens`" summary updates after closing the modal and reopening it (or after a reload).

- [ ] **Step 7: Manage columns as admin/manager**

Using the "+ nova coluna" form, create a column. Click its title to rename it inline. Try deleting a column that still has cards (confirm it's blocked with the "só é possível apagar colunas vazias" message) and then delete an empty one (confirm it disappears). Log in as a non-admin/manager employee and confirm the "+ nova coluna" form and the column delete button are not shown.

- [ ] **Step 8: Confirm access restrictions**

Log in as a non-admin employee with no task on some project and confirm `/tasks/board/{that project}` is denied (403). Log in as that same employee on a project where they do have a task, and confirm they can see all cards but cannot drag a card assigned to someone else.

- [ ] **Step 9: Report back**

Note any UX rough edges found (e.g., drag-and-drop feel, modal loading state) — this plan does not block on polish issues found here, but they should be written down for a follow-up.
