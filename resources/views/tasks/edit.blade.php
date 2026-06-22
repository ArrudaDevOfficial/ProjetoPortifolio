<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar Tarefa</h2>
    </x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('tasks.update', $task) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Projeto</label>
                    <select name="project_id" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}"
                                {{ old('project_id', $task->project_id) == $project->id ? 'selected' : '' }}>
                                {{ $project->client->name }} — {{ $project->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('project_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Responsável</label>
                    <select name="employee_id" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}"
                                {{ old('employee_id', $task->employee_id) == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }} ({{ $employee->role }})
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Título</label>
                    <input type="text" name="title" value="{{ old('title', $task->title) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Descrição / Briefing</label>
                    <textarea name="description" rows="4"
                              class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">{{ old('description', $task->description) }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tipo de conteúdo</label>
                        <select name="content_type_id" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                            @foreach($contentTypes as $type)
                                <option value="{{ $type->id }}"
                                    {{ old('content_type_id', $task->content_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('content_type_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Prazo</label>
                        <input type="date" name="due_date"
                               value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"
                               class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Link do Google Drive</label>
                    <input type="url" name="drive_link" value="{{ old('drive_link', $task->drive_link) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                </div>

                @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Status de aprovação</label>
                    <select name="client_approval_status" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        <option value="Pendente"  {{ old('client_approval_status', $task->client_approval_status) == 'Pendente'  ? 'selected' : '' }}>Pendente</option>
                        <option value="Aprovado"  {{ old('client_approval_status', $task->client_approval_status) == 'Aprovado'  ? 'selected' : '' }}>Aprovado</option>
                        <option value="Rejeitado" {{ old('client_approval_status', $task->client_approval_status) == 'Rejeitado' ? 'selected' : '' }}>Rejeitado</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Feedback do cliente</label>
                    <textarea name="client_feedback" rows="3"
                              class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">{{ old('client_feedback', $task->client_feedback) }}</textarea>
                </div>
                @else
                    <input type="hidden" name="client_approval_status" value="{{ $task->client_approval_status }}">
                @endif

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                        Atualizar
                    </button>
                    <a href="{{ route('tasks.show', $task) }}"
                       class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>