<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Task;
use App\Models\Project;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Eventos manuais
        $events = $user->isAdmin()
            ? Event::with('employee')->get()
            : Event::where('employee_id', $user->id)->get();

        // Tarefas com prazo
        $tasks = $user->isAdmin()
            ? Task::with('employee', 'project.client')->whereNotNull('due_date')->get()
            : Task::where('employee_id', $user->id)->whereNotNull('due_date')->get();

        // Projetos com prazo
        $projects = $user->isAdmin()
            ? Project::with('client')->whereNotNull('end_date')->get()
            : Project::whereHas('assignments', fn($q) => $q->where('employee_id', $user->id))
                ->whereNotNull('end_date')->get();

        // Monta array de eventos para o calendário
        $calendarEvents = collect();

        // Eventos manuais
        foreach ($events as $event) {
            $calendarEvents->push([
                'id'    => 'event-' . $event->id,
                'title' => $event->title,
                'start' => $event->starts_at->toIso8601String(),
                'end'   => $event->ends_at?->toIso8601String(),
                'color' => $event->color,
                'type'  => 'event',
                'url'   => null,
            ]);
        }

        // Tarefas — cor rosa da Don
        foreach ($tasks as $task) {
            $calendarEvents->push([
                'id'    => 'task-' . $task->id,
                'title' => '📋 ' . $task->title,
                'start' => $task->due_date->toDateString(),
                'color' => '#ff1b6c',
                'type'  => 'task',
                'url'   => route('tasks.show', $task->id),
            ]);
        }

        // Projetos — cor azul da Don
        foreach ($projects as $project) {
            $calendarEvents->push([
                'id'    => 'project-' . $project->id,
                'title' => '📁 ' . $project->title,
                'start' => $project->end_date->toDateString(),
                'color' => '#233ce6',
                'type'  => 'project',
                'url'   => route('projects.show', $project->id),
            ]);
        }

        return view('agenda.index', [
            'calendarEvents' => $calendarEvents->toJson(),
            'events'         => $events,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'required|in:reuniao,atividade_extra,outro',
            'starts_at'   => 'required|date',
            'ends_at'     => 'nullable|date|after_or_equal:starts_at',
            'color'       => 'nullable|string|max:7',
        ]);

        Event::create([
            'employee_id' => auth()->id(),
            'title'       => $request->title,
            'description' => $request->description,
            'type'        => $request->type,
            'starts_at'   => $request->starts_at,
            'ends_at'     => $request->ends_at,
            'color'       => $request->color ?? '#233ce6',
        ]);

        return redirect()->route('agenda.index')
            ->with('success', 'Evento adicionado à agenda.');
    }

    public function destroy(Event $event)
    {
        $event->delete();

        return redirect()->route('agenda.index')
            ->with('success', 'Evento removido.');
    }
}