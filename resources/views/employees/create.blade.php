<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Novo Funcionário</h2>
    </x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <form action="{{ route('admin.employees.store') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Nome</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">E-mail</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Senha</label>
                    <input type="password" name="password"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                    @error('password') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Confirmar Senha</label>
                    <input type="password" name="password_confirmation"
                           class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Cargo</label>
                    <select name="role" class="mt-1 block w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">Selecione...</option>
                        <option value="admin"      {{ old('role') == 'admin'      ? 'selected' : '' }}>Admin</option>
                        <option value="manager"    {{ old('role') == 'manager'    ? 'selected' : '' }}>Manager</option>
                        <option value="designer"   {{ old('role') == 'designer'   ? 'selected' : '' }}>Designer</option>
                        <option value="copywriter" {{ old('role') == 'copywriter' ? 'selected' : '' }}>Copywriter</option>
                        <option value="editor"     {{ old('role') == 'editor'     ? 'selected' : '' }}>Editor</option>
                    </select>
                    @error('role') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-6 flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <label class="text-sm text-gray-700">Funcionário ativo</label>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue">
                        Salvar
                    </button>
                    <a href="{{ route('admin.employees.index') }}"
                       class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>