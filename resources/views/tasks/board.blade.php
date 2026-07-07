<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('tasks.index') }}" class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $boardData['project']['title'] ?? $boardData['board']['name'] }}
            </h2>
        </div>
    </x-slot>

    <div
        data-react-island="KanbanBoard"
        data-initial-props="{{ json_encode($boardData) }}"
    ></div>

    @push('scripts')
        @if (app()->environment('local') && file_exists(public_path('hot')))
            <script type="module">
                import RefreshRuntime from 'http://localhost:5173/@react-refresh'
                RefreshRuntime.injectIntoGlobalHook(window)
                window.$RefreshReg$ = () => {}
                window.$RefreshSig$ = () => (type) => type
                window.__vite_plugin_react_preamble_installed__ = true
            </script>
        @endif
        @vite(['resources/js/islands/mount.jsx'])
    @endpush
</x-app-layout>
