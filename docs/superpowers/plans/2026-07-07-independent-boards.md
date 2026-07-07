# Quadros Independentes + Botão Voltar + Limpeza de Tabelas Mortas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a "← Voltar" link to the Kanban board page, let admin/manager create standalone Kanban boards not tied to any client project (shown in a growing grid below the project grid on `/tasks`), and remove two confirmed-dead tables (`task_time_estimates`, `users`) plus a small dead-code line in `TaskController::update()`.

**Architecture:** A new `Board` model/table represents a standalone Kanban board, fully decoupled from `Project`/`Client` so it never leaks into financial/agenda/dashboard reports. The existing `TaskColumn`/`Task`/`TaskChecklistItem` infrastructure (columns, drag-and-drop, checklist, quick-create) is generalized — not duplicated — to work against either a `project_id` or a `board_id`. Tasks on a standalone board have simplified fields (no content type, no client-approval flow) by making `tasks.content_type_id` and `tasks.project_id` nullable.

**Tech Stack:** Laravel 13 (PHP), Blade + Alpine.js for server-rendered pages, React (dnd-kit) for the Kanban island, PHPUnit feature tests with `RefreshDatabase`.

## Global Constraints

- All JSON API responses use the envelope `{status, message, data}` (see `app/Http/Requests/JsonFormRequest.php`) — every new/modified controller action must follow this.
- UI copy is in Portuguese, matching the existing tone ("Voltar", "Criar quadro", "Quadros Independentes").
- No DB check constraints — "exactly one of project_id/board_id" is enforced in Form Requests, matching the project's existing style (no constraints beyond FKs anywhere else in the schema).
- Colors are stored as 7-char hex strings validated with `regex:/^#[0-9A-Fa-f]{6}$/`, matching `task_columns.color`.
- Structural mutations (create/rename/delete columns, create/rename/delete boards) are restricted to `role:admin,manager` via route middleware — do not introduce a new Gate for this, reuse the existing middleware group pattern.
- Every new migration must have a working, reversible `down()`.

---

### Task 1: Remove dead `TaskTimeEstimate` code

The audit found `TaskTimeEstimate` (model, controller, seeder, view, table) has zero real usage — no route was ever registered for `TaskTimeEstimateController`, and it's fully superseded by `ContentType`/`content_types`.

**Files:**
- Delete: `app/Models/TaskTimeEstimate.php`
- Delete: `app/Http/Controllers/TaskTimeEstimateController.php`
- Delete: `database/seeders/TaskTimeEstimateSeeder.php`
- Delete: `resources/views/productivity/estimates.blade.php`
- Modify: `routes/web.php:13` (remove the `use App\Http\Controllers\TaskTimeEstimateController;` line)
- Create: `database/migrations/2026_07_07_140000_drop_task_time_estimates_table.php`
- Test: `tests/Feature/DatabaseCleanupTest.php`

**Interfaces:**
- Produces: `tests/Feature/DatabaseCleanupTest.php` (extended by Task 2 with a second assertion).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/DatabaseCleanupTest.php`:

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_time_estimates_table_no_longer_exists(): void
    {
        $this->assertFalse(Schema::hasTable('task_time_estimates'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_task_time_estimates_table_no_longer_exists`
Expected: FAIL — `task_time_estimates` table still exists.

- [ ] **Step 3: Delete the dead files**

```bash
rm app/Models/TaskTimeEstimate.php
rm app/Http/Controllers/TaskTimeEstimateController.php
rm database/seeders/TaskTimeEstimateSeeder.php
rm resources/views/productivity/estimates.blade.php
```

- [ ] **Step 4: Remove the orphaned import in `routes/web.php`**

Delete this line (currently line 13):
```php
use App\Http\Controllers\TaskTimeEstimateController;
```

- [ ] **Step 5: Create the drop-table migration**

Create `database/migrations/2026_07_07_140000_drop_task_time_estimates_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('task_time_estimates');
    }

    public function down(): void
    {
        Schema::create('task_time_estimates', function (Blueprint $table) {
            $table->id();
            $table->string('content_type');
            $table->unsignedInteger('estimated_hours');
            $table->timestamps();
        });
    }
};
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=test_task_time_estimates_table_no_longer_exists`
Expected: PASS

- [ ] **Step 7: Run the full suite to confirm nothing referenced the deleted files**

Run: `php artisan test`
Expected: PASS (no autoload/class-not-found errors)

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "Remove dead TaskTimeEstimate model, controller, seeder, view and table"
```

---

### Task 2: Drop the unused `users` table

`users` is leftover Breeze scaffolding — auth runs entirely on `Employee`/`employees` (`config/auth.php` provider `users` maps to `Employee::class`, not the `users` table). `password_reset_tokens` and `sessions` (created in the same original migration) stay untouched; `sessions.user_id` has no FK constraint to `users`, so dropping it is safe.

**Files:**
- Create: `database/migrations/2026_07_07_140100_drop_users_table.php`
- Modify: `tests/Feature/DatabaseCleanupTest.php` (add assertion)

**Interfaces:**
- Consumes: `tests/Feature/DatabaseCleanupTest.php` from Task 1.

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/DatabaseCleanupTest.php`:

```php
    public function test_users_table_no_longer_exists(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_password_reset_tokens_and_sessions_tables_still_exist(): void
    {
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertTrue(Schema::hasTable('sessions'));
    }
```

- [ ] **Step 2: Run test to verify the new assertion fails**

Run: `php artisan test --filter=test_users_table_no_longer_exists`
Expected: FAIL — `users` table still exists.

- [ ] **Step 3: Create the drop-table migration**

Create `database/migrations/2026_07_07_140100_drop_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('users');
    }

    public function down(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }
};
```

- [ ] **Step 4: Run the full `DatabaseCleanupTest` file**

Run: `php artisan test tests/Feature/DatabaseCleanupTest.php`
Expected: PASS (all 3 assertions)

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_07_07_140100_drop_users_table.php tests/Feature/DatabaseCleanupTest.php
git commit -m "Drop the unused users table (auth runs on Employee, not User)"
```

---

### Task 3: Fix the dead `content_type` write in `TaskController::update()`

`TaskController::update()` (around line 100) still writes `'content_type' => $request->content_type` — a column that was dropped in `2026_06_21_062254_convert_tasks_content_type_to_fk.php`. `content_type` isn't in `Task::$fillable`, so today it's a silent no-op, not a crash. This task deletes the dead line and adds the first-ever regression test for `TaskController::update()` (it currently has zero coverage).

**Files:**
- Modify: `app/Http/Controllers/TaskController.php:90-102`
- Test: `tests/Feature/TaskControllerUpdateTest.php`

- [ ] **Step 1: Write the characterization test**

Create `tests/Feature/TaskControllerUpdateTest.php`:

```php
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
```

- [ ] **Step 2: Run test to verify it already passes**

Run: `php artisan test --filter=test_admin_can_update_a_task`
Expected: PASS — the dead line is a no-op today (Eloquent's mass-assignment guard silently drops the unknown `content_type` key), so this is a safety-net test, not a red/green bug fix. It locks in current behavior before we touch the method.

- [ ] **Step 3: Remove the dead line**

In `app/Http/Controllers/TaskController.php`, inside `update()`, delete this line from the `$task->update([...])` array:

```php
    'content_type'          => $request->content_type,
```

- [ ] **Step 4: Run test to verify it still passes**

Run: `php artisan test --filter=test_admin_can_update_a_task`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/TaskController.php tests/Feature/TaskControllerUpdateTest.php
git commit -m "Remove dead content_type write in TaskController::update and add regression test"
```

---

### Task 4: Add the "← Voltar" back link to the Kanban board page

`resources/views/tasks/board.blade.php` has no way back to `/tasks` today. This task also generalizes the header to read the title from either `boardData.project.title` or `boardData.board.name`, so Task 10's `BoardController` can reuse this same view unmodified.

**Files:**
- Modify: `resources/views/tasks/board.blade.php`
- Modify: `tests/Feature/TaskBoardControllerTest.php` (add test)

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/TaskBoardControllerTest.php`:

```php
    public function test_board_page_shows_a_back_link_to_the_tasks_index(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->get(route('tasks.board', $project));

        $response->assertOk();
        $response->assertSee('Voltar');
        $response->assertSee(route('tasks.index'), false);
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_board_page_shows_a_back_link_to_the_tasks_index`
Expected: FAIL — no "Voltar" text on the page.

- [ ] **Step 3: Update the header in `tasks/board.blade.php`**

Replace the `<x-slot name="header">` block:

```blade
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>
```

with:

```blade
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('tasks.index') }}" class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $boardData['project']['title'] ?? $boardData['board']['name'] }}
            </h2>
        </div>
    </x-slot>
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=test_board_page_shows_a_back_link_to_the_tasks_index`
Expected: PASS

- [ ] **Step 5: Run the full `TaskBoardControllerTest` file to confirm no regression**

Run: `php artisan test tests/Feature/TaskBoardControllerTest.php`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add resources/views/tasks/board.blade.php tests/Feature/TaskBoardControllerTest.php
git commit -m "Add back link to the Kanban board page and generalize its title"
```

---

### Task 5: Create the `Board` model and `boards` table

**Files:**
- Create: `database/migrations/2026_07_07_140300_create_boards_table.php`
- Create: `app/Models/Board.php`
- Test: `tests/Feature/BoardTest.php`

**Interfaces:**
- Produces: `Board` model with `fillable = ['name', 'color', 'created_by']`, `columns()` (hasMany `TaskColumn`), `creator()` (belongsTo `Employee`). Used by Task 6 (`TaskColumn::board()`), Task 10 (`BoardController`), Task 14 (`tasks/index.blade.php`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/BoardTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_can_be_created_without_a_creator(): void
    {
        $board = Board::create(['name' => 'Quadro sem dono', 'color' => '#5b3df0']);

        $this->assertDatabaseHas('boards', ['name' => 'Quadro sem dono', 'color' => '#5b3df0']);
        $this->assertNull($board->creator);
    }

    public function test_board_belongs_to_its_creator(): void
    {
        $employee = Employee::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0', 'created_by' => $employee->id]);

        $this->assertTrue($board->creator->is($employee));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: FAIL — `App\Models\Board` doesn't exist / `boards` table doesn't exist.

- [ ] **Step 3: Create the migration**

Create `database/migrations/2026_07_07_140300_create_boards_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->default('#5b3df0');
            $table->foreignId('created_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boards');
    }
};
```

- [ ] **Step 4: Create the model**

Create `app/Models/Board.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Board extends Model
{
    protected $fillable = [
        'name',
        'color',
        'created_by',
    ];

    public function columns()
    {
        return $this->hasMany(TaskColumn::class);
    }

    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by');
    }
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_07_07_140300_create_boards_table.php app/Models/Board.php tests/Feature/BoardTest.php
git commit -m "Add Board model and boards table for standalone Kanban boards"
```

---

### Task 6: Add `board_id` to `task_columns`, make `project_id` nullable

**Files:**
- Create: `database/migrations/2026_07_07_140400_add_board_id_to_task_columns_table.php`
- Modify: `app/Models/TaskColumn.php`
- Modify: `tests/Feature/BoardTest.php` (add tests)

**Interfaces:**
- Consumes: `Board` model from Task 5.
- Produces: `TaskColumn::$fillable` includes `board_id`; `TaskColumn::board()` belongsTo `Board`. Used by Task 9 (`TaskColumnController`), Task 12 (`MoveTaskRequest`).

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/BoardTest.php`:

```php
    public function test_board_has_many_columns(): void
    {
        $board = Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);
        $column = \App\Models\TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $this->assertTrue($board->columns->first()->is($column));
        $this->assertTrue($column->board->is($board));
        $this->assertNull($column->project_id);
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: FAIL — `board_id` column doesn't exist on `task_columns` / `TaskColumn::board()` doesn't exist.

- [ ] **Step 3: Create the migration**

Create `database/migrations/2026_07_07_140400_add_board_id_to_task_columns_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_columns', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->change();
            $table->foreignId('board_id')->nullable()->after('project_id')
                ->constrained('boards')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_columns', function (Blueprint $table) {
            $table->dropForeign(['board_id']);
            $table->dropColumn('board_id');
            $table->foreignId('project_id')->nullable(false)->change();
        });
    }
};
```

- [ ] **Step 4: Update the `TaskColumn` model**

In `app/Models/TaskColumn.php`, change:

```php
    protected $fillable = [
        'project_id',
        'title',
        'color',
        'position',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
```

to:

```php
    protected $fillable = [
        'project_id',
        'board_id',
        'title',
        'color',
        'position',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function board()
    {
        return $this->belongsTo(Board::class);
    }
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: PASS

- [ ] **Step 6: Run the full suite to confirm project-scoped columns still work**

Run: `php artisan test tests/Feature/TaskColumnControllerTest.php tests/Feature/TaskColumnRelationsTest.php`
Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_07_07_140400_add_board_id_to_task_columns_table.php app/Models/TaskColumn.php tests/Feature/BoardTest.php
git commit -m "Let task_columns belong to a standalone Board instead of a Project"
```

---

### Task 7: Make `tasks.project_id` and `tasks.content_type_id` nullable

**Files:**
- Create: `database/migrations/2026_07_07_140500_make_project_and_content_type_nullable_on_tasks_table.php`
- Modify: `tests/Feature/BoardTest.php` (add test)

**Interfaces:**
- Consumes: `Board`, `TaskColumn::board()` from Tasks 5-6.
- Produces: `tasks.project_id` and `tasks.content_type_id` accept `null`. Used by every later task that creates a standalone-board task.

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/BoardTest.php`:

```php
    public function test_task_can_belong_to_a_standalone_board_without_a_project(): void
    {
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = \App\Models\TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $employee = Employee::factory()->create();

        $task = \App\Models\Task::create([
            'project_id' => null,
            'employee_id' => $employee->id,
            'title' => 'Tarefa livre',
            'content_type_id' => null,
            'client_approval_status' => 'Pendente',
            'column_id' => $column->id,
            'position' => 0,
        ]);

        $this->assertNull($task->fresh()->project_id);
        $this->assertNull($task->fresh()->content_type_id);
        $this->assertTrue($task->column->is($column));
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: FAIL — `project_id`/`content_type_id` are `NOT NULL` in the database, insert throws a `QueryException`.

- [ ] **Step 3: Create the migration**

Create `database/migrations/2026_07_07_140500_make_project_and_content_type_nullable_on_tasks_table.php`:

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
            $table->foreignId('project_id')->nullable()->change();
            $table->foreignId('content_type_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable(false)->change();
            $table->foreignId('content_type_id')->nullable(false)->change();
        });
    }
};
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/BoardTest.php`
Expected: PASS

- [ ] **Step 5: Run the full suite to confirm project-scoped tasks still work**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_07_07_140500_make_project_and_content_type_nullable_on_tasks_table.php tests/Feature/BoardTest.php
git commit -m "Allow tasks to exist without a project or content type for standalone boards"
```

---

### Task 8: Make the `access-project` Gate tolerate a null Project

`TaskChecklistController::index/destroy`, `StoreChecklistItemRequest`, `UpdateChecklistItemRequest`, and `UpdateTaskDetailsRequest` all call `Gate::allows/authorize('access-project', $task->project)`. Now that `$task->project` can be `null` for standalone-board tasks, the Gate closure (currently typed `function (Employee $employee, Project $project)`) would throw a `TypeError`. Per the brainstorming decision, standalone boards are visible to every employee, so a null project should simply be allowed. This one change fixes all four call sites — none of those files need to be touched.

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `tests/Feature/TaskChecklistControllerTest.php` (add test)

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/TaskChecklistControllerTest.php` (needs `use App\Models\Board;` and `use App\Models\TaskColumn;` added to the file's imports):

```php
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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_employee_can_add_a_checklist_item_to_a_standalone_board_task`
Expected: FAIL — `TypeError: Argument #2 ($project) must be of type Project, null given` surfaces as a 500 response, failing `assertCreated()`.

- [ ] **Step 3: Update the Gate definition**

In `app/Providers/AppServiceProvider.php`, change:

```php
        Gate::define('access-project', function (Employee $employee, Project $project) {
            if (in_array($employee->role, ['admin', 'manager'])) {
                return true;
            }

            return $project->tasks()->where('employee_id', $employee->id)->exists();
        });
```

to:

```php
        Gate::define('access-project', function (Employee $employee, ?Project $project) {
            if (!$project) {
                return true;
            }

            if (in_array($employee->role, ['admin', 'manager'])) {
                return true;
            }

            return $project->tasks()->where('employee_id', $employee->id)->exists();
        });
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=test_employee_can_add_a_checklist_item_to_a_standalone_board_task`
Expected: PASS

- [ ] **Step 5: Run the full suite to confirm project-scoped access rules are unchanged**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add app/Providers/AppServiceProvider.php tests/Feature/TaskChecklistControllerTest.php
git commit -m "Let the access-project Gate allow standalone-board tasks (null project)"
```

---

### Task 9: Let columns be created against a board instead of a project

**Files:**
- Modify: `app/Http/Requests/StoreTaskColumnRequest.php`
- Modify: `app/Http/Controllers/TaskColumnController.php`
- Modify: `tests/Feature/TaskColumnControllerTest.php` (add tests)

**Interfaces:**
- Consumes: `Board` model from Task 5.
- Produces: `POST /tasks/columns` accepts either `project_id` or `board_id` (exactly one, enforced by validation).

- [ ] **Step 1: Write the failing tests**

Add to `tests/Feature/TaskColumnControllerTest.php` (needs `use App\Models\Board;` added):

```php
    public function test_admin_can_create_a_column_for_a_standalone_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'board_id' => $board->id,
            'title' => 'Planejamento',
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('task_columns', ['board_id' => $board->id, 'project_id' => null, 'title' => 'Planejamento']);
    }

    public function test_column_cannot_be_created_with_both_a_project_and_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'project_id' => $project->id,
            'board_id' => $board->id,
            'title' => 'Inválida',
        ]);

        $response->assertStatus(422);
    }

    public function test_column_cannot_be_created_without_a_project_or_a_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('tasks.columns.store'), [
            'title' => 'Órfã',
        ]);

        $response->assertStatus(422);
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TaskColumnControllerTest`
Expected: `test_admin_can_create_a_column_for_a_standalone_board` FAILS with 422 (`board_id` not a valid input yet); the other two currently pass by accident (they'd already 422 today) but are here to lock in the new validation intent going forward — run them anyway to confirm baseline.

- [ ] **Step 3: Update `StoreTaskColumnRequest`**

Replace the contents of `app/Http/Requests/StoreTaskColumnRequest.php`:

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
            'project_id' => ['nullable', 'required_without:board_id', 'prohibits:board_id', 'exists:projects,id'],
            'board_id' => ['nullable', 'required_without:project_id', 'exists:boards,id'],
            'title' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
```

- [ ] **Step 4: Update `TaskColumnController::store`**

In `app/Http/Controllers/TaskColumnController.php`, replace the `store` method:

```php
    public function store(StoreTaskColumnRequest $request): JsonResponse
    {
        $position = TaskColumn::where('project_id', $request->project_id)->max('position');

        $column = TaskColumn::create([
            'project_id' => $request->project_id,
            'title' => $request->title,
            'color' => $request->color ?? '#5b3df0',
            'position' => $position === null ? 0 : $position + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Coluna criada com sucesso.',
            'data' => ['column' => $column],
        ], 201);
    }
```

with:

```php
    public function store(StoreTaskColumnRequest $request): JsonResponse
    {
        $positionQuery = TaskColumn::query();

        if ($request->filled('project_id')) {
            $positionQuery->where('project_id', $request->project_id)->whereNull('board_id');
        } else {
            $positionQuery->where('board_id', $request->board_id)->whereNull('project_id');
        }

        $position = $positionQuery->max('position');

        $column = TaskColumn::create([
            'project_id' => $request->project_id,
            'board_id' => $request->board_id,
            'title' => $request->title,
            'color' => $request->color ?? '#5b3df0',
            'position' => $position === null ? 0 : $position + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Coluna criada com sucesso.',
            'data' => ['column' => $column],
        ], 201);
    }
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter=TaskColumnControllerTest`
Expected: PASS (all tests, including the pre-existing project-based ones)

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/StoreTaskColumnRequest.php app/Http/Controllers/TaskColumnController.php tests/Feature/TaskColumnControllerTest.php
git commit -m "Let Kanban columns be created against a standalone board or a project"
```

---

### Task 10: `BoardController` — show/create/rename/delete standalone boards

**Files:**
- Create: `app/Http/Requests/StoreBoardRequest.php`
- Create: `app/Http/Requests/UpdateBoardRequest.php`
- Create: `app/Http/Controllers/BoardController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/BoardControllerTest.php`

**Interfaces:**
- Consumes: `Board`, `TaskColumn::board()` from Tasks 5-6; generalized `tasks/board.blade.php` from Task 4.
- Produces: routes `tasks.boards.show`, `tasks.boards.store`, `tasks.boards.update`, `tasks.boards.destroy`. `BoardController::show` renders `tasks.board` with `boardData = ['board' => [...], 'columns' => [...], 'employees' => [...], 'content_types' => [], 'is_admin_or_manager' => bool]` — no `project` key, which is how Task 15's React code tells the two modes apart.

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/BoardControllerTest.php`:

```php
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
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/BoardControllerTest.php`
Expected: FAIL — `BoardController` and the `tasks.boards.*` routes don't exist yet.

- [ ] **Step 3: Create the Form Requests**

Create `app/Http/Requests/StoreBoardRequest.php`:

```php
<?php

namespace App\Http\Requests;

class StoreBoardRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
```

Create `app/Http/Requests/UpdateBoardRequest.php`:

```php
<?php

namespace App\Http\Requests;

class UpdateBoardRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
```

- [ ] **Step 4: Create `BoardController`**

Create `app/Http/Controllers/BoardController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoardRequest;
use App\Http\Requests\UpdateBoardRequest;
use App\Models\Board;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function show(Board $board): View
    {
        $employee = auth()->user();
        $isAdminOrManager = in_array($employee->role, ['admin', 'manager']);

        $columns = $board->columns()
            ->orderBy('position')
            ->with(['tasks' => function ($query) {
                $query->orderBy('position')->with('employee', 'checklistItems');
            }])
            ->get()
            ->map(function (TaskColumn $column) use ($isAdminOrManager, $employee) {
                return [
                    'id' => $column->id,
                    'title' => $column->title,
                    'color' => $column->color,
                    'position' => $column->position,
                    'tasks' => $column->tasks->map(function (Task $task) use ($isAdminOrManager, $employee) {
                        return $this->serializeTask($task, $isAdminOrManager, $employee->id);
                    })->values(),
                ];
            });

        $boardData = [
            'board' => ['id' => $board->id, 'name' => $board->name],
            'columns' => $columns,
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'content_types' => [],
            'is_admin_or_manager' => $isAdminOrManager,
        ];

        return view('tasks.board', compact('boardData'));
    }

    public function store(StoreBoardRequest $request): JsonResponse
    {
        $board = Board::create([
            'name' => $request->name,
            'color' => $request->color ?? '#5b3df0',
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Quadro criado com sucesso.',
            'data' => ['board' => $board],
        ], 201);
    }

    public function update(UpdateBoardRequest $request, Board $board): JsonResponse
    {
        $board->update([
            'name' => $request->name,
            'color' => $request->color ?? $board->color,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Quadro atualizado com sucesso.',
            'data' => ['board' => $board->fresh()],
        ]);
    }

    public function destroy(Board $board): RedirectResponse
    {
        $board->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'Quadro removido com sucesso.');
    }

    private function serializeTask(Task $task, bool $isAdminOrManager, int $employeeId): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'drive_link' => $task->drive_link,
            'position' => $task->position,
            'employee' => ['id' => $task->employee->id, 'name' => $task->employee->name],
            'due_date' => optional($task->due_date)->toDateString(),
            'checklist_total' => $task->checklistItems->count(),
            'checklist_done' => $task->checklistItems->where('is_done', true)->count(),
            'can_edit' => $isAdminOrManager || $task->employee_id === $employeeId,
        ];
    }
}
```

Note `tasks/board.blade.php` (Task 4) reads `$boardData['project']['title'] ?? $boardData['board']['name']`, and no longer needs a top-level `$project` variable, so `compact('boardData')` alone is enough here (unlike `TaskBoardController::show`, which still passes `$project` too — leave that one as-is, it isn't used by the header anymore but other Blade code doesn't reference it either, so it's harmless to leave for now).

- [ ] **Step 5: Add the routes**

In `routes/web.php`, add the import near the other controller imports:

```php
use App\Http\Controllers\BoardController;
```

Inside `Route::prefix('tasks')->name('tasks.')->group(function () { ... })`, add right after the `Route::get('/board/{project}', ...)` line:

```php
            Route::get('/boards/{board}', [BoardController::class, 'show'])->name('boards.show');
```

Inside the nested `Route::middleware(['role:admin,manager'])->group(function () { ... })` block (where `columns.store/update/destroy` live), add:

```php
                Route::post('/boards', [BoardController::class, 'store'])->name('boards.store');
                Route::patch('/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
                Route::delete('/boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test tests/Feature/BoardControllerTest.php`
Expected: PASS

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 8: Commit**

```bash
git add app/Http/Requests/StoreBoardRequest.php app/Http/Requests/UpdateBoardRequest.php app/Http/Controllers/BoardController.php routes/web.php tests/Feature/BoardControllerTest.php
git commit -m "Add BoardController with show/store/update/destroy for standalone boards"
```

---

### Task 11: Let quick-create tasks work on standalone-board columns

`StoreQuickTaskRequest` currently requires `project_id` and `content_type_id` on every request. This task makes it derive the owning project/board from `column_id` instead of trusting a separately-sent `project_id`, and makes `content_type_id` required only for project columns.

**Files:**
- Modify: `app/Http/Requests/StoreQuickTaskRequest.php`
- Modify: `app/Http/Controllers/TaskBoardController.php` (`quickStore`, `serializeTask`)
- Modify: `tests/Feature/TaskQuickStoreTest.php` (add tests)

**Interfaces:**
- Consumes: `Board`, `TaskColumn::board_id` from Tasks 5-6.
- Produces: `POST /tasks/quick` no longer needs `project_id` in the payload; `content_type_id` is rejected (`prohibited`) when the target column belongs to a standalone board.

- [ ] **Step 1: Write the failing tests**

Add to `tests/Feature/TaskQuickStoreTest.php` (needs `use App\Models\Board;` added):

```php
    public function test_admin_can_quick_create_a_task_on_a_standalone_board_without_a_content_type(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'column_id' => $column->id,
            'title' => 'Tarefa livre',
            'employee_id' => $employee->id,
        ]);

        $response->assertCreated()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Tarefa livre',
            'column_id' => $column->id,
            'project_id' => null,
            'content_type_id' => null,
        ]);
    }

    public function test_content_type_id_is_rejected_on_a_standalone_board_task(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $contentType = ContentType::factory()->create();
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Planejamento', 'position' => 0]);

        $response = $this->actingAs($admin)->postJson(route('tasks.quick-store'), [
            'column_id' => $column->id,
            'title' => 'Tarefa livre',
            'employee_id' => $employee->id,
            'content_type_id' => $contentType->id,
        ]);

        $response->assertStatus(422);
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/TaskQuickStoreTest.php`
Expected: FAIL — current `StoreQuickTaskRequest` requires `project_id` and `content_type_id` unconditionally.

- [ ] **Step 3: Rewrite `StoreQuickTaskRequest`**

Replace the contents of `app/Http/Requests/StoreQuickTaskRequest.php`:

```php
<?php

namespace App\Http\Requests;

use App\Models\TaskColumn;
use Illuminate\Support\Facades\Gate;

class StoreQuickTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $column = TaskColumn::find($this->column_id);

        if (!$column) {
            return false;
        }

        return Gate::allows('access-project', $column->project);
    }

    public function rules(): array
    {
        $column = TaskColumn::find($this->column_id);
        $isStandalone = $column && $column->board_id !== null;

        return [
            'column_id' => ['required', 'exists:task_columns,id'],
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'exists:employees,id'],
            'content_type_id' => $isStandalone
                ? ['prohibited']
                : ['required', 'exists:content_types,id'],
        ];
    }
}
```

- [ ] **Step 4: Update `TaskBoardController::quickStore` to derive `project_id` from the column**

In `app/Http/Controllers/TaskBoardController.php`, replace `quickStore`:

```php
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

        $task->load('employee', 'contentType', 'checklistItems');

        $employee = auth()->user();
        $isAdminOrManager = in_array($employee->role, ['admin', 'manager']);

        return response()->json([
            'status' => 'success',
            'message' => 'Tarefa criada com sucesso.',
            'data' => ['task' => $this->serializeTask($task, $isAdminOrManager, $employee->id)],
        ], 201);
    }
```

with:

```php
    public function quickStore(StoreQuickTaskRequest $request): JsonResponse
    {
        $column = TaskColumn::findOrFail($request->column_id);
        $position = Task::where('column_id', $request->column_id)->max('position');

        $task = Task::create([
            'project_id' => $column->project_id,
            'column_id' => $request->column_id,
            'employee_id' => $request->employee_id,
            'title' => $request->title,
            'content_type_id' => $request->content_type_id,
            'client_approval_status' => 'Pendente',
            'position' => $position === null ? 0 : $position + 1,
        ]);

        $task->load('employee', 'contentType', 'checklistItems');

        $employee = auth()->user();
        $isAdminOrManager = in_array($employee->role, ['admin', 'manager']);

        return response()->json([
            'status' => 'success',
            'message' => 'Tarefa criada com sucesso.',
            'data' => ['task' => $this->serializeTask($task, $isAdminOrManager, $employee->id)],
        ], 201);
    }
```

- [ ] **Step 5: Null-guard `content_type` in `TaskBoardController::serializeTask`**

In `app/Http/Controllers/TaskBoardController.php`, in `serializeTask`, replace:

```php
            'content_type' => ['id' => $task->contentType->id, 'name' => $task->contentType->name],
```

with:

```php
            'content_type' => $task->contentType
                ? ['id' => $task->contentType->id, 'name' => $task->contentType->name]
                : null,
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test tests/Feature/TaskQuickStoreTest.php`
Expected: PASS

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 8: Commit**

```bash
git add app/Http/Requests/StoreQuickTaskRequest.php app/Http/Controllers/TaskBoardController.php tests/Feature/TaskQuickStoreTest.php
git commit -m "Let quick-create derive project/content-type requirements from the target column"
```

---

### Task 12: Generalize `MoveTaskRequest` for standalone-board columns

`MoveTaskRequest` currently scopes the allowed `column_id` by `task->project_id`. That still works for project tasks, but for standalone-board tasks (`project_id` is `null`) it needs to scope by the task's current column's `board_id` instead.

**Files:**
- Modify: `app/Http/Requests/MoveTaskRequest.php`
- Modify: `tests/Feature/TaskMoveControllerTest.php` (add tests)

- [ ] **Step 1: Write the failing tests**

Add to `tests/Feature/TaskMoveControllerTest.php` (needs `use App\Models\Board;` added):

```php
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
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/TaskMoveControllerTest.php`
Expected: `test_can_move_a_task_between_columns_of_the_same_standalone_board` FAILS — current rule does `Rule::exists('task_columns', 'id')->where('project_id', $task->project_id)`, and with `project_id` null this matches every standalone column across every board (too permissive), or fails depending on driver null-handling; either way it isn't correctly scoped. The negative test may pass by accident today; keep both to lock in intended behavior.

- [ ] **Step 3: Rewrite `MoveTaskRequest::rules`**

In `app/Http/Requests/MoveTaskRequest.php`, replace `rules()`:

```php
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
```

with:

```php
    public function rules(): array
    {
        $column = $this->route('task')->column;

        return [
            'column_id' => [
                'required',
                Rule::exists('task_columns', 'id')->where(function ($query) use ($column) {
                    $column->board_id
                        ? $query->where('board_id', $column->board_id)
                        : $query->where('project_id', $column->project_id);
                }),
            ],
            'position' => ['required', 'integer', 'min:0'],
        ];
    }
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/TaskMoveControllerTest.php`
Expected: PASS (all 5 tests — 3 pre-existing project ones + 2 new standalone ones)

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/MoveTaskRequest.php tests/Feature/TaskMoveControllerTest.php
git commit -m "Scope task moves by the column's board when there is no project"
```

---

### Task 13: Guard the legacy full-page task edit/show for standalone-board tasks

`tasks/show.blade.php` and `tasks/edit.blade.php` assume a project/client relationship (dropdowns, content type, client feedback). Standalone-board tasks don't have that, and Task 15 will remove the "Editar tarefa completa" link for them in the Kanban modal — this task closes the loop by guarding the routes themselves.

**Files:**
- Modify: `app/Http/Controllers/TaskController.php` (`show`, `edit`)
- Test: `tests/Feature/TaskControllerStandaloneGuardTest.php`

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/TaskControllerStandaloneGuardTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerStandaloneGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewing_a_standalone_board_task_redirects_to_its_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.show', $task));

        $response->assertRedirect(route('tasks.boards.show', $board));
    }

    public function test_editing_a_standalone_board_task_redirects_to_its_board(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $board = Board::create(['name' => 'Quadro', 'color' => '#5b3df0']);
        $column = TaskColumn::create(['board_id' => $board->id, 'title' => 'Coluna', 'position' => 0]);
        $task = Task::factory()->create([
            'project_id' => null,
            'content_type_id' => null,
            'employee_id' => $admin->id,
            'column_id' => $column->id,
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.edit', $task));

        $response->assertRedirect(route('tasks.boards.show', $board));
    }

    public function test_viewing_a_project_task_still_works_normally(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create(['employee_id' => $admin->id]);

        $response = $this->actingAs($admin)->get(route('tasks.show', $task));

        $response->assertOk();
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/TaskControllerStandaloneGuardTest.php`
Expected: FAIL — `show`/`edit` currently try to render views that assume `$task->project` exists.

- [ ] **Step 3: Guard `TaskController::show` and `TaskController::edit`**

In `app/Http/Controllers/TaskController.php`, replace:

```php
    public function show(Task $task)
{
    $task->load('project.client', 'employee', 'comments.employee', 'history.employee', 'contentType');
    return view('tasks.show', compact('task'));
}
```

with:

```php
    public function show(Task $task)
    {
        if (!$task->project_id) {
            return redirect()->route('tasks.boards.show', $task->column->board_id)
                ->with('success', 'Esta tarefa pertence a um quadro independente.');
        }

        $task->load('project.client', 'employee', 'comments.employee', 'history.employee', 'contentType');
        return view('tasks.show', compact('task'));
    }
```

and replace:

```php
    public function edit(Task $task)
{
    $projects     = Project::with('client')->orderBy('title')->get();
    $employees    = Employee::where('is_active', true)->orderBy('name')->get();
    $contentTypes = \App\Models\ContentType::where('is_active', true)->orderBy('name')->get();
    return view('tasks.edit', compact('task', 'projects', 'employees', 'contentTypes'));
}
```

with:

```php
    public function edit(Task $task)
    {
        if (!$task->project_id) {
            return redirect()->route('tasks.boards.show', $task->column->board_id)
                ->with('success', 'Esta tarefa pertence a um quadro independente.');
        }

        $projects     = Project::with('client')->orderBy('title')->get();
        $employees    = Employee::where('is_active', true)->orderBy('name')->get();
        $contentTypes = \App\Models\ContentType::where('is_active', true)->orderBy('name')->get();
        return view('tasks.edit', compact('task', 'projects', 'employees', 'contentTypes'));
    }
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/TaskControllerStandaloneGuardTest.php`
Expected: PASS

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/TaskController.php tests/Feature/TaskControllerStandaloneGuardTest.php
git commit -m "Redirect the legacy full-page task view/edit to the board for standalone tasks"
```

---

### Task 14: "Quadros Independentes" section on `/tasks`

**Files:**
- Modify: `app/Http/Controllers/TaskBoardController.php` (`index`)
- Modify: `resources/views/tasks/index.blade.php`
- Modify: `tests/Feature/TaskBoardControllerTest.php` (add tests)

**Interfaces:**
- Consumes: `Board` model (Task 5), `tasks.boards.store` route (Task 10).

- [ ] **Step 1: Write the failing tests**

Add to `tests/Feature/TaskBoardControllerTest.php` (needs `use App\Models\Board;` added):

```php
    public function test_index_shows_independent_boards_section(): void
    {
        $admin = Employee::factory()->create(['role' => 'admin']);
        Board::create(['name' => 'Operação dos Clientes', 'color' => '#5b3df0']);

        $response = $this->actingAs($admin)->get(route('tasks.index'));

        $response->assertOk()->assertSee('Quadros Independentes')->assertSee('Operação dos Clientes');
    }

    public function test_index_shows_create_board_button_only_for_admin_and_manager(): void
    {
        $designer = Employee::factory()->create(['role' => 'designer']);

        $response = $this->actingAs($designer)->get(route('tasks.index'));

        $response->assertOk()->assertDontSee('Criar quadro');
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=test_index_shows_independent_boards_section`
Expected: FAIL — no such section on the page yet.

- [ ] **Step 3: Update `TaskBoardController::index`**

In `app/Http/Controllers/TaskBoardController.php`, add `use App\Models\Board;` to the imports, then replace `index()`:

```php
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
```

with:

```php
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

        $boards = Board::orderBy('name')->get();
        $isAdminOrManager = in_array($employee->role, ['admin', 'manager']);

        return view('tasks.index', compact('projects', 'boards', 'isAdminOrManager'));
    }
```

- [ ] **Step 4: Add the section to `tasks/index.blade.php`**

Replace the whole file with:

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

        <div class="mt-10">
            <h3 class="font-display text-lg text-gray-800 mb-1">⚡ Quadros Independentes</h3>
            <p class="text-sm text-gray-500 mb-4">Quadros de gestão interna, sem cliente vinculado.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($boards as $board)
                    <a href="{{ route('tasks.boards.show', $board) }}"
                       class="bg-white shadow rounded-lg p-5 hover:shadow-md transition border-t-4"
                       style="border-top-color: {{ $board->color }}">
                        <p class="font-semibold text-gray-800">{{ $board->name }}</p>
                    </a>
                @endforeach

                @if($isAdminOrManager)
                    <button
                        type="button"
                        x-data
                        x-on:click="$dispatch('open-modal', 'create-board')"
                        class="bg-white shadow rounded-lg p-5 hover:shadow-md transition border-2 border-dashed border-gray-300 text-gray-500 hover:text-brand-purple hover:border-brand-purple text-center"
                    >
                        + Criar quadro
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($isAdminOrManager)
        <x-modal name="create-board" focusable>
            <form
                x-data="{ name: '', color: '#5b3df0', errorMessage: '' }"
                x-on:submit.prevent="
                    axios.post('{{ route('tasks.boards.store') }}', { name, color })
                        .then(() => window.location.reload())
                        .catch((error) => { errorMessage = error.response?.data?.data?.errors?.name?.[0] ?? 'Não foi possível criar o quadro.'; })
                "
                class="p-6"
            >
                <h2 class="font-display text-lg text-gray-800 mb-4">Criar quadro independente</h2>

                <x-input-label for="board-name" value="Nome" />
                <x-text-input id="board-name" x-model="name" type="text" class="mt-1 block w-full" required autofocus />
                <p x-show="errorMessage" x-text="errorMessage" class="text-sm text-red-600 mt-2"></p>

                <div class="mt-4">
                    <x-input-label for="board-color" value="Cor" />
                    <input id="board-color" x-model="color" type="color" class="mt-1 w-12 h-8 rounded cursor-pointer border-0 p-0 bg-transparent" />
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <x-secondary-button x-on:click="$dispatch('close-modal', 'create-board')">Cancelar</x-secondary-button>
                    <x-primary-button>Criar</x-primary-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test tests/Feature/TaskBoardControllerTest.php`
Expected: PASS

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 7: Manually verify the create-board modal in the browser**

The Alpine + axios submit isn't covered by PHPUnit. Run:
```bash
npm run build
php artisan serve
```
Then, logged in as an admin/manager: go to `/tasks`, scroll to "⚡ Quadros Independentes", click "+ Criar quadro", fill in a name and pick a color, submit, and confirm the page reloads showing the new board card with the chosen color as its top border. Log in as a non-admin role and confirm the "+ Criar quadro" card is absent.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/TaskBoardController.php resources/views/tasks/index.blade.php tests/Feature/TaskBoardControllerTest.php
git commit -m "Add the Quadros Independentes section with a create-board modal to /tasks"
```

---

### Task 15: React — standalone-board mode across the Kanban island

Hide content-type and client-approval UI, and the "Editar tarefa completa" link, when a board has no project. `package.json` has no JS test runner configured (`npm run build`/`npm run dev` only) — verification for this task is manual in the browser, per project convention for UI changes.

**Files:**
- Modify: `resources/js/islands/kanban/api.js`
- Modify: `resources/js/islands/kanban/KanbanBoard.jsx`
- Modify: `resources/js/islands/kanban/Column.jsx`
- Modify: `resources/js/islands/kanban/TaskCard.jsx`
- Modify: `resources/js/islands/kanban/TaskCardPreview.jsx`
- Modify: `resources/js/islands/kanban/TaskModal.jsx`

**Interfaces:**
- Consumes: `boardData` shape produced by `TaskBoardController::show` (has `project` key) and `BoardController::show` (has `board` key, no `project` key) from Task 10.

- [ ] **Step 1: Update `api.js`**

In `resources/js/islands/kanban/api.js`, replace:

```js
export function createColumn(projectId, title, color) {
    return axios.post('/tasks/columns', { project_id: projectId, title, color });
}
```

with:

```js
export function createColumn({ projectId, boardId }, title, color) {
    return axios.post('/tasks/columns', { project_id: projectId, board_id: boardId, title, color });
}
```

- [ ] **Step 2: Update `KanbanBoard.jsx`**

Replace the file contents:

```jsx
import { useState } from 'react';
import { DndContext, DragOverlay, PointerSensor, closestCenter, useSensor, useSensors } from '@dnd-kit/core';
import Column from './Column.jsx';
import TaskModal from './TaskModal.jsx';
import TaskCardPreview from './TaskCardPreview.jsx';
import { createColumn, moveTask } from './api.js';

export default function KanbanBoard({ project, board, columns: initialColumns, employees, content_types: contentTypes, is_admin_or_manager: isAdminOrManager }) {
    const isStandalone = !project;
    const [columns, setColumns] = useState(initialColumns);
    const [openTask, setOpenTask] = useState(null);
    const [newColumnTitle, setNewColumnTitle] = useState('');
    const [newColumnColor, setNewColumnColor] = useState('#5b3df0');
    const [activeTask, setActiveTask] = useState(null);
    const [justDroppedId, setJustDroppedId] = useState(null);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 8 } })
    );

    function findColumnOfTask(taskId) {
        return columns.find((col) => col.tasks.some((t) => t.id === taskId));
    }

    function handleDragStart(event) {
        const column = findColumnOfTask(event.active.id);
        const task = column?.tasks.find((t) => t.id === event.active.id);
        setActiveTask(task ?? null);
    }

    async function handleDragEnd(event) {
        setActiveTask(null);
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

        setJustDroppedId(task.id);
        setTimeout(() => setJustDroppedId(null), 320);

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

    function handleColumnRenamed(columnId, title, color) {
        setColumns((cols) => cols.map((col) => (col.id === columnId ? { ...col, title, color } : col)));
    }

    function handleColumnDeleted(columnId) {
        setColumns((cols) => cols.filter((col) => col.id !== columnId));
    }

    function handleApprovalToggled(taskId, newStatus) {
        setColumns((cols) => cols.map((col) => ({
            ...col,
            tasks: col.tasks.map((t) => (
                t.id === taskId ? { ...t, client_approval_status: newStatus } : t
            )),
        })));
    }

    async function handleCreateColumn(e) {
        e.preventDefault();
        if (!newColumnTitle.trim()) return;
        const response = await createColumn(
            { projectId: project?.id, boardId: board?.id },
            newColumnTitle,
            newColumnColor
        );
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
                    <input
                        type="color"
                        value={newColumnColor}
                        onChange={(e) => setNewColumnColor(e.target.value)}
                        title="Cor da coluna"
                        className="w-8 h-8 rounded cursor-pointer border-0 p-0 bg-transparent"
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">+ nova coluna</button>
                </form>
            )}

            <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragStart={handleDragStart}
                onDragEnd={handleDragEnd}
                onDragCancel={() => setActiveTask(null)}
            >
                <div className="flex gap-4 overflow-x-auto p-4">
                    {columns.map((column) => (
                        <Column
                            key={column.id}
                            column={column}
                            isStandalone={isStandalone}
                            employees={employees}
                            contentTypes={contentTypes}
                            isAdminOrManager={isAdminOrManager}
                            onOpenTask={setOpenTask}
                            onTaskCreated={handleTaskCreated}
                            onColumnRenamed={handleColumnRenamed}
                            onColumnDeleted={handleColumnDeleted}
                            onApprovalToggled={handleApprovalToggled}
                            justDroppedId={justDroppedId}
                        />
                    ))}
                </div>

                <DragOverlay>
                    {activeTask ? <TaskCardPreview task={activeTask} isStandalone={isStandalone} /> : null}
                </DragOverlay>
            </DndContext>

            {openTask && (
                <TaskModal task={openTask} isStandalone={isStandalone} onClose={() => setOpenTask(null)} />
            )}
        </div>
    );
}
```

- [ ] **Step 3: Update `Column.jsx`**

Replace the file contents:

```jsx
import { useState } from 'react';
import { SortableContext, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { useDroppable } from '@dnd-kit/core';
import TaskCard from './TaskCard.jsx';
import { quickCreateTask, renameColumn, deleteColumn } from './api.js';

export default function Column({ column, isStandalone, employees, contentTypes, isAdminOrManager, onOpenTask, onTaskCreated, onColumnRenamed, onColumnDeleted, onApprovalToggled, justDroppedId }) {
    const [showForm, setShowForm] = useState(false);
    const [title, setTitle] = useState('');
    const [employeeId, setEmployeeId] = useState(employees[0]?.id ?? '');
    const [contentTypeId, setContentTypeId] = useState(contentTypes[0]?.id ?? '');
    const [editingTitle, setEditingTitle] = useState(false);
    const [columnTitle, setColumnTitle] = useState(column.title);
    const [columnColor, setColumnColor] = useState(column.color ?? '#5b3df0');
    const { setNodeRef } = useDroppable({ id: `column-${column.id}`, data: { columnId: column.id } });

    async function handleCreate(e) {
        e.preventDefault();
        const response = await quickCreateTask({
            column_id: column.id,
            title,
            employee_id: employeeId,
            ...(isStandalone ? {} : { content_type_id: contentTypeId }),
        });
        onTaskCreated(column.id, response.data.data.task);
        setTitle('');
        setShowForm(false);
    }

    async function handleRename(e) {
        e.preventDefault();
        const response = await renameColumn(column.id, columnTitle, columnColor);
        onColumnRenamed(column.id, response.data.data.column.title, response.data.data.column.color);
        setEditingTitle(false);
    }

    async function handleColorChange(e) {
        const nextColor = e.target.value;
        setColumnColor(nextColor);
        const response = await renameColumn(column.id, column.title, nextColor);
        onColumnRenamed(column.id, response.data.data.column.title, response.data.data.column.color);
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
        <div
            className="bg-white rounded-lg shadow-md p-3 w-72 flex-shrink-0 transition-colors border-t-4"
            style={{ borderTopColor: column.color ?? '#5b3df0' }}
        >
            <div className="flex items-center justify-between mb-2 gap-2">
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
                    <div className="flex items-center gap-2 flex-shrink-0">
                        <input
                            type="color"
                            value={columnColor}
                            onChange={handleColorChange}
                            title="Cor da coluna"
                            className="w-5 h-5 rounded cursor-pointer border-0 p-0 bg-transparent"
                        />
                        <button onClick={handleDelete} className="text-xs text-red-500 transition-colors hover:text-red-700" title="Apagar coluna">×</button>
                    </div>
                )}
            </div>

            <SortableContext items={column.tasks.map((t) => t.id)} strategy={verticalListSortingStrategy}>
                <div ref={setNodeRef}>
                    {column.tasks.map((task) => (
                        <TaskCard
                            key={task.id}
                            task={task}
                            isStandalone={isStandalone}
                            onOpen={onOpenTask}
                            onApprovalToggled={onApprovalToggled}
                            justDropped={task.id === justDroppedId}
                        />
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
                    {!isStandalone && (
                        <select className="w-full text-sm rounded border-gray-300" value={contentTypeId} onChange={(e) => setContentTypeId(e.target.value)}>
                            {contentTypes.map((ct) => (
                                <option key={ct.id} value={ct.id}>{ct.name}</option>
                            ))}
                        </select>
                    )}
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>
            ) : (
                <button onClick={() => setShowForm(true)} className="text-xs text-gray-500 mt-2 transition-colors hover:text-brand-purple">+ nova tarefa</button>
            )}
        </div>
    );
}
```

- [ ] **Step 4: Update `TaskCard.jsx`**

Replace the file contents:

```jsx
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { toggleTaskApproval } from './api.js';

export default function TaskCard({ task, isStandalone, onOpen, onApprovalToggled, justDropped }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
        id: task.id,
        disabled: !task.can_edit,
        transition: {
            duration: 280,
            easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
        },
    });

    const style = {
        transform: CSS.Transform.toString(transform),
        transition,
    };

    const isApproved = task.client_approval_status === 'Aprovado';

    async function handleApprove(e) {
        e.stopPropagation();
        const response = await toggleTaskApproval(task.id);
        onApprovalToggled(task.id, response.data.data.task.client_approval_status);
    }

    if (isDragging) {
        return (
            <div
                ref={setNodeRef}
                style={style}
                {...attributes}
                {...listeners}
                className="rounded-lg border-2 border-dashed border-gray-300 p-3 mb-2 h-[68px]"
            />
        );
    }

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...attributes}
            {...listeners}
            onClick={() => onOpen(task)}
            className={`bg-white rounded-lg shadow p-3 mb-2 cursor-pointer animate-fade-in transition-shadow hover:shadow-md ${justDropped ? 'animate-settle' : ''}`}
        >
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold text-sm text-gray-800">{task.title}</p>
                {!isStandalone && (
                    <button
                        onClick={handleApprove}
                        onPointerDown={(e) => e.stopPropagation()}
                        className={`text-xs px-2 py-0.5 rounded-full whitespace-nowrap transition-colors ${isApproved ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'}`}
                    >
                        {isApproved ? '✓ Aprovado' : 'Aprovar'}
                    </button>
                )}
            </div>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
```

- [ ] **Step 5: Update `TaskCardPreview.jsx`**

Replace the file contents:

```jsx
export default function TaskCardPreview({ task, isStandalone }) {
    const isApproved = task.client_approval_status === 'Aprovado';

    return (
        <div className="bg-white rounded-lg shadow-2xl p-3 w-64 -rotate-3 scale-[1.04] cursor-grabbing">
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold text-sm text-gray-800">{task.title}</p>
                {!isStandalone && (
                    <span className={`text-xs px-2 py-0.5 rounded-full whitespace-nowrap ${isApproved ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'}`}>
                        {isApproved ? '✓ Aprovado' : 'Aprovar'}
                    </span>
                )}
            </div>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
```

- [ ] **Step 6: Update `TaskModal.jsx`**

In `resources/js/islands/kanban/TaskModal.jsx`, change the function signature:

```jsx
export default function TaskModal({ task, onClose }) {
```

to:

```jsx
export default function TaskModal({ task, isStandalone, onClose }) {
```

and replace:

```jsx
                <h2 className="font-display text-lg mb-2">{task.title}</h2>
                <a href={`/tasks/${task.id}/edit`} className="text-xs text-brand-purple transition-colors hover:text-brand-magenta">Editar tarefa completa</a>
```

with:

```jsx
                <h2 className="font-display text-lg mb-2">{task.title}</h2>
                {!isStandalone && (
                    <a href={`/tasks/${task.id}/edit`} className="text-xs text-brand-purple transition-colors hover:text-brand-magenta">Editar tarefa completa</a>
                )}
```

- [ ] **Step 7: Build the frontend**

Run: `npm run build`
Expected: build succeeds with no errors.

- [ ] **Step 8: Run the full PHP suite one more time (nothing here should touch it, but confirm no accidental regression)**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 9: Manually verify both board modes in the browser**

Run: `php artisan serve` (and `npm run dev` if you want HMR).
- Open an existing project's board (`/tasks/board/{project}`): confirm the "Aprovar" button, content-type dropdown in the quick-create form, and "Editar tarefa completa" link are all still present and working exactly as before.
- Create a standalone board from `/tasks` (Task 14), open it: confirm the quick-create form has no content-type dropdown, cards have no "Aprovar" button, and the task modal has no "Editar tarefa completa" link. Drag a card between columns and confirm it persists after a page reload. Add a checklist item and confirm it saves.

- [ ] **Step 10: Commit**

```bash
git add resources/js/islands/kanban
git commit -m "Add standalone-board mode to the Kanban React island"
```

---

## Post-plan verification

After all 15 tasks are merged, run the full suite once more and confirm the migrations apply cleanly from scratch:

```bash
php artisan test
php artisan migrate:fresh --seed
```
