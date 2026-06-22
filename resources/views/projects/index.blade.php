<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Projetos</h2>
            @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                <a href="{{ route('projects.create') }}"
                   class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                    + Novo Projeto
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Início</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Término</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($projects as $project)
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $project->title }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $project->client->name }}</td>
                            <td class="px-6 py-4 text-sm">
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
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $project->start_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $project->end_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm flex gap-2">
                                <a href="{{ route('projects.show', $project) }}"
                                   class="text-don-blue hover:underline">Ver</a>
                                @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                                    <a href="{{ route('projects.edit', $project) }}"
                                       class="text-yellow-600 hover:underline">Editar</a>
                                    <form action="{{ route('projects.destroy', $project) }}" method="POST"
                                          onsubmit="return confirm('Deseja remover este projeto?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 hover:underline">Remover</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-400">Nenhum projeto cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">
                {{ $projects->links() }}
            </div>
        </div>
    </div>
</x-app-layout>