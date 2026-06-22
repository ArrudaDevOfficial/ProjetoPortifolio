<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tarefas</h2>
            @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                <a href="{{ route('tasks.create') }}"
                   class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                    + Nova Tarefa
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">

        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Título</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Projeto</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Responsável</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prazo</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aprovação</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($tasks as $task)
                        @php
                            $approvalColors = [
                                'Pendente'  => 'bg-yellow-100 text-yellow-700',
                                'Aprovado'  => 'bg-green-100 text-green-700',
                                'Rejeitado' => 'bg-red-100 text-red-700',
                            ];
                        @endphp
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $task->title }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $task->project->title }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $task->employee->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $task->contentType->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $task->due_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-full text-xs {{ $approvalColors[$task->client_approval_status] ?? '' }}">
                                    {{ $task->client_approval_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm flex gap-2">
                                <a href="{{ route('tasks.show', $task) }}"
                                   class="text-don-blue hover:underline">Ver</a>
                                @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                                    <a href="{{ route('tasks.edit', $task) }}"
                                       class="text-yellow-600 hover:underline">Editar</a>
                                    <form action="{{ route('tasks.destroy', $task) }}" method="POST"
                                          onsubmit="return confirm('Deseja remover esta tarefa?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 hover:underline">Remover</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-400">Nenhuma tarefa encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">
                {{ $tasks->links() }}
            </div>
        </div>
    </div>
</x-app-layout>