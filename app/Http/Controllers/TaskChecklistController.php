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
