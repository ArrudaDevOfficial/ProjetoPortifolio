<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Project;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function create()
    {
        $projects     = Project::with('client')->where('status', 'Em andamento')->orderBy('title')->get();
    $employees    = Employee::where('is_active', true)->orderBy('name')->get();
    $contentTypes = \App\Models\ContentType::where('is_active', true)->orderBy('name')->get();
    return view('tasks.create', compact('projects', 'employees', 'contentTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
    'project_id'       => 'required|exists:projects,id',
    'employee_id'      => 'required|exists:employees,id',
    'title'            => 'required|string|max:255',
    'description'      => 'nullable|string',
    'content_type_id'  => 'required|exists:content_types,id',
    'due_date'         => 'nullable|date',
    'drive_link'       => 'nullable|url|max:500',
]);

Task::create([
    'project_id'             => $request->project_id,
    'employee_id'            => $request->employee_id,
    'title'                  => $request->title,
    'description'            => $request->description,
    'content_type_id'        => $request->content_type_id,
    'due_date'               => $request->due_date,
    'drive_link'             => $request->drive_link,
    'client_approval_status' => 'Pendente',
]);

        return redirect()->route('tasks.index')
            ->with('success', 'Tarefa criada com sucesso.');
    }

    public function show(Task $task)
    {
        if (!$task->project_id) {
            return redirect()->route('tasks.boards.show', $task->column->board_id)
                ->with('success', 'Esta tarefa pertence a um quadro independente.');
        }

        $task->load('project.client', 'employee', 'comments.employee', 'history.employee', 'contentType');
        return view('tasks.show', compact('task'));
    }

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

    public function update(Request $request, Task $task)
    {
        $request->validate([
    'project_id'             => 'required|exists:projects,id',
    'employee_id'            => 'required|exists:employees,id',
    'title'                  => 'required|string|max:255',
    'description'            => 'nullable|string',
    'content_type_id'        => 'required|exists:content_types,id',
    'due_date'               => 'nullable|date',
    'drive_link'             => 'nullable|url|max:500',
    'client_approval_status' => 'required|in:Pendente,Aprovado,Rejeitado',
    'client_feedback'        => 'nullable|string',
]);

        // Registra no histórico os campos alterados
        $fields = ['title', 'description', 'content_type_id', 'due_date', 'client_approval_status'];
        foreach ($fields as $field) {
            if ($task->$field != $request->$field) {
                $task->history()->create([
                    'employee_id'  => auth()->id(),
                    'field_changed'=> $field,
                    'old_value'    => $task->$field,
                    'new_value'    => $request->$field,
                ]);
            }
        }

        // Marca approved_at se status mudou para Aprovado
        $approvedAt = $task->approved_at;
        if ($request->client_approval_status === 'Aprovado' && !$task->approved_at) {
            $approvedAt = now();
        }

        $task->update([
    'project_id'            => $request->project_id,
    'employee_id'           => $request->employee_id,
    'title'                 => $request->title,
    'description'           => $request->description,
    'due_date'              => $request->due_date,
    'drive_link'            => $request->drive_link,
    'client_approval_status'=> $request->client_approval_status,
    'client_feedback'       => $request->client_feedback,
    'approved_at'           => $approvedAt,
]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Tarefa atualizada com sucesso.');
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'Tarefa removida com sucesso.');
    }

    // Marca a tarefa como publicada
    public function publish(Task $task)
    {
        $task->update(['published_at' => now()]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Tarefa marcada como publicada.');
    }

    public function toggleApproval(Task $task): JsonResponse
    {
        $newStatus = $task->client_approval_status === 'Aprovado' ? 'Pendente' : 'Aprovado';

        $task->history()->create([
            'employee_id' => auth()->id(),
            'field_changed' => 'client_approval_status',
            'old_value' => $task->client_approval_status,
            'new_value' => $newStatus,
        ]);

        $task->update([
            'client_approval_status' => $newStatus,
            'approved_at' => $newStatus === 'Aprovado' ? ($task->approved_at ?? now()) : $task->approved_at,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $newStatus === 'Aprovado' ? 'Tarefa aprovada.' : 'Aprovação da tarefa revertida.',
            'data' => ['task' => $task->fresh()],
        ]);
    }
}