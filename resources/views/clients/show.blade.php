<x-app-layout>
    <x-slot name="header">
    <div class="flex justify-between items-center">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.clients.index') }}"
               class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $client->name }}</h2>
        </div>
            <a href="{{ route('admin.clients.edit', $client) }}"
               class="bg-don-pink text-white px-4 py-2 rounded hover:bg-don-pink">
                Editar
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Informações do cliente</h3>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-gray-500">E-mail</dt>
                    <dd class="text-gray-900">{{ $client->contact_email }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Telefone</dt>
                    <dd class="text-gray-900">{{ $client->contact_phone ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Google Drive</dt>
                    <dd>
                        @if($client->drive_link)
                            <a href="{{ $client->drive_link }}" target="_blank" class="text-don-blue hover:underline">
                                Abrir pasta
                            </a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Status</dt>
                    <dd>
                        @if($client->is_active)
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">Ativo</span>
                        @else
                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs">Inativo</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Projetos</h3>
            @forelse($client->projects as $project)
                <div class="flex justify-between items-center py-2 border-b last:border-0">
                    <span class="text-sm text-gray-900">{{ $project->title }}</span>
                    <span class="text-xs text-gray-500">{{ $project->status }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhum projeto vinculado.</p>
            @endforelse
        </div>

    </div>
</x-app-layout> 