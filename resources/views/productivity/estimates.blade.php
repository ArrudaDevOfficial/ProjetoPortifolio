<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tipos de atividade</h2>
            <a href="{{ route('admin.productivity') }}" class="text-sm text-gray-500 hover:text-gray-700">← Voltar para Produtividade</a>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">

        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="p-4 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
        @endif

        {{-- Lista de tipos existentes --}}
        <div class="bg-white shadow rounded-lg p-6">
            <p class="text-sm text-gray-500 mb-4">
                Cada tipo de atividade tem um tempo padrão estimado, usado para calcular a eficiência dos funcionários.
            </p>

            <div class="space-y-3">
                @foreach($contentTypes as $type)
                    <form action="{{ route('admin.content-types.update', $type) }}" method="POST"
                          class="flex items-center justify-between border-b pb-3 last:border-0 gap-3">
                        @csrf
                        @method('PUT')

                        <input type="text" name="name" value="{{ $type->name }}"
                               class="flex-1 border border-gray-300 rounded px-3 py-2 text-sm">

                        <div class="flex items-center gap-1">
                            <input type="number" step="0.5" min="0.5" max="200" name="estimated_hours"
                                   value="{{ $type->estimated_hours }}"
                                   class="w-20 border border-gray-300 rounded px-3 py-2 text-sm text-right">
                            <span class="text-xs text-gray-400">h</span>
                        </div>

                        <label class="flex items-center gap-1 text-xs text-gray-500">
                            <input type="checkbox" name="is_active" value="1" {{ $type->is_active ? 'checked' : '' }}>
                            Ativo
                        </label>

                        <button type="submit" class="text-don-blue text-sm hover:underline">Salvar</button>

                        @if(!$type->tasks()->exists())
                            <button type="button"
                                    onclick="document.getElementById('delete-{{ $type->id }}').submit()"
                                    class="text-red-500 text-sm hover:underline">Remover</button>
                            <form id="delete-{{ $type->id }}" action="{{ route('admin.content-types.destroy', $type) }}" method="POST" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endif
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Criar novo tipo --}}
        <div class="bg-white shadow rounded-lg p-6">
            <p class="text-sm font-medium text-gray-700 mb-3">Criar novo tipo de atividade</p>
            <form action="{{ route('admin.content-types.store') }}" method="POST" class="flex items-end gap-3">
                @csrf
                <div class="flex-1">
                    <label class="text-xs text-gray-500">Nome</label>
                    <input type="text" name="name" placeholder="Ex: Reels, Carrossel, Thumbnail" value="{{ old('name') }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-gray-500">Tempo estimado (h)</label>
                    <input type="number" step="0.5" min="0.5" max="200" name="estimated_hours" value="{{ old('estimated_hours', 2) }}"
                           class="w-24 border border-gray-300 rounded px-3 py-2 text-sm">
                </div>
                <button type="submit"
                        class="text-white px-4 py-2 rounded text-sm font-medium transition"
                        style="background: linear-gradient(135deg, #233ce6, #ff1b6c);">
                    Adicionar
                </button>
            </form>
        </div>

    </div>
</x-app-layout>