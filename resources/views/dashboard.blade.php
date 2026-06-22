<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Olá, {{ auth()->user()->name }} 👋
            <span class="text-sm font-normal text-gray-400 ml-2 capitalize">{{ auth()->user()->role }}</span>
        </h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

        {{-- Cards de resumo --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @if(auth()->user()->isAdmin())
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Clientes</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalClients }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Funcionários</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalEmployees }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Projetos ativos</p>
                    <p class="text-3xl font-bold text-don-blue">{{ $projectsAtivos }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Total de tarefas</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalTasks }}</p>
                </div>
            @else
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Minhas tarefas</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalTasks }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Pendentes</p>
                    <p class="text-3xl font-bold text-yellow-500">{{ $tasksPendentes }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Aprovadas</p>
                    <p class="text-3xl font-bold text-green-600">{{ $tasksAprovadas }}</p>
                </div>
                <div class="bg-white shadow rounded-lg p-5 flex flex-col gap-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Rejeitadas</p>
                    <p class="text-3xl font-bold text-red-500">{{ $tasksRejeitadas }}</p>
                </div>
            @endif
        </div>

        {{-- Gráficos radiais + projetos recentes --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            {{-- Radial: Aprovação de tarefas --}}
            <div class="bg-white shadow rounded-lg p-6 flex flex-col items-center">
                <p class="text-sm font-medium text-gray-500 mb-4">Aprovação de tarefas</p>
                @php
                    $total     = max($totalTasks, 1);
                    $aprovPct  = round(($tasksAprovadas  / $total) * 100);
                    $pendPct   = round(($tasksPendentes  / $total) * 100);
                    $rejPct    = round(($tasksRejeitadas / $total) * 100);

                    $aprovDash = round(($aprovPct / 100) * 283);
                    $pendDash  = round(($pendPct  / 100) * 283);
                    $rejDash   = round(($rejPct   / 100) * 283);
                @endphp

                <div class="relative w-36 h-36">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#f3f4f6" stroke-width="10"/>
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#22c55e" stroke-width="10"
                                stroke-dasharray="{{ $aprovDash }} 283"
                                stroke-dashoffset="0" stroke-linecap="round"/>
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#eab308" stroke-width="10"
                                stroke-dasharray="{{ $pendDash }} 283"
                                stroke-dashoffset="-{{ $aprovDash }}" stroke-linecap="round"/>
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#ef4444" stroke-width="10"
                                stroke-dasharray="{{ $rejDash }} 283"
                                stroke-dashoffset="-{{ $aprovDash + $pendDash }}" stroke-linecap="round"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-bold text-gray-800">{{ $aprovPct }}%</span>
                        <span class="text-xs text-gray-400">aprovadas</span>
                    </div>
                </div>

                <div class="mt-4 space-y-1 w-full">
                    <div class="flex justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span>Aprovadas</span>
                        <span>{{ $tasksAprovadas }} ({{ $aprovPct }}%)</span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-yellow-400 inline-block"></span>Pendentes</span>
                        <span>{{ $tasksPendentes }} ({{ $pendPct }}%)</span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span>Rejeitadas</span>
                        <span>{{ $tasksRejeitadas }} ({{ $rejPct }}%)</span>
                    </div>
                </div>
            </div>

            {{-- Radial: Status dos projetos (só admin) --}}
            @if(auth()->user()->isAdmin())
            <div class="bg-white shadow rounded-lg p-6 flex flex-col items-center">
                <p class="text-sm font-medium text-gray-500 mb-4">Status dos projetos</p>
                @php
                    $totalP     = max($totalProjects, 1);
                    $ativoPct   = round(($projectsAtivos / $totalP) * 100);
                    $ativoDash  = round(($ativoPct / 100) * 283);
                    $restoPct   = 100 - $ativoPct;
                    $restoDash  = 283 - $ativoDash;
                @endphp

                <div class="relative w-36 h-36">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#f3f4f6" stroke-width="10"/>
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#3b82f6" stroke-width="10"
                                stroke-dasharray="{{ $ativoDash }} 283"
                                stroke-dashoffset="0" stroke-linecap="round"/>
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#d1d5db" stroke-width="10"
                                stroke-dasharray="{{ $restoDash }} 283"
                                stroke-dashoffset="-{{ $ativoDash }}" stroke-linecap="round"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-bold text-gray-800">{{ $ativoPct }}%</span>
                        <span class="text-xs text-gray-400">em andamento</span>
                    </div>
                </div>

                <div class="mt-4 space-y-1 w-full">
                    <div class="flex justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-500 inline-block"></span>Em andamento</span>
                        <span>{{ $projectsAtivos }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-gray-300 inline-block"></span>Pausados / Finalizados</span>
                        <span>{{ $totalProjects - $projectsAtivos }}</span>
                    </div>
                </div>
            </div>
            @endif

            {{-- Tarefas por prazo --}}
            <div class="bg-white shadow rounded-lg p-6 flex flex-col">
                <p class="text-sm font-medium text-gray-500 mb-4">Tarefas por prazo</p>
                @php
                    $atrasadas  = $recentTasks->filter(fn($t) => $t->due_date && $t->due_date->isPast() && $t->client_approval_status !== 'Aprovado')->count();
                    $hoje       = $recentTasks->filter(fn($t) => $t->due_date && $t->due_date->isToday())->count();
                    $futuras    = $recentTasks->filter(fn($t) => $t->due_date && $t->due_date->isFuture())->count();
                    $semPrazo   = $recentTasks->filter(fn($t) => !$t->due_date)->count();
                @endphp

                <div class="space-y-3 flex-1">
                    <div>
                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                            <span>Atrasadas</span><span class="font-medium text-red-500">{{ $atrasadas }}</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-red-500 h-2 rounded-full" style="width: {{ $totalTasks > 0 ? round(($atrasadas / max($totalTasks,1)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                            <span>Vencem hoje</span><span class="font-medium text-orange-500">{{ $hoje }}</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-orange-400 h-2 rounded-full" style="width: {{ $totalTasks > 0 ? round(($hoje / max($totalTasks,1)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                            <span>Futuras</span><span class="font-medium text-blue-500">{{ $futuras }}</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $totalTasks > 0 ? round(($futuras / max($totalTasks,1)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                            <span>Sem prazo</span><span class="font-medium text-gray-400">{{ $semPrazo }}</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-gray-300 h-2 rounded-full" style="width: {{ $totalTasks > 0 ? round(($semPrazo / max($totalTasks,1)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Tabelas --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            {{-- Tarefas recentes --}}
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-medium text-gray-500">
                        {{ auth()->user()->isAdmin() ? 'Tarefas recentes' : 'Minhas tarefas' }}
                    </h3>
                    <a href="{{ route('tasks.index') }}" class="text-xs text-don-blue hover:underline">Ver todas</a>
                </div>

                @forelse($recentTasks as $task)
                    @php
                        $colors = [
                            'Pendente'  => 'bg-yellow-100 text-yellow-700',
                            'Aprovado'  => 'bg-green-100 text-green-700',
                            'Rejeitado' => 'bg-red-100 text-red-700',
                        ];
                        $atrasada = $task->due_date && $task->due_date->isPast() && $task->client_approval_status !== 'Aprovado';
                    @endphp
                    <a href="{{ route('tasks.show', $task) }}"
                       class="flex justify-between items-center py-2 border-b last:border-0 hover:bg-gray-50 px-1 rounded">
                        <div>
                            <p class="text-sm text-gray-900 flex items-center gap-1">
                                {{ $task->title }}
                                @if($atrasada)
                                    <span class="text-xs text-red-500">⚠ atrasada</span>
                                @endif
                            </p>
                            <p class="text-xs text-gray-400">{{ $task->project->client->name }} — {{ $task->project->title }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $colors[$task->client_approval_status] ?? '' }}">
                                {{ $task->client_approval_status }}
                            </span>
                            @if($task->due_date)
                                <span class="text-xs text-gray-400">{{ $task->due_date->format('d/m/Y') }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-gray-400">Nenhuma tarefa encontrada.</p>
                @endforelse
            </div>

            {{-- Projetos recentes — só admin --}}
            @if(auth()->user()->isAdmin())
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-medium text-gray-500">Projetos recentes</h3>
                    <a href="{{ route('projects.index') }}" class="text-xs text-don-blue hover:underline">Ver todos</a>
                </div>

                @forelse($recentProjects as $project)
                    @php
                        $projectColors = [
                            'Em andamento' => 'bg-blue-100 text-blue-700',
                            'Pausado'      => 'bg-yellow-100 text-yellow-700',
                            'Finalizado'   => 'bg-green-100 text-green-700',
                        ];
                    @endphp
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex justify-between items-center py-2 border-b last:border-0 hover:bg-gray-50 px-1 rounded">
                        <div>
                            <p class="text-sm text-gray-900">{{ $project->title }}</p>
                            <p class="text-xs text-gray-400">{{ $project->client->name }}</p>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $projectColors[$project->status] ?? '' }}">
                            {{ $project->status }}
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-gray-400">Nenhum projeto encontrado.</p>
                @endforelse
            </div>
            @endif

        </div>
    </div>
</x-app-layout>