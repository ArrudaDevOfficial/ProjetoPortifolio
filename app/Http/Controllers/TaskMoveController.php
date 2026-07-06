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
