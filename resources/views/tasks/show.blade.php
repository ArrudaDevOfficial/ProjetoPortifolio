<x-app-layout>
    <x-slot name="header">
    <div class="flex justify-between items-center">
        <div class="flex items-center gap-3">
            <a href="{{ route('tasks.index') }}"
               class="text-gray-500 hover:text-gray-700 text-sm">← Voltar</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $task->title }}</h2>
        </div>
        <div class="flex gap-2">
                @if(!$task->published_at)
                    <form action="{{ route('tasks.publish', $task) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button class="bg-don-blue text-white px-4 py-2 rounded hover:bg-don-blue">
                            Marcar como publicado
                        </button>
                    </form>
                @endif
                @if(auth()->user()->isAdmin() || auth()->user()->role === 'manager')
                    <a href="{{ route('tasks.edit', $task) }}"
                       class="bg-don-pink text-white px-4 py-2 rounded hover:bg-don-pink">
                        Editar
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
        @endif

        {{-- Informações da tarefa --}}
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Informações</h3>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-gray-500">Projeto</dt>
                    <dd class="text-gray-900">{{ $task->project->title }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Cliente</dt>
                    <dd class="text-gray-900">{{ $task->project->client->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Responsável</dt>
                    <dd class="text-gray-900">{{ $task->employee->name }}</dd>
                </div>
                <div>
    <dt class="text-gray-500">Tipo</dt>
    <dd class="text-gray-900">{{ $task->contentType->name ?? '—' }}</dd>
</div>
                <div>
                    <dt class="text-gray-500">Prazo</dt>
                    <dd class="text-gray-900">{{ $task->due_date?->format('d/m/Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Aprovação</dt>
                    <dd>
                        @php
                            $colors = [
                                'Pendente'  => 'bg-yellow-100 text-yellow-700',
                                'Aprovado'  => 'bg-green-100 text-green-700',
                                'Rejeitado' => 'bg-red-100 text-red-700',
                            ];
                        @endphp
                        <span class="px-2 py-1 rounded-full text-xs {{ $colors[$task->client_approval_status] ?? '' }}">
                            {{ $task->client_approval_status }}
                        </span>
                    </dd>
                </div>
                @if($task->drive_link)
                <div>
                    <dt class="text-gray-500">Google Drive</dt>
                    <dd><a href="{{ $task->drive_link }}" target="_blank" class="text-don-blue hover:underline">Abrir arquivo</a></dd>
                </div>
                @endif
                @if($task->published_at)
                <div>
                    <dt class="text-gray-500">Publicado em</dt>
                    <dd class="text-gray-900">{{ $task->published_at->format('d/m/Y H:i') }}</dd>
                </div>
                @endif
                @if($task->client_feedback)
                <div class="col-span-2">
                    <dt class="text-gray-500">Feedback do cliente</dt>
                    <dd class="text-gray-900">{{ $task->client_feedback }}</dd>
                </div>
                @endif
                @if($task->description)
                <div class="col-span-2">
                    <dt class="text-gray-500">Briefing</dt>
                    <dd class="text-gray-900 whitespace-pre-line">{{ $task->description }}</dd>
                </div>
                @endif
            </dl>
        </div>

        {{-- Comentários --}}
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Comentários</h3>

            @forelse($task->comments as $comment)
                <div class="py-3 border-b last:border-0">
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-sm font-medium text-gray-900">{{ $comment->employee->name }}</span>
                        <div class="flex items-center gap-2">
                            @if($comment->is_client_visible)
                                <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">Visível ao cliente</span>
                            @endif
                            <span class="text-xs text-gray-400">{{ $comment->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>
                    <p class="text-sm text-gray-700">{{ $comment->body }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-400">Nenhum comentário ainda.</p>
            @endforelse

            {{-- Formulário de novo comentário --}}
            <form action="{{ route('comments.store') }}" method="POST" class="mt-4">
                @csrf
                <input type="hidden" name="task_id" value="{{ $task->id }}">
                <textarea name="body" rows="3" placeholder="Escreva um comentário..."
                          class="w-full border border-gray-300 rounded px-3 py-2 text-sm"></textarea>
                @error('body') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                <div class="flex items-center gap-3 mt-2">
                    <label class="flex items-center gap-1 text-sm text-gray-600">
                        <input type="checkbox" name="is_client_visible" value="1">
                        Visível ao cliente
                    </label>
                    <button type="submit"
                            class="bg-don-blue text-white px-4 py-1.5 rounded text-sm hover:bg-don-blue">
                        Comentar
                    </button>
                </div>
            </form>
        </div>

        {{-- Histórico --}}
        @if($task->history->count())
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Histórico de alterações</h3>
            @foreach($task->history as $entry)
                <div class="py-2 border-b last:border-0 text-sm">
                    <span class="text-gray-900 font-medium">{{ $entry->employee->name }}</span>
                    <span class="text-gray-500"> alterou </span>
                    <span class="font-medium text-gray-700">{{ $entry->fieldLabel() }}</span>
                    <span class="text-gray-500"> de </span>
                    <span class="text-gray-700">{{ $entry->old_value ?: '—' }}</span>
                    <span class="text-gray-500"> para </span>
                    <span class="text-gray-700">{{ $entry->new_value ?: '—' }}</span>
                    <span class="text-gray-400 text-xs ml-2">{{ $entry->changed_at->format('d/m/Y H:i') }}</span>
                </div>
            @endforeach
        </div>
        @endif

    </div>
</x-app-layout>