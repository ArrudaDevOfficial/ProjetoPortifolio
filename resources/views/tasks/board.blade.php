<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>

    <div
        data-react-island="KanbanBoard"
        data-initial-props="{{ json_encode($boardData) }}"
    ></div>

    @push('scripts')
        @vite(['resources/js/islands/mount.jsx'])
    @endpush
</x-app-layout>
