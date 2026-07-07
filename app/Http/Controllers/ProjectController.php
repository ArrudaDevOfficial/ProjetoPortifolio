<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index()
    {
        $projects = Project::with('client')->orderBy('created_at', 'desc')->paginate(10);
        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        $clients   = Client::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('is_active', true)->orderBy('name')->get();
        return view('projects.create', compact('clients', 'employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id'   => 'required|exists:clients,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'required|in:Em andamento,Pausado,Finalizado',
            'employees'   => 'nullable|array',
            'employees.*' => 'exists:employees,id',
            'responsible' => 'nullable|exists:employees,id',
        ]);

        $project = Project::create($request->only(
            'client_id', 'title', 'description', 'start_date', 'end_date', 'status'
        ));

        // Atribui funcionários ao projeto
        if ($request->filled('employees')) {
            foreach ($request->employees as $employeeId) {
                $project->assignments()->create([
                    'employee_id'     => $employeeId,
                    'is_responsible'  => $employeeId == $request->responsible,
                    'role_in_project' => null,
                ]);
            }
        }

        return redirect()->route('projects.index')
            ->with('success', 'Projeto criado com sucesso.');
    }

    public function show(Project $project)
    {
        $project->load('client', 'assignments.employee', 'tasks');
        return view('projects.show', compact('project'));
    }

    public function edit(Project $project)
    {
        $clients   = Client::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('is_active', true)->orderBy('name')->get();
        $project->load('assignments');
        return view('projects.edit', compact('project', 'clients', 'employees'));
    }

    public function update(Request $request, Project $project)
    {
        $request->validate([
            'client_id'   => 'required|exists:clients,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'required|in:Em andamento,Pausado,Finalizado',
            'employees'   => 'nullable|array',
            'employees.*' => 'exists:employees,id',
            'responsible' => 'nullable|exists:employees,id',
        ]);

        $project->update($request->only(
            'client_id', 'title', 'description', 'start_date', 'end_date', 'status'
        ));

        // Recria as atribuições
        $project->assignments()->delete();

        if ($request->filled('employees')) {
            foreach ($request->employees as $employeeId) {
                $project->assignments()->create([
                    'employee_id'    => $employeeId,
                    'is_responsible' => $employeeId == $request->responsible,
                    'role_in_project'=> null,
                ]);
            }
        }

        return redirect()->route('projects.index')
            ->with('success', 'Projeto atualizado com sucesso.');
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Projeto removido com sucesso.');
    }

    public function toggleApproval(Project $project): JsonResponse
    {
        $newStatus = $project->client_approval_status === 'Aprovado' ? 'Pendente' : 'Aprovado';

        $project->update([
            'client_approval_status' => $newStatus,
            'approved_at' => $newStatus === 'Aprovado' ? ($project->approved_at ?? now()) : $project->approved_at,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $newStatus === 'Aprovado' ? 'Projeto aprovado.' : 'Aprovação do projeto revertida.',
            'data' => ['project' => $project->fresh()],
        ]);
    }
}