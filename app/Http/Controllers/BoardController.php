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
