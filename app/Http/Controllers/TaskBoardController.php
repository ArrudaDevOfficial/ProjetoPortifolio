<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuickTaskRequest;
use App\Http\Requests\UpdateTaskDetailsRequest;
use App\Models\Board;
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

    private const DEFAULT_COLUMN_COLORS = ['#5b3df0', '#e8348f', '#ff6b35', '#0a0a0a'];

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

    public function updateDetails(UpdateTaskDetailsRequest $request, Task $task): JsonResponse
    {
        $task->update($request->only(['title', 'description', 'drive_link']));

        return response()->json([
            'status' => 'success',
            'message' => 'Tarefa atualizada.',
            'data' => ['task' => $task->fresh()],
        ]);
    }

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
                    'color' => $column->color,
                    'position' => $column->position,
                    'tasks' => $column->tasks->map(function ($task) use ($isAdminOrManager, $employee) {
                        return $this->serializeTask($task, $isAdminOrManager, $employee->id);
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

    private function serializeTask(Task $task, bool $isAdminOrManager, int $employeeId): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'drive_link' => $task->drive_link,
            'position' => $task->position,
            'employee' => ['id' => $task->employee->id, 'name' => $task->employee->name],
            'content_type' => $task->contentType
                ? ['id' => $task->contentType->id, 'name' => $task->contentType->name]
                : null,
            'due_date' => optional($task->due_date)->toDateString(),
            'checklist_total' => $task->checklistItems->count(),
            'checklist_done' => $task->checklistItems->where('is_done', true)->count(),
            'client_approval_status' => $task->client_approval_status,
            'can_edit' => $isAdminOrManager || $task->employee_id === $employeeId,
        ];
    }

    private function seedDefaultColumns(Project $project): void
    {
        DB::transaction(function () use ($project) {
            $firstColumn = null;

            foreach (self::DEFAULT_COLUMNS as $index => $title) {
                $column = TaskColumn::create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'color' => self::DEFAULT_COLUMN_COLORS[$index] ?? '#5b3df0',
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
