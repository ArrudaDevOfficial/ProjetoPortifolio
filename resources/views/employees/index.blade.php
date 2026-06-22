<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Funcionários</h2>
            <a href="{{ route('admin.employees.create') }}"
               class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                + Novo Funcionário
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">

        @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 bg-red-100 text-red-800 rounded">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nome</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">E-mail</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cargo</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($employees as $employee)
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $employee->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $employee->email }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 capitalize">{{ $employee->role }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($employee->is_active)
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">Ativo</span>
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs">Inativo</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm flex gap-2">
                                <a href="{{ route('admin.employees.show', $employee) }}"
                                   class="text-don-blue hover:underline">Ver</a>
                                <a href="{{ route('admin.employees.edit', $employee) }}"
                                   class="text-yellow-600 hover:underline">Editar</a>
                                <form action="{{ route('admin.employees.destroy', $employee) }}" method="POST"
                                      onsubmit="return confirm('Deseja remover este funcionário?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-400">Nenhum funcionário cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">
                {{ $employees->links() }}
            </div>
        </div>
    </div>
</x-app-layout>