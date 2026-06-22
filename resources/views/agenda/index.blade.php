<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Agenda</h2>
    </x-slot>

    {{-- FullCalendar --}}
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/locales/pt-br.global.min.js"></script>

    <div class="max-w-7xl mx-auto space-y-6">

        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Calendário --}}
            <div class="lg:col-span-2 bg-white shadow rounded-lg p-6">
                <div id="calendar"></div>
            </div>

            {{-- Painel lateral --}}
            <div class="space-y-6">

                {{-- Legenda --}}
                <div class="bg-white shadow rounded-lg p-4">
                    <p class="text-sm font-medium text-gray-500 mb-3">Legenda</p>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full inline-block" style="background:#ff1b6c"></span>
                            <span class="text-gray-600">Prazo de tarefa</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full inline-block" style="background:#233ce6"></span>
                            <span class="text-gray-600">Prazo de projeto</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full inline-block bg-gray-400"></span>
                            <span class="text-gray-600">Evento manual</span>
                        </div>
                    </div>
                </div>

                {{-- Formulário novo evento --}}
                <div class="bg-white shadow rounded-lg p-4">
                    <p class="text-sm font-medium text-gray-500 mb-3">Adicionar evento</p>
                    <form action="{{ route('agenda.store') }}" method="POST" class="space-y-3">
                        @csrf

                        <div>
                            <input type="text" name="title" placeholder="Título do evento"
                                   value="{{ old('title') }}"
                                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
                            @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <select name="type" class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
                                <option value="reuniao"        {{ old('type') == 'reuniao'        ? 'selected' : '' }}>Reunião</option>
                                <option value="atividade_extra"{{ old('type') == 'atividade_extra'? 'selected' : '' }}>Atividade Extra</option>
                                <option value="outro"          {{ old('type') == 'outro'          ? 'selected' : '' }}>Outro</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs text-gray-500">Início</label>
                            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"
                                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
                            @error('starts_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-xs text-gray-500">Término (opcional)</label>
                            <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"
                                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
                        </div>

                        <div>
                            <textarea name="description" rows="2" placeholder="Descrição (opcional)"
                                      class="w-full border border-gray-300 rounded px-3 py-2 text-sm">{{ old('description') }}</textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="text-xs text-gray-500">Cor:</label>
                            <input type="color" name="color" value="{{ old('color', '#233ce6') }}"
                                   class="w-8 h-8 rounded cursor-pointer border border-gray-300">
                        </div>

                        <button type="submit"
                                class="w-full text-white py-2 rounded text-sm font-medium transition"
                                style="background: linear-gradient(135deg, #233ce6, #ff1b6c);">
                            Adicionar à agenda
                        </button>
                    </form>
                </div>

                {{-- Eventos manuais cadastrados --}}
                @if($events->count())
                <div class="bg-white shadow rounded-lg p-4">
                    <p class="text-sm font-medium text-gray-500 mb-3">Seus eventos</p>
                    <div class="space-y-2">
                        @foreach($events as $event)
                            <div class="flex justify-between items-start text-sm border-b pb-2 last:border-0">
                                <div class="flex items-start gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full mt-1 flex-shrink-0"
                                          style="background: {{ $event->color }}"></span>
                                    <div>
                                        <p class="text-gray-900 font-medium">{{ $event->title }}</p>
                                        <p class="text-xs text-gray-400">{{ $event->starts_at->format('d/m/Y H:i') }}</p>
                                    </div>
                                </div>
                                <form action="{{ route('agenda.destroy', $event) }}" method="POST"
                                      onsubmit="return confirm('Remover evento?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-400 hover:text-red-600 text-xs">✕</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                locale: 'pt-br',
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listMonth'
                },
                buttonText: {
                    today: 'Hoje',
                    month: 'Mês',
                    week:  'Semana',
                    list:  'Lista',
                },
                events: {!! $calendarEvents !!},
                eventClick: function(info) {
                    if (info.event.url) {
                        info.jsEvent.preventDefault();
                        window.location.href = info.event.url;
                    }
                },
                eventDisplay: 'block',
                dayMaxEvents: 3,
                height: 'auto',
            });
            calendar.render();
        });
    </script>

</x-app-layout>