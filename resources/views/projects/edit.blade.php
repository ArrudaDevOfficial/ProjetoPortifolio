<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar Projeto</h2>
    </x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('projects.update', $project) }}" method="POST">
                @csrf
                @method('PUT')

                @php
                    $assignedIds     = $project->assignments->pluck('employee_id')->toArray();
                    $responsibleId   = $project->assignments->where('is_responsible', true)->first()?->employee_id;
                @endphp

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Cliente</label>
                    <select name="client_id" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}"
                                {{ old('client_id', $project->client_id) == $client->id ? 'selected' : '' }}>
                                {{ $client->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Título</label>
                    <input type="text" name="title" value="{{ old('title', $project->title) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Descrição</label>
                    <textarea name="description" rows="3"
                              class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">{{ old('description', $project->description) }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Data de início</label>
                        <input type="date" name="start_date"
                               value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}"
                               class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Data de término</label>
                        <input type="date" name="end_date"
                               value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}"
                               class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        <option value="Em andamento" {{ old('status', $project->status) == 'Em andamento' ? 'selected' : '' }}>Em andamento</option>
                        <option value="Pausado"      {{ old('status', $project->status) == 'Pausado'      ? 'selected' : '' }}>Pausado</option>
                        <option value="Finalizado"   {{ old('status', $project->status) == 'Finalizado'   ? 'selected' : '' }}>Finalizado</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Funcionários</label>
                    <select name="employees[]" multiple
                            class="mt-1 block w-full border border-gray-300 rounded px-3 py-2 h-32">
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}"
                                {{ in_array($employee->id, old('employees', $assignedIds)) ? 'selected' : '' }}>
                                {{ $employee->name }} ({{ $employee->role }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Segure Ctrl para selecionar mais de um.</p>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700">Responsável principal</label>
                    <select name="responsible" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">Selecione...</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}"
                                {{ old('responsible', $responsibleId) == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                        Atualizar
                    </button>
                    <a href="{{ route('projects.index') }}"
                       class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>