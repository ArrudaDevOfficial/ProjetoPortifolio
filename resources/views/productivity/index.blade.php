<x-app-layout>
<x-slot name="header">
    <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Produtividade</h2>
        <a href="{{ route('admin.content-types.index') }}"
           class="text-sm bg-don-blue text-black px-4 py-2 rounded hover:bg-don-blue transition">
            Editar tempos padrão
        </a>
    </div>
</x-slot>

    <div class="max-w-7xl mx-auto space-y-6">

        {{-- Seletor de mês --}}
        <div class="bg-white shadow rounded-lg p-4">
            <form method="GET" class="flex items-center gap-3">
                <label class="text-sm text-gray-600">Mês de referência:</label>
                <input type="month" name="month" value="{{ $selectedMonth }}"
                       class="border border-gray-300 rounded px-3 py-2 text-sm"
                       onchange="this.form.submit()">
            </form>
        </div>

        {{-- Cards por funcionário --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($report as $row)
                @php
                    $emp = $row['employee'];
                    $score = $row['score'];
                    $scoreColor = $score === null ? 'gray' : ($score >= 80 ? 'green' : ($score >= 60 ? 'yellow' : 'red'));
                @endphp
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="font-medium text-gray-900">{{ $emp->name }}</p>
                            <p class="text-xs text-gray-400 capitalize">{{ $emp->role }}</p>
                        </div>
                        @if($score !== null)
                            <div class="text-right">
                                <p class="text-2xl font-bold" style="color: {{ $scoreColor === 'green' ? '#16a34a' : ($scoreColor === 'yellow' ? '#ca8a04' : '#dc2626') }}">
                                    {{ $score }}
                                </p>
                                <p class="text-xs text-gray-400">score</p>
                            </div>
                        @else
                            <span class="text-xs text-gray-400">Sem dados no mês</span>
                        @endif
                    </div>

                    @if($row['total_tasks'] > 0)
                        @if($row['low_volume'])
                            <div class="mb-3 px-3 py-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-700">
                                ⚠ Poucas tarefas no período ({{ $row['total_tasks'] }}) — score pouco confiável estatisticamente.
                            </div>
                        @endif

                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="bg-gray-50 rounded p-2">
                                <p class="text-lg font-bold text-gray-800">{{ $row['total_tasks'] }}</p>
                                <p class="text-xs text-gray-400">tarefas</p>
                            </div>
                            <div class="bg-gray-50 rounded p-2">
                                <p class="text-lg font-bold text-gray-800">{{ $row['avg_efficiency'] ?? '—' }}%</p>
                                <p class="text-xs text-gray-400">eficiência</p>
                            </div>
                            <div class="bg-gray-50 rounded p-2">
                                <p class="text-lg font-bold text-gray-800">{{ $row['late_rate'] }}%</p>
                                <p class="text-xs text-gray-400">atraso</p>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-400">Nenhuma tarefa aprovada neste mês.</p>
                    @endif
                </div>
            @endforeach
        </div>

    </div>
</x-app-layout>