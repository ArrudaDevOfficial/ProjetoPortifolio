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
