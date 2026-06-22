<x-app-layout>
    <x-slot name="header">
    <div class="flex justify-between items-center">
        <div class="flex items-center gap-3">
            <a href="{{ route('projects.index') }}"
               class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
        </div>
            @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                <a href="{{ route('projects.edit', $project) }}"
                   class="bg-don-pink text-white px-4 py-2 rounded hover:bg-don-pink">
                    Editar
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-6 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Informações do projeto</h3>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-gray-500">Cliente</dt>
                    <dd class="text-gray-900">{{ $project->client->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Status</dt>
                    <dd>
                        @php
                            $colors = [
                                'Em andamento' => 'bg-blue-100 text-blue-700',
                                'Pausado'      => 'bg-yellow-100 text-yellow-700',
                                'Finalizado'   => 'bg-green-100 text-green-700',
                            ];
                        @endphp
                        <span class="px-2 py-1 rounded-full text-xs {{ $colors[$project->status] ?? '' }}">
                            {{ $project->status }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Início</dt>
                    <dd class="text-gray-900">{{ $project->start_date?->format('d/m/Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Término</dt>
                    <dd class="text-gray-900">{{ $project->end_date?->format('d/m/Y') ?? '—' }}</dd>
                </div>
                @if($project->description)
                <div class="col-span-2">
                    <dt class="text-gray-500">Descrição</dt>
                    <dd class="text-gray-900">{{ $project->description }}</dd>
                </div>
                @endif
            </dl>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Equipe</h3>
            @forelse($project->assignments as $assignment)
                <div class="flex justify-between items-center py-2 border-b last:border-0">
                    <span class="text-sm text-gray-900">{{ $assignment->employee->name }}</span>
                    <div class="flex items-center gap-2">
                        @if($assignment->is_responsible)
                            <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs">Responsável</span>
                        @endif
                        <span class="text-xs text-gray-500 capitalize">{{ $assignment->employee->role }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhum funcionário atribuído.</p>
            @endforelse
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Tarefas</h3>
            @forelse($project->tasks as $task)
                <div class="flex justify-between items-center py-2 border-b last:border-0">
                    <span class="text-sm text-gray-900">{{ $task->title }}</span>
                    <span class="text-xs text-gray-500">{{ $task->client_approval_status }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhuma tarefa cadastrada.</p>
            @endforelse
        </div>

    </div>
</x-app-layout>