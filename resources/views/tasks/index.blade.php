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

        <div class="mt-10">
            <h3 class="font-display text-lg text-gray-800 mb-1">⚡ Quadros Independentes</h3>
            <p class="text-sm text-gray-500 mb-4">Quadros de gestão interna, sem cliente vinculado.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($boards as $board)
                    <a href="{{ route('tasks.boards.show', $board) }}"
                       class="bg-white shadow rounded-lg p-5 hover:shadow-md transition border-t-4"
                       style="border-top-color: {{ $board->color }}">
                        <p class="font-semibold text-gray-800">{{ $board->name }}</p>
                    </a>
                @endforeach

                @if($isAdminOrManager)
                    <button
                        type="button"
                        x-data
                        x-on:click="$dispatch('open-modal', 'create-board')"
                        class="bg-white shadow rounded-lg p-5 hover:shadow-md transition border-2 border-dashed border-gray-300 text-gray-500 hover:text-brand-purple hover:border-brand-purple text-center"
                    >
                        + Criar quadro
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($isAdminOrManager)
        <x-modal name="create-board" focusable>
            <form
                x-data="{ name: '', color: '#5b3df0', errorMessage: '' }"
                x-on:submit.prevent="
                    axios.post('{{ route('tasks.boards.store') }}', { name, color })
                        .then(() => window.location.reload())
                        .catch((error) => { errorMessage = error.response?.data?.data?.errors?.name?.[0] ?? 'Não foi possível criar o quadro.'; })
                "
                class="p-6"
            >
                <h2 class="font-display text-lg text-gray-800 mb-4">Criar quadro independente</h2>

                <x-input-label for="board-name" value="Nome" />
                <x-text-input id="board-name" x-model="name" type="text" class="mt-1 block w-full" required autofocus />
                <p x-show="errorMessage" x-text="errorMessage" class="text-sm text-red-600 mt-2"></p>

                <div class="mt-4">
                    <x-input-label for="board-color" value="Cor" />
                    <input id="board-color" x-model="color" type="color" class="mt-1 w-12 h-8 rounded cursor-pointer border-0 p-0 bg-transparent" />
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <x-secondary-button x-on:click="$dispatch('close-modal', 'create-board')">Cancelar</x-secondary-button>
                    <x-primary-button>Criar</x-primary-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
