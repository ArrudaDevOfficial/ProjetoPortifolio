<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar Cliente</h2>
    </x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('admin.clients.update', $client) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Nome</label>
                    <input type="text" name="name" value="{{ old('name', $client->name) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">E-mail de contato</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $client->contact_email) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('contact_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Telefone / WhatsApp</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', $client->contact_phone) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Link do Google Drive</label>
                    <input type="url" name="drive_link" value="{{ old('drive_link', $client->drive_link) }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                </div>

                <div class="mb-6 flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $client->is_active) ? 'checked' : '' }}>
                    <label class="text-sm text-gray-700">Cliente ativo</label>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                        Atualizar
                    </button>
                    <a href="{{ route('admin.clients.index') }}"
                       class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>