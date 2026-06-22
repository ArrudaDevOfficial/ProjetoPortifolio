<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Clientes
            </h2>
            <a href="{{ route('admin.clients.create') }}"
               class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                + Novo Cliente
            </a>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nome</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">E-mail</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Telefone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($clients as $client)
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $client->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $client->contact_email }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $client->contact_phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($client->is_active)
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">Ativo</span>
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs">Inativo</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm flex gap-2">
                                <a href="{{ route('admin.clients.show', $client) }}"
                                   class="text-don-blue hover:underline">Ver</a>
                                <a href="{{ route('admin.clients.edit', $client) }}"
                                   class="text-yellow-600 hover:underline">Editar</a>
                                <form action="{{ route('admin.clients.destroy', $client) }}" method="POST"
                                      onsubmit="return confirm('Deseja remover este cliente?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-400">Nenhum cliente cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">
                {{ $clients->links() }}
            </div>
        </div>
    </div>
</x-app-layout>