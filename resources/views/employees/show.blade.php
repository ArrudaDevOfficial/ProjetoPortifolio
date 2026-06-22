<x-app-layout>
    <x-slot name="header">
    <div class="flex justify-between items-center">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.employees.index') }}"
               class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $employee->name }}</h2>
        </div>
            <a href="{{ route('admin.employees.edit', $employee) }}"
               class="bg-don-pink text-white px-4 py-2 rounded hover:bg-don-pink">
                Editar
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Informações do funcionário</h3>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-gray-500">E-mail</dt>
                    <dd class="text-gray-900">{{ $employee->email }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Cargo</dt>
                    <dd class="text-gray-900 capitalize">{{ $employee->role }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Status</dt>
                    <dd>
                        @if($employee->is_active)
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">Ativo</span>
                        @else
                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs">Inativo</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Cadastrado em</dt>
                    <dd class="text-gray-900">{{ $employee->created_at->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Projetos atribuídos</h3>
            @forelse($employee->projectAssignments as $assignment)
                <div class="flex justify-between items-center py-2 border-b last:border-0">
                    <span class="text-sm text-gray-900">{{ $assignment->project->title }}</span>
                    <span class="text-xs text-gray-500 capitalize">{{ $assignment->role_in_project ?? '—' }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhum projeto atribuído.</p>
            @endforelse
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Tarefas</h3>
            @forelse($employee->tasks as $task)
                <div class="flex justify-between items-center py-2 border-b last:border-0">
                    <span class="text-sm text-gray-900">{{ $task->title }}</span>
                    <span class="text-xs text-gray-500">{{ $task->client_approval_status }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhuma tarefa atribuída.</p>
            @endforelse
        </div>

    </div>
</x-app-layout>