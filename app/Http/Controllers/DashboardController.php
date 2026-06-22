<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $data = [
            'totalClients'    => 0,
            'totalEmployees'  => 0,
            'totalProjects'   => 0,
            'projectsAtivos'  => 0,
            'totalTasks'      => 0,
            'tasksPendentes'  => 0,
            'tasksAprovadas'  => 0,
            'tasksRejeitadas' => 0,
            'recentTasks'     => collect(),
            'recentProjects'  => collect(),
        ];

        if ($user->isAdmin()) {
            $data['totalClients']    = Client::count();
            $data['totalEmployees']  = Employee::count();
            $data['totalProjects']   = Project::count();
            $data['projectsAtivos']  = Project::where('status', 'Em andamento')->count();
            $data['totalTasks']      = Task::count();
            $data['tasksPendentes']  = Task::where('client_approval_status', 'Pendente')->count();
            $data['tasksAprovadas']  = Task::where('client_approval_status', 'Aprovado')->count();
            $data['tasksRejeitadas'] = Task::where('client_approval_status', 'Rejeitado')->count();
            $data['recentTasks']     = Task::with('project.client', 'employee')
                                        ->orderBy('created_at', 'desc')
                                        ->limit(5)
                                        ->get();
            $data['recentProjects']  = Project::with('client')
                                        ->orderBy('created_at', 'desc')
                                        ->limit(5)
                                        ->get();
        } else {
            $data['totalTasks']      = Task::where('employee_id', $user->id)->count();
            $data['tasksPendentes']  = Task::where('employee_id', $user->id)->where('client_approval_status', 'Pendente')->count();
            $data['tasksAprovadas']  = Task::where('employee_id', $user->id)->where('client_approval_status', 'Aprovado')->count();
            $data['tasksRejeitadas'] = Task::where('employee_id', $user->id)->where('client_approval_status', 'Rejeitado')->count();
            $data['recentTasks']     = Task::with('project.client')
                                        ->where('employee_id', $user->id)
                                        ->orderBy('due_date')
                                        ->limit(5)
                                        ->get();
        }

        return view('dashboard', $data);
    }
}