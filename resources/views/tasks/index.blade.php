<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tarefas</h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">

        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        <p class="text-sm text-gray-500 mb-4">Escolha um projeto para abrir o quadro de tarefas.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($projects as $project)
                <a href="{{ route('tasks.board', $project) }}"
                   class="bg-white shadow rounded-lg p-5 hover:shadow-md transition">
                    <p class="font-semibold text-gray-800">{{ $project->title }}</p>
                    <p class="text-sm text-gray-500">{{ $project->client->name }}</p>
                </a>
            @empty
                <p class="text-gray-400">Nenhum projeto encontrado.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
